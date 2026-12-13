<?php

use App\Jobs\StoreAnonymousView;
use App\Jobs\StoreBotView;
use App\Jobs\StorePageView;
use App\Models\AnonymousView;
use App\Models\Blog;
use App\Models\BotView;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('records one consented event per idempotency key and preserves unique lifetime views', function () {
    $blog = Blog::factory()->for(User::factory())->create();
    $occurredAt = now()->subHour();
    $data = [
        'user_id' => null,
        'visitor_id' => 'visitor-1',
        'session_id' => 'session-1',
        'viewable_type' => $blog->getMorphClass(),
        'viewable_id' => $blog->getKey(),
        'ip_address' => '192.0.2.1',
        'user_agent' => 'Mozilla/5.0',
        'fingerprint' => null,
        'idempotency_key' => (string) Str::uuid(),
        'occurred_at' => $occurredAt,
    ];

    StorePageView::dispatchSync($data);
    StorePageView::dispatchSync($data);
    StorePageView::dispatchSync([
        ...$data,
        'idempotency_key' => (string) Str::uuid(),
        'occurred_at' => $occurredAt->copy()->addHour(),
    ]);

    expect(DB::table('page_view_events')->count())
        ->toBe(2)
        ->and(DB::table('page_views')->count())->toBe(1)
        ->and(DB::table('page_view_events')->value('viewer_key_hash'))
        ->toBe(hash('sha256', 'V:visitor-1'));
});

it('increments anonymous and bot aggregates once for each distinct captured event', function () {
    $blog = Blog::factory()->for(User::factory())->create();
    $anonymousData = [
        'viewable_type' => $blog->getMorphClass(),
        'viewable_id' => $blog->getKey(),
        'user_agent' => 'Mozilla/5.0',
        'idempotency_key' => (string) Str::uuid(),
        'occurred_at' => now(),
    ];
    $botData = [
        ...$anonymousData,
        'user_agent' => 'Googlebot/2.1',
        'idempotency_key' => (string) Str::uuid(),
    ];

    StoreAnonymousView::dispatchSync($anonymousData);
    StoreAnonymousView::dispatchSync($anonymousData);
    StoreAnonymousView::dispatchSync([
        ...$anonymousData,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    StoreBotView::dispatchSync($botData);
    StoreBotView::dispatchSync($botData);
    StoreBotView::dispatchSync([
        ...$botData,
        'idempotency_key' => (string) Str::uuid(),
    ]);

    expect(DB::table('anonymous_view_events')->count())
        ->toBe(2)
        ->and(AnonymousView::query()->value('hits'))->toBe(2)
        ->and(DB::table('bot_view_events')->count())->toBe(2)
        ->and(BotView::query()->value('hits'))->toBe(2);
});

it('rolls back an anonymous event when its aggregate update fails', function () {
    $blog = Blog::factory()->for(User::factory())->create();
    $data = [
        'viewable_type' => $blog->getMorphClass(),
        'viewable_id' => $blog->getKey(),
        'user_agent' => 'Mozilla/5.0',
        'idempotency_key' => (string) Str::uuid(),
        'occurred_at' => now(),
    ];

    StoreAnonymousView::dispatchSync($data);
    DB::statement(
        "CREATE TRIGGER fail_anonymous_view_update BEFORE UPDATE ON anonymous_views BEGIN SELECT RAISE(ABORT, 'forced failure'); END",
    );

    expect(static fn() => StoreAnonymousView::dispatchSync([
        ...$data,
        'idempotency_key' => (string) Str::uuid(),
    ]))->toThrow(QueryException::class);

    expect(DB::table('anonymous_view_events')->count())
        ->toBe(1)
        ->and(AnonymousView::query()->value('hits'))->toBe(1);
});
