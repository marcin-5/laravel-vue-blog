<?php

use App\Services\Admin\ApplicationErrorLogReader;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

function withAdminErrorLogDirectory(Closure $test): mixed
{
    $directory = storage_path('framework/testing/admin-error-logs-' . Str::uuid());
    mkdir($directory, 0777, true);

    try {
        return $test($directory);
    } finally {
        File::deleteDirectory($directory);
    }
}

function configureAdminErrorLogChannels(string $default, array $channels): void
{
    config([
        'logging.default' => $default,
        'logging.channels' => $channels,
    ]);
}

function writeAdminErrorLog(string $path, string $contents): void
{
    File::ensureDirectoryExists(dirname($path));
    file_put_contents($path, $contents);
}

it('normalizes error records and groups continuation lines without exposing the stack trace', function () {
    withAdminErrorLogDirectory(static function (string $directory): void {
        $path = $directory . '/laravel.log';
        writeAdminErrorLog($path, implode("\n", [
            '[2026-12-11 10:00:00] local.ERROR: Could not process request',
            '#0 /srv/app/Handler.php(10): Handler->run()',
            '[invalid header] ignored as a separate record',
            '[2026-99-99 25:00:00] local.ERROR: Invalid timestamp',
            '[2026-12-11 11:00:00] local.WARNING: Ignore this record',
            '[2026-12-11 12:00:00] local.CRITICAL: Service unavailable',
            '{"method":"POST","url":"https://example.test/admin/logs?token=private","request_id":"req-123"}',
            '',
        ]));
        configureAdminErrorLogChannels('single', [
            'single' => ['driver' => 'single', 'path' => $path],
        ]);

        $result = app(ApplicationErrorLogReader::class)->read();

        expect($result['available'])
            ->toBeTrue()
            ->and($result['channel'])->toBe('single')
            ->and($result['entries'])->toHaveCount(2)
            ->and($result['entries'][0])->toMatchArray([
                'timestamp' => '2026-12-11 12:00:00',
                'level' => 'critical',
                'message' => 'Service unavailable',
                'method' => 'POST',
                'path' => '/admin/logs',
                'correlation_id' => 'req-123',
            ])
            ->and($result['entries'][1]['message'])->toBe('Could not process request')
            ->and($result['entries'][1]['message'])->not->toContain('Handler.php');
    });
});

it('redacts credentials and truncates messages and request paths before returning entries', function () {
    withAdminErrorLogDirectory(static function (string $directory): void {
        $path = $directory . '/laravel.log';
        $longPath = '/' . str_repeat('segment', 35);
        str_repeat('é', 600)
            |> (static fn($x) => sprintf(
            "[2026-12-11 10:00:00] local.ERROR: Authentication failed password=\"super-secret\", token=\"token-secret\", cookie=\"session-secret\" %s, request_body={\"password\":\"form-secret\"}\n{\"method\":\"GET\",\"url\":\"%s?access_token=query-secret\",\"correlation_id\":\"trace-456\"}\n",
            $x,
            $longPath,
        ))
            |> (static fn($x) => writeAdminErrorLog($path, $x));
        configureAdminErrorLogChannels('single', [
            'single' => ['driver' => 'single', 'path' => $path],
        ]);

        $result = app(ApplicationErrorLogReader::class)->read();
        $entry = $result['entries'][0];

        expect($entry['message'])
            ->toContain('[REDACTED]')
            ->and($entry['message'])->not
            ->toContain('super-secret')
            ->and($entry['message'])->not
            ->toContain('token-secret')
            ->and($entry['message'])->not
            ->toContain('session-secret')
            ->and($entry['message'])->not
            ->toContain('form-secret')
            ->and(mb_strlen($entry['message']))->toBeLessThanOrEqual(500)
            ->and(mb_substr($entry['message'], -1))->toBe('…')
            ->and(mb_strlen($entry['path']))->toBeLessThanOrEqual(200)
            ->and(mb_substr($entry['path'], -1))->toBe('…')
            ->and($entry['path'])->not
            ->toContain('?')
            ->and($entry['correlation_id'])->toBe('trace-456');
    });
});

it('reads only the latest five daily tails when the global byte budget is exhausted', function () {
    withAdminErrorLogDirectory(static function (string $directory): void {
        $basePath = $directory . '/laravel.log';
        $today = CarbonImmutable::parse('2026-12-11')->startOfDay();
        foreach (range(0, 5) as $daysAgo) {
            $date = $today->subDays($daysAgo);
            $path = $directory . '/laravel-' . $date->format('Y-m-d') . '.log';
            $record = sprintf('[%s] local.ERROR: marker-%d', $date->format('Y-m-d H:i:s'), $daysAgo);
            writeAdminErrorLog($path, str_repeat('x', 2 * 1024 * 1024 + 128) . "\n" . $record . "\n");
        }
        configureAdminErrorLogChannels('daily', [
            'daily' => ['driver' => 'daily', 'path' => $basePath],
        ]);
        test()->travelTo('2026-12-11 12:00:00');

        $result = app(ApplicationErrorLogReader::class)->read();

        expect($result['available'])
            ->toBeTrue()
            ->and($result['entries'])->toHaveCount(5)
            ->and(collect($result['entries'])->pluck('message')->all())->toBe([
                'marker-0',
                'marker-1',
                'marker-2',
                'marker-3',
                'marker-4',
            ]);
    });
});

it('limits daily rotation to seven files and keeps the entry timestamp independent of its filename', function () {
    withAdminErrorLogDirectory(static function (string $directory): void {
        $basePath = $directory . '/laravel.log';
        $today = CarbonImmutable::parse('2026-12-11')->startOfDay();
        test()->travelTo('2026-12-11 12:00:00');

        foreach (range(0, 7) as $daysAgo) {
            $fileDate = $today->subDays($daysAgo);
            $entryDate = $fileDate->subDay();
            writeAdminErrorLog(
                $directory . '/laravel-' . $fileDate->format('Y-m-d') . '.log',
                sprintf('[%s] local.ERROR: file-%d', $entryDate->format('Y-m-d H:i:s'), $daysAgo),
            );
        }
        configureAdminErrorLogChannels('daily', [
            'daily' => ['driver' => 'daily', 'path' => $basePath],
        ]);
        $result = app(ApplicationErrorLogReader::class)->read();

        expect($result['entries'])
            ->toHaveCount(7)
            ->and($result['entries'][0]['timestamp'])->toBe('2026-12-10 00:00:00')
            ->and(collect($result['entries'])->pluck('message')->all())->not->toContain('file-7');
    });
});

it('narrows daily file candidates to the selected date range in the application timezone', function () {
    withAdminErrorLogDirectory(static function (string $directory): void {
        $timezone = 'America/Los_Angeles';
        $basePath = $directory . '/laravel.log';
        config(['app.timezone' => $timezone]);
        test()->travelTo(CarbonImmutable::parse('2026-12-11 12:00:00', $timezone));

        foreach (['2026-12-09', '2026-12-10', '2026-12-11'] as $date) {
            writeAdminErrorLog(
                $directory . '/laravel-' . $date . '.log',
                sprintf('[%s 12:00:00] local.ERROR: entry-%s', $date, $date),
            );
        }
        configureAdminErrorLogChannels('daily', [
            'daily' => ['driver' => 'daily', 'path' => $basePath],
        ]);

        $result = app(ApplicationErrorLogReader::class)->read(
            CarbonImmutable::parse('2026-12-10', $timezone),
            CarbonImmutable::parse('2026-12-10', $timezone),
        );

        expect($result['entries'])
            ->toHaveCount(1)
            ->and($result['entries'][0]['message'])->toBe('entry-2026-12-10');
    });
});

it('stops after five hundred input records before filtering out other levels', function () {
    withAdminErrorLogDirectory(static function (string $directory): void {
        $path = $directory . '/laravel.log';
        $records = ['[2026-12-10 23:59:59] local.ERROR: older error'];

        foreach (range(0, 500) as $number) {
            $timestamp = CarbonImmutable::parse('2026-12-11 00:00:00')->addSeconds($number)->format('Y-m-d H:i:s');
            $records[] = sprintf('[%s] local.WARNING: warning-%d', $timestamp, $number);
        }
        writeAdminErrorLog($path, implode("\n", $records));
        configureAdminErrorLogChannels('single', [
            'single' => ['driver' => 'single', 'path' => $path],
        ]);

        $result = app(ApplicationErrorLogReader::class)->read();

        expect($result['entries'])->toBe([]);
    });
});

it('returns only the latest five hundred entries from a single log file', function () {
    withAdminErrorLogDirectory(static function (string $directory): void {
        $path = $directory . '/laravel.log';
        $records = [];

        foreach (range(0, 509) as $number) {
            $timestamp = CarbonImmutable::parse('2026-12-11 00:00:00')->addSeconds($number)->format('Y-m-d H:i:s');
            $records[] = sprintf('[%s] local.ERROR: item-%d', $timestamp, $number);
        }
        writeAdminErrorLog($path, implode("\n", $records));
        configureAdminErrorLogChannels('single', [
            'single' => ['driver' => 'single', 'path' => $path],
        ]);

        $result = app(ApplicationErrorLogReader::class)->read();

        expect($result['entries'])
            ->toHaveCount(500)
            ->and($result['entries'][0]['message'])->toBe('item-509')
            ->and($result['entries'][499]['message'])->toBe('item-10');
    });
});

it('skips an incomplete line at the beginning of a bounded tail', function () {
    withAdminErrorLogDirectory(static function (string $directory): void {
        $path = $directory . '/laravel.log';
        $partialRecord = "[2026-12-10 00:00:00] local.ERROR: incomplete\n";
        $contents = $partialRecord . str_repeat('x', 2 * 1024 * 1024 + 128) . "\n";
        $contents .= "[2026-12-11 00:00:00] local.ERROR: complete\n";
        writeAdminErrorLog($path, $contents);
        configureAdminErrorLogChannels('single', [
            'single' => ['driver' => 'single', 'path' => $path],
        ]);

        $result = app(ApplicationErrorLogReader::class)->read();

        expect($result['entries'])
            ->toHaveCount(1)
            ->and($result['entries'][0]['message'])->toBe('complete');
    });
});

it('selects the first existing file member in a stack without merging sources', function () {
    withAdminErrorLogDirectory(static function (string $directory): void {
        $dailyPath = $directory . '/laravel.log';
        test()->travelTo('2026-12-11 12:00:00');
        writeAdminErrorLog($directory . '/laravel-2026-12-11.log', '[2026-12-11 00:00:00] local.CRITICAL: daily-entry');
        configureAdminErrorLogChannels('stack', [
            'stack' => ['driver' => 'stack', 'channels' => ['missing', 'single', 'daily']],
            'single' => ['driver' => 'single', 'path' => $directory . '/missing.log'],
            'daily' => ['driver' => 'daily', 'path' => $dailyPath],
        ]);

        $result = app(ApplicationErrorLogReader::class)->read();

        expect($result['channel'])
            ->toBe('daily')
            ->and($result['entries'])->toHaveCount(1)
            ->and($result['entries'][0]['message'])->toBe('daily-entry');
    });
});

it('does not select a later stack member after the first existing file source', function () {
    withAdminErrorLogDirectory(static function (string $directory): void {
        $singlePath = $directory . '/single.log';
        $dailyPath = $directory . '/laravel.log';
        test()->travelTo('2026-12-11 12:00:00');
        writeAdminErrorLog($singlePath, '[2026-12-11 00:00:00] local.ERROR: single-entry');
        writeAdminErrorLog($directory . '/laravel-2026-12-11.log', '[2026-12-11 00:00:00] local.CRITICAL: daily-entry');
        configureAdminErrorLogChannels('stack', [
            'stack' => ['driver' => 'stack', 'channels' => ['single', 'daily']],
            'single' => ['driver' => 'single', 'path' => $singlePath],
            'daily' => ['driver' => 'daily', 'path' => $dailyPath],
        ]);

        $result = app(ApplicationErrorLogReader::class)->read();

        expect($result['channel'])
            ->toBe('single')
            ->and($result['entries'])->toHaveCount(1)
            ->and($result['entries'][0]['message'])->toBe('single-entry');
    });
});

it('reports unsupported and missing sources as unavailable without leaking file details', function () {
    withAdminErrorLogDirectory(
    /**
     * @throws JsonException
     */ static function (string $directory): void {
        configureAdminErrorLogChannels('stderr', [
            'stderr' => ['driver' => 'monolog', 'handler' => 'stderr'],
        ]);

        $unsupported = app(ApplicationErrorLogReader::class)->read();

        configureAdminErrorLogChannels('single', [
            'single' => ['driver' => 'single', 'path' => $directory . '/missing.log'],
        ]);
        $missing = app(ApplicationErrorLogReader::class)->read();
        configureAdminErrorLogChannels('single', [
            'single' => ['driver' => 'single', 'path' => $directory],
        ]);
        $invalid = app(ApplicationErrorLogReader::class)->read();

        expect($unsupported)
            ->toMatchArray(['available' => false, 'channel' => 'stderr', 'entries' => []])
            ->and($missing)->toMatchArray(['available' => false, 'channel' => 'single', 'entries' => []])
            ->and($invalid)->toMatchArray(['available' => false, 'channel' => 'single', 'entries' => []])
            ->and(json_encode([$unsupported, $missing, $invalid], JSON_THROW_ON_ERROR))->not->toContain($directory);
    },
    );
});

it('reports an unsupported stack member by its safe channel name when no file is available', function () {
    withAdminErrorLogDirectory(static function (string $directory): void {
        configureAdminErrorLogChannels('stack', [
            'stack' => ['driver' => 'stack', 'channels' => ['single', 'stderr']],
            'single' => ['driver' => 'single', 'path' => $directory . '/missing.log'],
            'stderr' => ['driver' => 'monolog', 'handler' => 'stderr'],
        ]);

        $result = app(ApplicationErrorLogReader::class)->read();

        expect($result)->toMatchArray(['available' => false, 'channel' => 'stderr', 'entries' => []]);
    });
});

it('returns an available empty result for an empty configured file', function () {
    withAdminErrorLogDirectory(static function (string $directory): void {
        $path = $directory . '/laravel.log';
        writeAdminErrorLog($path, '');
        configureAdminErrorLogChannels('single', [
            'single' => ['driver' => 'single', 'path' => $path],
        ]);

        $result = app(ApplicationErrorLogReader::class)->read();

        expect($result)->toMatchArray(['available' => true, 'channel' => 'single', 'entries' => []]);
    });
});
