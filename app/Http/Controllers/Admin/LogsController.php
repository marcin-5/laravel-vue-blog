<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\IndexNowSubmitJob;
use App\Models\IndexNowSubmission;
use App\Services\IndexNowFailureRetryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LogsController extends Controller
{
    private const array PER_PAGE_OPTIONS = [10, 25, 50, 100];

    private const array SUBMISSION_RETENTION_PERIODS = ['day', 'week', 'month', 'three_months', 'year'];

    private const int INDEX_NOW_FAILURES_LIMIT = 10;

    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'string', Rule::in(['indexnow'])],
            'per_page' => ['sometimes', 'integer', Rule::in(self::PER_PAGE_OPTIONS)],
        ]);
        $perPage = (int) ($validated['per_page'] ?? 25);

        $logs = IndexNowSubmission::query()
            ->with(['blog:id,name', 'post:id,title'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('app/admin/Logs', [
            'logs' => $logs,
            'type' => $validated['type'] ?? 'indexnow',
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'indexNowFailureCount' => DB::table('failed_jobs')
                ->where('payload', 'like', '%IndexNowSubmitJob%')
                ->count(),
            'logTypes' => [
                ['value' => 'indexnow', 'label' => 'IndexNow'],
            ],
        ]);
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
