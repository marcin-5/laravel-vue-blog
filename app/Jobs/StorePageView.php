<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\PageView;
use App\Models\RecentReferrer;
use App\Models\VisitorLink;
use App\Services\Stats\UniqueViewerKeyBuilder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Redis;

use Throwable;

use function sprintf;

class StorePageView implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    private readonly array $data;

    public function __construct(array $data)
    {
        $data['idempotency_key'] ??= (string) Str::uuid();
        $data['occurred_at'] ??= now();
        $this->data = $data;
    }

    /**
     * @throws Throwable
     */
    public function handle(UniqueViewerKeyBuilder $uniqueViewerKeyBuilder): void
    {
        // Resolve effective identity: prefer user_id; if absent but visitor maps to a user, use that user_id.
        $data = $this->data;
        $userId = $data['user_id'] ?? null;
        $visitorId = $data['visitor_id'] ?? null;

        if ($userId === null && $visitorId) {
            $link = VisitorLink::query()->where('visitor_id', $visitorId)->first();
            if ($link !== null) {
                $userId = $link->user_id;
            }
        }

        $data['user_id'] = $userId;
        $occurredAt = $data['occurred_at'];
        $pageView = DB::transaction(
            static function () use ($data, $occurredAt, $uniqueViewerKeyBuilder, $userId, $visitorId): ?PageView {
                $eventInserted = DB::table('page_view_events')->insertOrIgnore([
                    'viewable_type' => $data['viewable_type'],
                    'viewable_id' => $data['viewable_id'],
                    'viewer_key_hash' => $uniqueViewerKeyBuilder->hash($data),
                    'idempotency_key' => $data['idempotency_key'],
                    'created_at' => $occurredAt,
                    'updated_at' => $occurredAt,
                ]);

                if ($eventInserted === 0) {
                    return null;
                }

                $identityAttributes = [
                    'viewable_type' => $data['viewable_type'],
                    'viewable_id' => $data['viewable_id'],
                    'user_id' => $userId,
                ];

                if ($userId === null) {
                    $identityAttributes['visitor_id'] = $visitorId;
                }

                $pageView = PageView::query()->firstOrCreate($identityAttributes, [
                    'visitor_id' => $visitorId,
                    'session_id' => $data['session_id'] ?? null,
                    'ip_address' => $data['ip_address'] ?? null,
                    'user_agent' => $data['user_agent'] ?? null,
                    'fingerprint' => $data['fingerprint'] ?? null,
                    'created_at' => $occurredAt,
                    'updated_at' => $occurredAt,
                ]);

                return $pageView->wasRecentlyCreated ? $pageView : null;
            });

        if ($pageView === null) {
            return;
        }

        if (isset($data['visited_at'])) {
            RecentReferrer::storeWithinLimit($data['referrer_origin'] ?? null, $data['visited_at']);
        }

        if (!class_exists(Redis::class)) {
            return;
        }

        // counter update in Redis
        $key = sprintf(
            'page_views:count:%s:%d',
            $pageView->viewable_type,
            $pageView->viewable_id,
        );

        Cache::store('redis')->increment($key);
    }
}
