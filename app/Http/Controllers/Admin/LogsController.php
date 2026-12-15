<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\IndexNowSubmitJob;
use App\Models\IndexNowSubmission;
use App\Services\Admin\ApplicationErrorLogReader;
use App\Services\Admin\MailLogReader;
use App\Services\IndexNowFailureRetryService;
use App\Support\Admin\ExceptionPreviewBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use JsonException;

class LogsController extends Controller
{
    private const array PER_PAGE_OPTIONS = [10, 25, 50, 100];

    private const array SUBMISSION_RETENTION_PERIODS = ['day', 'week', 'month', 'three_months', 'year'];

    private const array APPLICATION_ERROR_PRESET_DAYS = [1, 2, 3, 4, 5, 6, 7];

    private const int INDEX_NOW_FAILURES_LIMIT = 10;

    public function index(
        Request $request,
        ApplicationErrorLogReader $errorLogReader,
        MailLogReader $mailLogReader,
        ExceptionPreviewBuilder $exceptionPreviewBuilder,
    ): Response {
        $rules = [
            'type' => ['sometimes', 'string', Rule::in(['indexnow', 'app-errors', 'failed-jobs', 'mail'])],
            'per_page' => ['sometimes', 'integer', Rule::in(self::PER_PAGE_OPTIONS)],
        ];

        $failedJobsAvailable = Schema::hasTable('failed_jobs');
        $failedJobsQueues = [];

        if ($request->query('type') === 'failed-jobs') {
            if ($failedJobsAvailable) {
                $failedJobsQueues = DB::table('failed_jobs')
                    ->select('queue')
                    ->distinct()
                    ->orderBy('queue')
                    ->pluck('queue')
                    ->all();
                $rules['queue'] = ['sometimes', 'string', Rule::in($failedJobsQueues)];
            } else {
                $rules['queue'] = ['sometimes', 'string'];
            }
        }

        if ($request->query('type') === 'app-errors') {
            $rules['date_mode'] = ['sometimes', 'string', Rule::in(['preset', 'custom'])];
            $rules['days'] = ['sometimes', 'integer', Rule::in(self::APPLICATION_ERROR_PRESET_DAYS)];
            $rules['from'] = ['sometimes', 'nullable', 'date_format:Y-m-d'];
            $rules['to'] = ['sometimes', 'nullable', 'date_format:Y-m-d'];
            $rules['level'] = ['sometimes', 'string', Rule::in(['all', 'error', 'critical'])];

            if ($request->filled('from')) {
                $rules['to'][] = 'after_or_equal:from';
            }
        }

        if ($request->query('type') === 'mail') {
            $rules['jobType'] = ['sometimes', 'nullable', 'string', Rule::in(MailLogReader::MAIL_JOB_TYPES)];
            $rules['from'] = ['sometimes', 'nullable', 'date_format:Y-m-d'];
            $rules['to'] = ['sometimes', 'nullable', 'date_format:Y-m-d'];
            $rules['newsletter_page'] = ['sometimes', 'integer', 'min:1'];
            $rules['failed_mail_page'] = ['sometimes', 'integer', 'min:1'];

            if ($request->filled('from')) {
                $rules['to'][] = 'after_or_equal:from';
            }
        }

        $validated = $request->validate($rules);
        $perPage = (int) ($validated['per_page'] ?? 25);
        $type = $validated['type'] ?? 'indexnow';

        $logs = IndexNowSubmission::query()
            ->with(['blog:id,name', 'post:id,title'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $props = [
            'logs' => $logs,
            'type' => $type,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'indexNowFailureCount' => $failedJobsAvailable
                ? DB::table('failed_jobs')->where('payload', 'like', '%IndexNowSubmitJob%')->count()
                : 0,
            'logTypes' => [
                ['value' => 'indexnow', 'label' => 'IndexNow'],
                ['value' => 'app-errors', 'label' => 'Application errors'],
                ['value' => 'failed-jobs', 'label' => 'Failed jobs'],
                ['value' => 'mail', 'label' => 'Newsletter and mail'],
            ],
        ];

        if ($type === 'app-errors') {
            $props['appErrors'] = $this->applicationErrorsProps($request, $validated, $perPage, $errorLogReader);
        }

        if ($type === 'failed-jobs') {
            $props['failedJobs'] = $this->failedJobsProps(
                $request,
                $validated,
                $perPage,
                $failedJobsAvailable,
                $failedJobsQueues,
                $exceptionPreviewBuilder,
            );
        }

        if ($type === 'mail') {
            $props = array_merge($props, $this->mailLogsProps($validated, $perPage, $mailLogReader));
        }

        return Inertia::render('app/admin/Logs', $props);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{
     *     newsletter: array{available: bool, logs: LengthAwarePaginator},
     *     failedMailJobs: array{available: bool, logs: LengthAwarePaginator},
     *     filters: array{jobType: ?string, from: ?string, to: ?string}
     * }
     */
    private function mailLogsProps(array $validated, int $perPage, MailLogReader $mailLogReader): array
    {
        $timezone = config('app.timezone', 'UTC');
        $from = isset($validated['from'])
            ? CarbonImmutable::parse($validated['from'], $timezone)
            : null;
        $to = isset($validated['to'])
            ? CarbonImmutable::parse($validated['to'], $timezone)
            : null;
        $jobType = is_string($validated['jobType'] ?? null) ? $validated['jobType'] : null;

        return [
            'newsletter' => $mailLogReader->readNewsletter($from, $to, $perPage),
            'failedMailJobs' => $mailLogReader->readFailedMailJobs($from, $to, $jobType, $perPage),
            'filters' => [
                'jobType' => $jobType,
                'from' => $validated['from'] ?? null,
                'to' => $validated['to'] ?? null,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{
     *     source: array{available: bool, channel: string},
     *     filters: array{date_mode: string, days: int, from: ?string, to: ?string, level: string},
     *     logs: LengthAwarePaginator
     * }
     */
    private function applicationErrorsProps(
        Request $request,
        array $validated,
        int $perPage,
        ApplicationErrorLogReader $errorLogReader,
    ): array {
        $timezone = config('app.timezone', 'UTC');
        $dateMode = $validated['date_mode'] ?? ($request->filled('from') || $request->filled(
            'to',
        ) ? 'custom' : 'preset');
        $days = (int) ($validated['days'] ?? 1);

        if ($dateMode === 'preset') {
            $today = CarbonImmutable::now($timezone)->startOfDay();
            $from = $today->subDays($days - 1);
            $to = $today->endOfDay();
        } else {
            $from = isset($validated['from'])
                ? CarbonImmutable::parse($validated['from'], $timezone)->startOfDay()
                : null;
            $to = isset($validated['to'])
                ? CarbonImmutable::parse($validated['to'], $timezone)->endOfDay()
                : null;
        }

        $level = $validated['level'] ?? 'all';
        $result = $errorLogReader->read($from, $to);
        $entries = array_values(
            array_filter($result['entries'], static function (array $entry) use ($from, $to, $level, $timezone): bool {
                if ($level !== 'all' && $entry['level'] !== $level) {
                    return false;
                }

                $timestamp = CarbonImmutable::parse($entry['timestamp'], $timezone);

                return ($from === null || $timestamp->greaterThanOrEqualTo($from))
                    && ($to === null || $timestamp->lessThanOrEqualTo($to));
            }),
        );
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $logs = new LengthAwarePaginator(
            array_slice($entries, ($currentPage - 1) * $perPage, $perPage),
            count($entries),
            $perPage,
            $currentPage,
            ['path' => $request->url()],
        );
        $logs->appends($request->query());

        return [
            'source' => [
                'available' => $result['available'],
                'channel' => $result['channel'],
            ],
            'filters' => [
                'date_mode' => $dateMode,
                'days' => $days,
                'from' => $from?->format('Y-m-d'),
                'to' => $to?->format('Y-m-d'),
                'level' => $level,
            ],
            'logs' => $logs,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  list<string>  $queues
     * @return array{
     *     available: bool,
     *     filters: array{queue: ?string},
     *     queues: list<string>,
     *     logs: LengthAwarePaginator
     * }
     */
    private function failedJobsProps(
        Request $request,
        array $validated,
        int $perPage,
        bool $available,
        array $queues,
        ExceptionPreviewBuilder $exceptionPreviewBuilder,
    ): array {
        $queue = $validated['queue'] ?? null;

        if (!$available) {
            return [
                'available' => false,
                'filters' => ['queue' => is_string($queue) ? $queue : null],
                'queues' => [],
                'logs' => new LengthAwarePaginator(
                    [],
                    0,
                    $perPage,
                    LengthAwarePaginator::resolveCurrentPage(),
                    ['path' => $request->url()],
                )->withQueryString(),
            ];
        }

        $query = DB::table('failed_jobs')->select([
            'uuid',
            'connection',
            'queue',
            'payload',
            'exception',
            'failed_at',
        ]);

        if (is_string($queue)) {
            $query->where('queue', $queue);
        }

        $logs = $query
            ->orderByDesc('failed_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $logs->setCollection(
            $logs
                ->getCollection()
                ->map(function (object $failedJob) use ($exceptionPreviewBuilder): ?array {
                    try {
                        $payload = json_decode($failedJob->payload, true, 512, JSON_THROW_ON_ERROR);
                    } catch (JsonException) {
                        return null;
                    }

                    if (!is_array($payload)) {
                        return null;
                    }

                    $displayName = data_get($payload, 'displayName')
                        ?? data_get($payload, 'job')
                        ?? '[unknown job]';

                    return [
                        'uuid' => $failedJob->uuid,
                        'displayName' => is_string($displayName) ? $displayName : '[unknown job]',
                        'queue' => $failedJob->queue,
                        'connection' => $failedJob->connection,
                        'failed_at' => $failedJob->failed_at,
                        'exceptionPreview' => $exceptionPreviewBuilder->build($failedJob->exception),
                    ];
                })
                ->filter()
                ->values(),
        );

        return [
            'available' => true,
            'filters' => ['queue' => is_string($queue) ? $queue : null],
            'queues' => $queues,
            'logs' => $logs,
        ];
    }

    public function indexNowFailures(ExceptionPreviewBuilder $exceptionPreviewBuilder): JsonResponse
    {
        $failures = DB::table('failed_jobs')
            ->select(['uuid', 'failed_at', 'exception'])
            ->where('payload', 'like', '%IndexNowSubmitJob%')
            ->orderByDesc('failed_at')
            ->orderByDesc('id')
            ->limit(self::INDEX_NOW_FAILURES_LIMIT)
            ->get()
            ->map(fn(object $failure): array => [
                'uuid' => $failure->uuid,
                'failed_at' => $failure->failed_at,
                'exceptionPreview' => $exceptionPreviewBuilder->build($failure->exception),
            ]);

        return response()->json(['failures' => $failures]);
    }

    public function clearOldSubmissions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period' => ['required', 'string', Rule::in(self::SUBMISSION_RETENTION_PERIODS)],
        ]);

        $now = now();
        $cutoff = match ($validated['period']) {
            'day' => $now->copy()->subDay(),
            'week' => $now->copy()->subWeek(),
            'month' => $now->copy()->subMonth(),
            'three_months' => $now->copy()->subMonths(3),
            'year' => $now->copy()->subYear(),
        };

        $cleared = IndexNowSubmission::query()
            ->where('submitted_at', '<', $cutoff)
            ->delete();

        return response()->json(['cleared' => $cleared]);
    }

    public function clearIndexNowFailures(): JsonResponse
    {
        $failedJobUuids = DB::table('failed_jobs')
            ->select(['uuid', 'payload'])
            ->where('payload', 'like', '%IndexNowSubmitJob%')
            ->get()
            ->filter(function (object $failedJob): bool {
                $payload = json_decode($failedJob->payload, true, 512, JSON_THROW_ON_ERROR);

                return is_array($payload) && ($payload['data']['commandName'] ?? null) === IndexNowSubmitJob::class;
            })
            ->pluck('uuid')
            ->all();

        $cleared = $failedJobUuids === []
            ? 0
            : DB::table('failed_jobs')->whereIn('uuid', $failedJobUuids)->delete();

        return response()->json(['cleared' => $cleared]);
    }

    public function retryIndexNowFailure(string $uuid, IndexNowFailureRetryService $retryService): JsonResponse
    {
        if (!$retryService->retry($uuid)) {
            abort(404);
        }

        return response()->json(['retried' => true]);
    }
}
