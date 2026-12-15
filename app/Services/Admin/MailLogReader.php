<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Jobs\SendNewsletterNotification;
use App\Jobs\SendPrivateMessageNotification;
use App\Support\Admin\ExceptionPreviewBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use JsonException;
use PDO;
use Throwable;

final class MailLogReader
{
    public const array MAIL_JOB_TYPES = [
        SendNewsletterNotification::class,
        SendPrivateMessageNotification::class,
    ];

    private const string NEWSLETTER_PAGE_NAME = 'newsletter_page';

    private const string FAILED_MAIL_PAGE_NAME = 'failed_mail_page';

    public function __construct(private readonly ExceptionPreviewBuilder $exceptionPreviewBuilder) {}

    /**
     * @return array{
     *     available: bool,
     *     logs: LengthAwarePaginator<int, array{sent_at: string, blogName: ?string, postTitle: ?string}>
     * }
     */
    public function readNewsletter(?CarbonImmutable $from, ?CarbonImmutable $to, int $perPage): array
    {
        $connectionName = DB::getDefaultConnection();

        if (!$this->hasTables($connectionName, ['newsletter_logs', 'posts', 'blogs'])) {
            return [
                'available' => false,
                'logs' => $this->emptyPaginator(self::NEWSLETTER_PAGE_NAME, $perPage),
            ];
        }

        $query = DB::connection($connectionName)
            ->table('newsletter_logs')
            ->leftJoin('posts', 'posts.id', '=', 'newsletter_logs.post_id')
            ->leftJoin('blogs', 'blogs.id', '=', 'posts.blog_id');

        $this->applyDateFilters($query, 'newsletter_logs.sent_at', $from, $to);

        $logs = $query
            ->orderByDesc('newsletter_logs.sent_at')
            ->orderByDesc('newsletter_logs.id')
            ->paginate(
                $perPage,
                [
                    'newsletter_logs.sent_at',
                    'blogs.name as blogName',
                    'posts.title as postTitle',
                ],
                self::NEWSLETTER_PAGE_NAME,
            )
            ->withQueryString();

        $logs->setCollection(
            $logs->getCollection()->map(static fn(object $log): array => [
                'sent_at' => (string) $log->sent_at,
                'blogName' => is_string($log->blogName) ? $log->blogName : null,
                'postTitle' => is_string($log->postTitle) ? $log->postTitle : null,
            ]),
        );

        return [
            'available' => true,
            'logs' => $logs,
        ];
    }

    /**
     * @param  list<string>  $tables
     */
    private function hasTables(string $connectionName, array $tables): bool
    {
        try {
            $schema = Schema::connection($connectionName);

            foreach ($tables as $table) {
                if (!$schema->hasTable($table)) {
                    return false;
                }
            }
        } catch (Throwable) {
            return false;
        }

        return true;
    }

    private function emptyPaginator(string $pageName, int $perPage): LengthAwarePaginator
    {
        return (new LengthAwarePaginator(
            [],
            0,
            $perPage,
            LengthAwarePaginator::resolveCurrentPage($pageName),
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ],
        ))->withQueryString();
    }

    private function applyDateFilters(
        Builder $query,
        string $column,
        ?CarbonImmutable $from,
        ?CarbonImmutable $to,
    ): void {
        if ($from !== null) {
            $query->where($column, '>=', $from->startOfDay());
        }

        if ($to !== null) {
            $query->where($column, '<=', $to->endOfDay());
        }
    }

    /**
     * @return array{
     *     available: bool,
     *     logs: LengthAwarePaginator<int, array{
     *         uuid: string,
     *         jobType: string,
     *         failed_at: string,
     *         queue: string,
     *         connection: string,
     *         exceptionClass: string,
     *         exceptionPreview: string
     *     }>
     * }
     */
    public function readFailedMailJobs(
        ?CarbonImmutable $from,
        ?CarbonImmutable $to,
        ?string $jobType,
        int $perPage,
    ): array {
        $source = $this->failedJobsSource();

        if ($source === null) {
            return [
                'available' => false,
                'logs' => $this->emptyPaginator(self::FAILED_MAIL_PAGE_NAME, $perPage),
            ];
        }

        $query = $source['connection']
            ->table($source['table'])
            ->select(['uuid', 'connection', 'queue', 'payload', 'exception', 'failed_at'])
            ->whereRaw(
                $source['displayNameExpression'] . ' IN (?, ?)',
                self::MAIL_JOB_TYPES,
            );

        if ($jobType !== null) {
            $query->whereRaw($source['displayNameExpression'] . ' = ?', [$jobType]);
        }

        $this->applyDateFilters($query, 'failed_at', $from, $to);

        $logs = $query
            ->orderByDesc('failed_at')
            ->orderByDesc('id')
            ->paginate(
                $perPage,
                ['uuid', 'connection', 'queue', 'payload', 'exception', 'failed_at'],
                self::FAILED_MAIL_PAGE_NAME,
            )
            ->withQueryString();

        $logs->setCollection(
            $logs
                ->getCollection()
                ->map(fn(object $failedJob): ?array => $this->safeFailedMailJob($failedJob, $jobType))
                ->filter()
                ->values(),
        );

        return [
            'available' => true,
            'logs' => $logs,
        ];
    }

    /**
     * @return array{connection: Connection, table: string, displayNameExpression: string}|null
     */
    private function failedJobsSource(): ?array
    {
        $driver = config('queue.failed.driver');
        $connectionName = config('queue.failed.database');
        $table = config('queue.failed.table');

        if (!is_string($connectionName)
            || $connectionName === ''
            || !is_string($table)
            || $table === ''
            || !in_array($driver, ['database', 'database-uuids'], true)) {
            return null;
        }

        try {
            $connection = DB::connection($connectionName);

            if (!$connection->getSchemaBuilder()->hasTable($table)) {
                return null;
            }

            $displayNameExpression = $this->displayNameExpression($connection);
        } catch (Throwable) {
            return null;
        }

        if ($displayNameExpression === null) {
            return null;
        }

        return [
            'connection' => $connection,
            'table' => $table,
            'displayNameExpression' => $displayNameExpression,
        ];
    }

    private function displayNameExpression(Connection $connection): ?string
    {
        return match ($connection->getDriverName()) {
            'sqlite' => "CASE WHEN json_valid(payload) THEN json_extract(payload, '$.displayName') ELSE NULL END",
            'mysql' => 'BINARY (CASE WHEN JSON_VALID(payload) THEN JSON_UNQUOTE(JSON_EXTRACT(payload, \'$.displayName\')) ELSE NULL END)',
            'pgsql' => $this->supportsPostgresJsonValidation($connection)
                ? "CASE WHEN pg_input_is_valid(payload, 'jsonb') THEN payload::jsonb ->> 'displayName' ELSE NULL END"
                : null,
            'sqlsrv' => "CASE WHEN ISJSON(payload) = 1 THEN JSON_VALUE(payload, '$.displayName') ELSE NULL END COLLATE Latin1_General_100_BIN2",
            default => null,
        };
    }

    private function supportsPostgresJsonValidation(Connection $connection): bool
    {
        $version = $connection->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION);

        return is_string($version)
            && preg_match('/^(\d+)/', $version, $matches) === 1
            && (int) $matches[1] >= 16;
    }

    private function safeFailedMailJob(object $failedJob, ?string $jobType): ?array
    {
        try {
            $payload = json_decode($failedJob->payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (!is_array($payload)) {
            return null;
        }

        $displayName = $payload['displayName'] ?? null;

        if (!is_string($displayName) || !in_array($displayName, self::MAIL_JOB_TYPES, true)) {
            return null;
        }

        if ($jobType !== null && $displayName !== $jobType) {
            return null;
        }

        return [
            'uuid' => (string) $failedJob->uuid,
            'jobType' => $displayName,
            'failed_at' => (string) $failedJob->failed_at,
            'queue' => (string) $failedJob->queue,
            'connection' => (string) $failedJob->connection,
            'exceptionClass' => $this->exceptionClass($failedJob->exception),
            'exceptionPreview' => $this->exceptionPreviewBuilder->build($failedJob->exception),
        ];
    }

    private function exceptionClass(string $exception): string
    {
        $firstLine = preg_split('/\r\n|\r|\n/', $exception, 2)[0] ?? '';

        if (preg_match('/^([A-Za-z_]\w*(?:\\\\[A-Za-z_]\w*)*):/', $firstLine, $matches) !== 1) {
            return 'unknown';
        }

        return $matches[1];
    }
}
