<?php

use App\Models\UserAgent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('prunes expired event batches without deleting all-time counters or unique views', function () {
    $this->travelTo('2026-12-13 12:00:00');
    config(['stats.retention_months' => 13, 'stats.deletion_batch_size' => 1]);

    $cutoff = now()->subMonths(13);
    $userAgent = UserAgent::factory()->create();
    $viewableType = 'App\\Models\\Post';
    $viewableId = 42;

    foreach (['page_view_events', 'anonymous_view_events', 'bot_view_events', 'markdown_view_events'] as $table) {
        $rows = [];

        foreach ([$cutoff->copy()->subSecond(), $cutoff->copy()->subDay()] as $expiredAt) {
            $row = [
                'viewable_type' => $viewableType,
                'viewable_id' => $viewableId,
                'idempotency_key' => (string) Str::uuid(),
                'created_at' => $expiredAt,
                'updated_at' => $expiredAt,
            ];

            if ($table === 'page_view_events') {
                $row['viewer_key_hash'] = hash('sha256', 'V:retained-viewer');
            }

            $rows[] = $row;
        }

        $boundaryRow = [
            'viewable_type' => $viewableType,
            'viewable_id' => $viewableId,
            'idempotency_key' => (string) Str::uuid(),
            'created_at' => $cutoff,
            'updated_at' => $cutoff,
        ];

        if ($table === 'page_view_events') {
            $boundaryRow['viewer_key_hash'] = hash('sha256', 'V:retained-viewer');
        }

        $rows[] = $boundaryRow;
        DB::table($table)->insert($rows);
    }

    DB::table('page_views')->insert([
        'visitor_id' => 'permanent-visitor',
        'viewable_type' => $viewableType,
        'viewable_id' => $viewableId,
        'user_agent_id' => $userAgent->id,
        'created_at' => $cutoff->copy()->subYear(),
        'updated_at' => $cutoff->copy()->subYear(),
    ]);
    DB::table('anonymous_views')->insert([
        'user_agent_id' => $userAgent->id,
        'viewable_type' => $viewableType,
        'viewable_id' => $viewableId,
        'hits' => 17,
        'last_seen_at' => $cutoff->copy()->subYear(),
        'created_at' => $cutoff->copy()->subYear(),
        'updated_at' => $cutoff->copy()->subYear(),
    ]);
    DB::table('bot_views')->insert([
        'user_agent_id' => $userAgent->id,
        'viewable_type' => $viewableType,
        'viewable_id' => $viewableId,
        'hits' => 23,
        'last_seen_at' => $cutoff->copy()->subYear(),
        'created_at' => $cutoff->copy()->subYear(),
        'updated_at' => $cutoff->copy()->subYear(),
    ]);
    DB::table('markdown_views')->insert([
        'viewable_type' => $viewableType,
        'viewable_id' => $viewableId,
        'ip_address' => '198.51.100.1',
        'user_agent' => 'Markdown client',
        'hits' => 29,
        'last_seen_at' => $cutoff->copy()->subYear(),
        'created_at' => $cutoff->copy()->subYear(),
        'updated_at' => $cutoff->copy()->subYear(),
    ]);

    $this->artisan('stats:prune-view-events')->assertExitCode(0);

    expect(DB::table('page_view_events')->count())->toBe(1)
        ->and(DB::table('anonymous_view_events')->count())->toBe(1)
        ->and(DB::table('bot_view_events')->count())->toBe(1)
        ->and(DB::table('markdown_view_events')->count())->toBe(1)
        ->and(DB::table('page_views')->count())->toBe(1)
        ->and(DB::table('anonymous_views')->value('hits'))->toBe(17)
        ->and(DB::table('bot_views')->value('hits'))->toBe(23)
        ->and(DB::table('markdown_views')->value('hits'))->toBe(29);
});
