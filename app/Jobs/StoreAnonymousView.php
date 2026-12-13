<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\AnonymousView;
use App\Models\RecentReferrer;
use App\Models\UserAgent;
use App\Services\UserAgentNormalizer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;
use UAParser\Exception\FileNotFoundException;

class StoreAnonymousView implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    private readonly array $data;

    public function __construct(array $data)
    {
        $data['idempotency_key'] ??= (string) Str::uuid();
        $data['occurred_at'] ??= now();
        $this->data = $data;
    }

    /**
     * Execute the job.
     * @throws FileNotFoundException
     * @throws Throwable
     */
    public function handle(): void
    {
        $normalizer = new UserAgentNormalizer;
        $normalizedUa = $normalizer->normalize($this->data['user_agent'] ?? null);

        $userAgent = UserAgent::firstOrCreate(['name' => $normalizedUa]);

        $occurredAt = $this->data['occurred_at'];
        $eventInserted = DB::transaction(function () use ($occurredAt, $userAgent): bool {
            $inserted = DB::table('anonymous_view_events')->insertOrIgnore([
                'viewable_type' => $this->data['viewable_type'],
                'viewable_id' => $this->data['viewable_id'],
                'idempotency_key' => $this->data['idempotency_key'],
                'created_at' => $occurredAt,
                'updated_at' => $occurredAt,
            ]);

            if ($inserted === 0) {
                return false;
            }

            AnonymousView::query()->upsert([
                [
                    'user_agent_id' => $userAgent->id,
                    'viewable_type' => $this->data['viewable_type'],
                    'viewable_id' => $this->data['viewable_id'],
                    'hits' => 1,
                    'last_seen_at' => $occurredAt,
                    'created_at' => $occurredAt,
                    'updated_at' => $occurredAt,
                ],
            ], ['user_agent_id', 'viewable_type', 'viewable_id'], [
                'hits' => DB::raw('anonymous_views.hits + 1'),
                'last_seen_at',
                'updated_at',
            ]);

            return true;
        });

        if ($eventInserted && isset($this->data['visited_at'])) {
            RecentReferrer::storeWithinLimit($this->data['referrer_origin'] ?? null, $this->data['visited_at']);
        }
    }
}
