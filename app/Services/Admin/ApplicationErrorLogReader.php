<?php

declare(strict_types=1);

namespace App\Services\Admin;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Str;
use Throwable;

final class ApplicationErrorLogReader
{
    private const int MAX_BYTES_PER_FILE = 2 * 1024 * 1024;

    private const int MAX_BYTES_PER_REQUEST = 10 * 1024 * 1024;

    private const int MAX_INPUT_ENTRIES = 500;

    private const int MAX_DAILY_FILES = 7;

    private const string HEADER_PATTERN = '/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})] (\w+)\.(\w+): (.*)$/D';

    /**
     * @return array{
     *     available: bool,
     *     channel: string,
     *     entries: list<array{
     *         timestamp: string,
     *         level: string,
     *         message: string,
     *         method: ?string,
     *         path: ?string,
     *         correlation_id: ?string
     *     }>
     * }
     */
    public function read(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): array
    {
        $activeChannel = config('logging.default');
        $channel = is_string($activeChannel) ? $this->safeChannelName($activeChannel) : 'unknown';

        try {
            $timezoneName = config('app.timezone', 'UTC');

            if (!is_string($timezoneName)) {
                return $this->unavailable($channel);
            }

            $timezone = new DateTimeZone($timezoneName);
            $source = $this->selectSource($activeChannel, $from, $to, $timezone);
        } catch (Throwable) {
            return $this->unavailable($channel);
        }

        if (!$source['available']) {
            return $this->unavailable($source['channel']);
        }

        $entries = [];
        $bytesRemaining = self::MAX_BYTES_PER_REQUEST;
        $inputEntriesRemaining = self::MAX_INPUT_ENTRIES;

        foreach ($source['paths'] as $path) {
            if ($bytesRemaining <= 0 || $inputEntriesRemaining <= 0) {
                break;
            }

            $tail = $this->readTail($path, min(self::MAX_BYTES_PER_FILE, $bytesRemaining));

            if ($tail === null) {
                return $this->unavailable($source['channel']);
            }

            $bytesRemaining -= $tail['bytes'];
            $parsed = $this->parseEntries($tail['contents'], $inputEntriesRemaining, $timezone);
            $inputEntriesRemaining -= $parsed['scanned'];
            array_push($entries, ...$parsed['entries']);
        }

        usort(
            $entries,
            static fn(array $first, array $second): int => strcmp($second['timestamp'], $first['timestamp']),
        );

        return [
            'available' => true,
            'channel' => $source['channel'],
            'entries' => $entries,
        ];
    }

    private function safeChannelName(string $channel): string
    {
        return preg_match('/^[A-Za-z0-9._-]{1,64}$/D', $channel) === 1 ? $channel : 'unknown';
    }

    /**
     * @return array{available: false, channel: string, entries: array{}}
     */
    private function unavailable(string $channel): array
    {
        return ['available' => false, 'channel' => $this->safeChannelName($channel), 'entries' => []];
    }

    /**
     * @param  mixed  $activeChannel
     * @param  CarbonImmutable|null  $from
     * @param  CarbonImmutable|null  $to
     * @param  DateTimeZone  $timezone
     * @return array{channel: string, paths: list<string>, available: bool}
     */
    private function selectSource(
        mixed $activeChannel,
        ?CarbonImmutable $from,
        ?CarbonImmutable $to,
        DateTimeZone $timezone,
    ): array {
        if (!is_string($activeChannel)) {
            return ['channel' => 'unknown', 'paths' => [], 'available' => false];
        }

        $channels = config('logging.channels', []);

        if (!is_array($channels) || !is_array($channels[$activeChannel] ?? null)) {
            return ['channel' => $this->safeChannelName($activeChannel), 'paths' => [], 'available' => false];
        }

        $activeConfig = $channels[$activeChannel];

        if (($activeConfig['driver'] ?? null) !== 'stack') {
            return $this->selectFileChannel($activeChannel, $activeConfig, $from, $to, $timezone);
        }

        $members = $activeConfig['channels'] ?? [];

        if (is_string($members)) {
            $members = explode(',', $members);
        }

        if (!is_array($members)) {
            return ['channel' => $this->safeChannelName($activeChannel), 'paths' => [], 'available' => false];
        }

        foreach ($members as $member) {
            if (!is_string($member) || !is_array($channels[$member] ?? null)) {
                continue;
            }

            $source = $this->selectFileChannel($member, $channels[$member], $from, $to, $timezone);

            if ($source['available']) {
                return $source;
            }
        }

        return [
            'channel' => $this->unavailableStackChannel($activeChannel, $members, $channels),
            'paths' => [],
            'available' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $channelConfig
     * @param  array<string, mixed>  $channels
     * @return array{channel: string, paths: list<string>, available: bool}
     */
    private function selectFileChannel(
        string $channelName,
        array $channelConfig,
        ?CarbonImmutable $from,
        ?CarbonImmutable $to,
        DateTimeZone $timezone,
    ): array {
        $driver = $channelConfig['driver'] ?? null;
        $path = $channelConfig['path'] ?? null;

        if (!is_string($path) || $path === '' || !in_array($driver, ['single', 'daily'], true)) {
            return ['channel' => $this->safeChannelName($channelName), 'paths' => [], 'available' => false];
        }

        if ($driver === 'single') {
            $available = is_file($path) && is_readable($path);

            return [
                'channel' => $this->safeChannelName($channelName),
                'paths' => $available ? [$path] : [],
                'available' => $available,
            ];
        }

        $recentPaths = $this->dailyPaths($path, null, null, $timezone);
        $available = collect($recentPaths)->contains(
            fn(string $candidate): bool => is_file($candidate) && is_readable($candidate),
        );

        if (!$available) {
            return ['channel' => $this->safeChannelName($channelName), 'paths' => [], 'available' => false];
        }

        $paths = array_values(
            array_filter(
                $this->dailyPaths($path, $from, $to, $timezone),
                static fn(string $candidate): bool => is_file($candidate) && is_readable($candidate),
            ),
        );

        return [
            'channel' => $this->safeChannelName($channelName),
            'paths' => $paths,
            'available' => true,
        ];
    }

    /**
     * @return list<string>
     */
    private function dailyPaths(
        string $configuredPath,
        ?CarbonImmutable $from,
        ?CarbonImmutable $to,
        DateTimeZone $timezone,
    ): array {
        $today = CarbonImmutable::now($timezone->getName())->startOfDay();
        $firstDate = $today->subDays(self::MAX_DAILY_FILES - 1);
        $lastDate = $today;

        if ($from !== null) {
            $fromDate = $from->setTimezone($timezone->getName())->startOfDay();

            if ($fromDate->greaterThan($firstDate)) {
                $firstDate = $fromDate;
            }
        }

        if ($to !== null) {
            $toDate = $to->setTimezone($timezone->getName())->startOfDay();

            if ($toDate->lessThan($lastDate)) {
                $lastDate = $toDate;
            }
        }

        if ($firstDate->greaterThan($lastDate)) {
            return [];
        }

        $pathInfo = pathinfo($configuredPath);
        $directory = ($pathInfo['dirname'] ?? '.') === '.' ? '' : $pathInfo['dirname'] . DIRECTORY_SEPARATOR;
        $filename = $pathInfo['filename'] ?? '';
        $extension = isset($pathInfo['extension']) ? '.' . $pathInfo['extension'] : '';
        $paths = [];
        $date = $lastDate;

        while ($date->greaterThanOrEqualTo($firstDate) && count($paths) < self::MAX_DAILY_FILES) {
            $paths[] = $directory . $filename . '-' . $date->format('Y-m-d') . $extension;
            $date = $date->subDay();
        }

        return $paths;
    }

    /**
     * @param  array<int, mixed>  $members
     * @param  array<string, mixed>  $channels
     */
    private function unavailableStackChannel(string $activeChannel, array $members, array $channels): string
    {
        foreach ($members as $member) {
            if (!is_string($member) || !is_array($channels[$member] ?? null)) {
                continue;
            }

            if (!in_array($channels[$member]['driver'] ?? null, ['single', 'daily'], true)) {
                return $this->safeChannelName($member);
            }
        }

        return $this->safeChannelName($activeChannel);
    }

    /**
     * @return array{contents: string, bytes: int}|null
     */
    private function readTail(string $path, int $maximumBytes): ?array
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return null;
        }

        try {
            $statistics = fstat($handle);

            if ($statistics === false || !isset($statistics['size'])) {
                return null;
            }

            $size = (int) $statistics['size'];

            if ($size === 0) {
                return ['contents' => '', 'bytes' => 0];
            }

            if ($size <= $maximumBytes) {
                $contents = fread($handle, $size);

                return is_string($contents) ? ['contents' => $contents, 'bytes' => strlen($contents)] : null;
            }

            $contentLength = $maximumBytes - 1;
            $start = $size - $contentLength;

            if ($contentLength < 1 || fseek($handle, $start - 1) !== 0) {
                return null;
            }

            $precedingByte = fread($handle, 1);

            if (!is_string($precedingByte) || fseek($handle, $start) !== 0) {
                return null;
            }

            $contents = fread($handle, $contentLength);

            if (!is_string($contents)) {
                return null;
            }

            $bytesRead = strlen($contents) + 1;

            if ($precedingByte !== "\n") {
                $lineEnd = strpos($contents, "\n");
                $contents = $lineEnd === false ? '' : substr($contents, $lineEnd + 1);
            }

            return ['contents' => $contents, 'bytes' => $bytesRead];
        } catch (Throwable) {
            return null;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return array{
     *     entries: list<array{
     *         timestamp: string,
     *         level: string,
     *         message: string,
     *         method: ?string,
     *         path: ?string,
     *         correlation_id: ?string
     *     }>,
     *     scanned: int
     * }
     */
    private function parseEntries(string $contents, int $maximumEntries, DateTimeZone $timezone): array
    {
        if ($contents === '' || $maximumEntries <= 0) {
            return ['entries' => [], 'scanned' => 0];
        }

        $entries = [];
        $contextMetadata = ['method' => null, 'path' => null, 'correlation_id' => null];
        $scanned = 0;
        $lineEnd = strlen($contents);

        while ($lineEnd > 0) {
            $lineBreak = strrpos($contents, "\n", $lineEnd - strlen($contents) - 1);
            $lineStart = $lineBreak === false ? 0 : $lineBreak + 1;
            $line = substr($contents, $lineStart, $lineEnd - $lineStart);
            $line = rtrim($line, "\r");

            if (preg_match(self::HEADER_PATTERN, $line, $header) === 1) {
                $scanned++;
                $entry = $this->normalizeEntry($header, $contextMetadata, $timezone);

                if ($entry !== null) {
                    $entries[] = $entry;
                }

                $contextMetadata = ['method' => null, 'path' => null, 'correlation_id' => null];

                if ($scanned >= $maximumEntries) {
                    break;
                }
            } else {
                $contextMetadata['method'] = $this->extractMethod($line) ?? $contextMetadata['method'];
                $contextMetadata['path'] = $this->extractPath($line) ?? $contextMetadata['path'];
                $contextMetadata['correlation_id'] = $this->extractCorrelationId(
                    $line,
                ) ?? $contextMetadata['correlation_id'];
            }

            if ($lineBreak === false) {
                break;
            }

            $lineEnd = $lineBreak;
        }

        return ['entries' => $entries, 'scanned' => $scanned];
    }

    /**
     * @param  array<int, string>  $header
     * @param  array{method: ?string, path: ?string, correlation_id: ?string}  $contextMetadata
     * @return array{
     *     timestamp: string,
     *     level: string,
     *     message: string,
     *     method: ?string,
     *     path: ?string,
     *     correlation_id: ?string
     * }|null
     */
    private function normalizeEntry(array $header, array $contextMetadata, DateTimeZone $timezone): ?array
    {
        $timestamp = $this->parseTimestamp($header[1], $timezone);
        $level = strtolower($header[3]);

        if ($timestamp === null || !in_array($level, ['error', 'critical'], true)) {
            return null;
        }

        return [
            'timestamp' => $timestamp,
            'level' => $level,
            'message' => $this->safeMessage($header[4]),
            'method' => $this->extractMethod($header[4]) ?? $contextMetadata['method'],
            'path' => $this->extractPath($header[4]) ?? $contextMetadata['path'],
            'correlation_id' => $this->extractCorrelationId($header[4]) ?? $contextMetadata['correlation_id'],
        ];
    }

    private function parseTimestamp(string $timestamp, DateTimeZone $timezone): ?string
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $timestamp, $timezone);
        $errors = DateTimeImmutable::getLastErrors();

        if ($parsed === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        return $parsed->format('Y-m-d H:i:s') === $timestamp ? $timestamp : null;
    }

    private function safeMessage(string $message): string
    {
        $message = preg_replace('/\s*\{.*$/u', '', $message) ?? $message;
        $redactedMessage = preg_replace(
            '/(^|\s)(?:form[_ -]?data|request[_ -]?(?:data|body)|input|payload|body)\s*[:=]\s*.*$/iu',
            '$1[REDACTED]',
            $message,
        );
        if (is_string($redactedMessage)) {
            $message = $redactedMessage;
        }

        $message = $this->redactSecrets($message);
        $message = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $message) ?? $message;
        $message = trim((preg_replace('/\s+/u', ' ', $message) ?? $message));

        return $this->truncate($message, 500);
    }

    private function redactSecrets(string $value): string
    {
        $value = preg_replace(
            '/(["\']?(?:password|passwd|passphrase|token|access[_-]?token|refresh[_-]?token|api[_-]?key|secret|authorization|cookie|set-cookie|csrf|_token)["\']?\s*[:=]\s*)(?:"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|[^,;}\]]+)/i',
            '$1[REDACTED]',
            $value,
        ) ?? $value;

        return preg_replace('/\bBearer\s+[A-Za-z0-9._~+\/-]+=*/i', 'Bearer [REDACTED]', $value) ?? $value;
    }

    private function truncate(string $value, int $maximumLength): string
    {
        if (Str::length($value) <= $maximumLength) {
            return $value;
        }

        return Str::substr($value, 0, $maximumLength - 1) . '…';
    }

    private function extractMethod(string $context): ?string
    {
        if (preg_match(
                '/["\']?(?:method|request_method)["\']?\s*[:=]\s*["\']?(GET|POST|PUT|PATCH|DELETE|OPTIONS|HEAD)\b/i',
                $context,
                $match,
            ) !== 1) {
            return null;
        }

        return strtoupper($match[1]);
    }

    private function extractPath(string $context): ?string
    {
        if (preg_match(
                '/["\']?(?:url|request_uri|path)["\']?\s*[:=]\s*["\']?([^\r\n"\']{1,2048})/i',
                $context,
                $match,
            ) !== 1) {
            return null;
        }

        $path = parse_url(trim($match[1]), PHP_URL_PATH);

        if (!is_string($path) || $path === '') {
            return null;
        }

        $path = $this->redactSecrets($path);
        $path = preg_replace('/[\x00-\x1F\x7F]+/u', '', $path) ?? $path;

        return $this->truncate($path, 200);
    }

    private function extractCorrelationId(string $context): ?string
    {
        if (preg_match(
                '/["\']?(?:request_id|correlation_id|trace_id|x-correlation-id)["\']?\s*[:=]\s*["\']?([A-Za-z0-9._-]{1,100})/i',
                $context,
                $match,
            ) !== 1) {
            return null;
        }

        return $match[1];
    }
}
