<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\IndexNowSubmitJob;
use App\Models\IndexNowSubmission;
use App\Services\Admin\ApplicationErrorLogReader;
use App\Services\IndexNowFailureRetryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LogsController extends Controller
{
    private const array PER_PAGE_OPTIONS = [10, 25, 50, 100];

    private const array SUBMISSION_RETENTION_PERIODS = ['day', 'week', 'month', 'three_months', 'year'];

    private const array APPLICATION_ERROR_PRESET_DAYS = [1, 2, 3, 4, 5, 6, 7];

    private const int INDEX_NOW_FAILURES_LIMIT = 10;

    public function index(Request $request, ApplicationErrorLogReader $errorLogReader): Response
    {
        $rules = [
            'type' => ['sometimes', 'string', Rule::in(['indexnow', 'app-errors'])],
            'per_page' => ['sometimes', 'integer', Rule::in(self::PER_PAGE_OPTIONS)],
        ];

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

        $validated = $request->validate($rules);
        $perPage = (int) ($validated['per_page'] ?? 25);

        $logs = IndexNowSubmission::query()
            ->with(['blog:id,name', 'post:id,title'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $type = $validated['type'] ?? 'indexnow';
        $props = [
            'logs' => $logs,
            'type' => $type,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'indexNowFailureCount' => DB::table('failed_jobs')
                ->where('payload', 'like', '%IndexNowSubmitJob%')
                ->count(),
            'logTypes' => [
                ['value' => 'indexnow', 'label' => 'IndexNow'],
                ['value' => 'app-errors', 'label' => 'Application errors'],
            ],
        ];

        if ($type === 'app-errors') {
            $props['appErrors'] = $this->applicationErrorsProps($request, $validated, $perPage, $errorLogReader);
        }

        return Inertia::render('app/admin/Logs', $props);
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
        $dateMode = $validated['date_mode'] ?? ($request->filled('from') || $request->filled('to') ? 'custom' : 'preset');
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

    public function indexNowFailures(): JsonResponse
    {
        $failures = DB::table('failed_jobs')
            ->select(['uuid', 'failed_at', 'exception'])
            ->where('payload', 'like', '%IndexNowSubmitJob%')
            ->orderByDesc('failed_at')
            ->orderByDesc('id')
            ->limit(self::INDEX_NOW_FAILURES_LIMIT)
            ->get();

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
