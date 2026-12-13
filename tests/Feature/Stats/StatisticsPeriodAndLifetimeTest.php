<?php

use App\Enums\StatsRange;
use App\Enums\StatsSort;
use App\Models\AnonymousView;
use App\Models\Blog;
use App\Models\BotView;
use App\Models\MarkdownView;
use App\Models\PageView;
use App\Models\Post;
use App\Models\User;
use App\Models\UserAgent;
use App\DataTransferObjects\Stats\StatsCriteria;
use App\Services\StatsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('returns distinct consented viewers and source hits for the period alongside lifetime totals', function () {
    $this->travelTo('2026-12-13 12:00:00');
    DB::table('statistics_metadata')->insert([
        'id' => 1,
        'complete_from' => '2026-01-01 00:00:00',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $owner = User::factory()->create();
    $blog = Blog::factory()->for($owner)->create();
    $firstPost = Post::factory()->for($blog)->create();
    $secondPost = Post::factory()->for($blog)->create();
    $anonymousOnlyPost = Post::factory()->for($blog)->create();
    $postWithoutViews = Post::factory()->for($blog)->create();
    $firstViewer = User::factory()->create();
    $secondViewer = User::factory()->create();
    $userAgent = UserAgent::factory()->create();
    $blogType = $blog->getMorphClass();
    $postType = $firstPost->getMorphClass();
    $insidePeriod = now()->subDays(2);

    $recordEvent = static function (
        string $table,
        string $viewableType,
        int $viewableId,
        ?string $viewerKeyHash = null,
        ?DateTimeInterface $occurredAt = null,
    ): void {
        $occurredAt ??= now()->subDay();
        $event = [
            'viewable_type' => $viewableType,
            'viewable_id' => $viewableId,
            'idempotency_key' => (string) Str::uuid(),
            'created_at' => $occurredAt,
            'updated_at' => $occurredAt,
        ];

        if ($table === 'page_view_events') {
            $event['viewer_key_hash'] = $viewerKeyHash;
        }

        DB::table($table)->insert($event);
    };

    $firstViewerHash = hash('sha256', 'U:' . $firstViewer->id);
    $secondViewerHash = hash('sha256', 'U:' . $secondViewer->id);
    $recordEvent('page_view_events', $blogType, $blog->id, $firstViewerHash, $insidePeriod);
    $recordEvent('page_view_events', $blogType, $blog->id, $firstViewerHash, $insidePeriod->copy()->addHour());
    $recordEvent('page_view_events', $blogType, $blog->id, $secondViewerHash, now()->subDays(8));
    $recordEvent('page_view_events', $postType, $firstPost->id, $firstViewerHash, $insidePeriod);
    $recordEvent('page_view_events', $postType, $firstPost->id, $firstViewerHash, $insidePeriod->copy()->addHour());
    $recordEvent('page_view_events', $postType, $firstPost->id, $secondViewerHash, $insidePeriod);
    $recordEvent('page_view_events', $postType, $firstPost->id, $secondViewerHash, now()->subDays(8));
    $recordEvent('page_view_events', $postType, $secondPost->id, $firstViewerHash, $insidePeriod);

    foreach (range(1, 3) as $_) {
        $recordEvent('anonymous_view_events', $postType, $firstPost->id);
    }
    $recordEvent('anonymous_view_events', $postType, $anonymousOnlyPost->id);
    foreach (range(1, 2) as $_) {
        $recordEvent('bot_view_events', $postType, $firstPost->id);
    }
    $recordEvent('markdown_view_events', $blogType, $blog->id);
    foreach (range(1, 2) as $_) {
        $recordEvent('markdown_view_events', $postType, $firstPost->id);
    }
    $recordEvent('markdown_view_events', $postType, $secondPost->id);

    foreach ([[$firstPost, $firstViewer], [$firstPost, $secondViewer], [$secondPost, $firstViewer]] as [$post, $viewer]) {
        PageView::query()->create([
            'user_id' => $viewer->id,
            'viewable_type' => $postType,
            'viewable_id' => $post->id,
            'ip_address' => '192.0.2.10',
            'user_agent' => 'Test browser',
        ]);
    }

    foreach (range(1, 5) as $_) {
        $historicalViewer = User::factory()->create();
        PageView::query()->create([
            'user_id' => $historicalViewer->id,
            'viewable_type' => $postType,
            'viewable_id' => $secondPost->id,
            'ip_address' => '192.0.2.11',
            'user_agent' => 'Test browser',
        ]);
    }
    PageView::query()->create([
        'user_id' => $firstViewer->id,
        'viewable_type' => $blogType,
        'viewable_id' => $blog->id,
        'ip_address' => '192.0.2.10',
        'user_agent' => 'Test browser',
    ]);

    AnonymousView::query()->create([
        'user_agent_id' => $userAgent->id,
        'viewable_type' => $postType,
        'viewable_id' => $firstPost->id,
        'hits' => 10,
        'last_seen_at' => now(),
    ]);
    AnonymousView::query()->create([
        'user_agent_id' => $userAgent->id,
        'viewable_type' => $postType,
        'viewable_id' => $anonymousOnlyPost->id,
        'hits' => 4,
        'last_seen_at' => now(),
    ]);
    BotView::query()->create([
        'user_agent_id' => $userAgent->id,
        'viewable_type' => $postType,
        'viewable_id' => $firstPost->id,
        'hits' => 6,
        'last_seen_at' => now(),
    ]);
    MarkdownView::query()->create([
        'viewable_type' => $blogType,
        'viewable_id' => $blog->id,
        'ip_address' => '198.51.100.10',
        'user_agent' => 'Markdown client',
        'hits' => 3,
        'last_seen_at' => now(),
    ]);
    MarkdownView::query()->create([
        'viewable_type' => $postType,
        'viewable_id' => $firstPost->id,
        'ip_address' => '198.51.100.11',
        'user_agent' => 'Markdown client',
        'hits' => 12,
        'last_seen_at' => now(),
    ]);
    MarkdownView::query()->create([
        'viewable_type' => $postType,
        'viewable_id' => $secondPost->id,
        'ip_address' => '198.51.100.12',
        'user_agent' => 'Markdown client',
        'hits' => 8,
        'last_seen_at' => now(),
    ]);

    $service = app(StatsService::class);
    $criteria = new StatsCriteria(
        range: StatsRange::Week,
        blogId: $blog->id,
        limit: null,
        sort: StatsSort::ViewsDesc,
    );
    $postRows = $service->postViews($criteria)->keyBy('post_id');
    $blogRow = $service->blogViews($criteria)->firstWhere('blog_id', $blog->id);

    expect($postRows)->toHaveCount(3)
        ->and($postRows->keys()->all())->toBe([$firstPost->id, $secondPost->id, $anonymousOnlyPost->id])
        ->and($postRows[$firstPost->id]['views'])->toBe(2)
        ->and($postRows[$firstPost->id]['total_views'])->toBe(2)
        ->and($postRows[$firstPost->id]['anonymous_views'])->toBe(3)
        ->and($postRows[$firstPost->id]['total_anonymous_views'])->toBe(10)
        ->and($postRows[$firstPost->id]['bot_views'])->toBe(2)
        ->and($postRows[$firstPost->id]['total_bot_views'])->toBe(6)
        ->and($postRows[$firstPost->id]['markdown_views'])->toBe(2)
        ->and($postRows[$firstPost->id]['total_markdown_views'])->toBe(12)
        ->and($postRows[$anonymousOnlyPost->id]['views'])->toBe(0)
        ->and($postRows[$anonymousOnlyPost->id]['anonymous_views'])->toBe(1)
        ->and($postRows->has($postWithoutViews->id))->toBeFalse()
        ->and($blogRow['views'])->toBe(1)
        ->and($blogRow['unique_views'])->toBe(1)
        ->and($blogRow['post_views'])->toBe(3)
        ->and($blogRow['total_post_views'])->toBe(8)
        ->and($blogRow['unique_post_views'])->toBe(2)
        ->and($blogRow['total_unique_post_views'])->toBe(7)
        ->and($blogRow['markdown_views'])->toBe(4)
        ->and($blogRow['total_markdown_views'])->toBe(23);
});

it('sorts blog rows by the selected period rather than lifetime totals', function () {
    $this->travelTo('2026-12-13 12:00:00');
    DB::table('statistics_metadata')->insert([
        'id' => 1,
        'complete_from' => '2026-01-01 00:00:00',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $owner = User::factory()->create();
    $higherPeriodBlog = Blog::factory()->for($owner)->create();
    $higherLifetimeBlog = Blog::factory()->for($owner)->create();
    $periodViewers = User::factory()->count(2)->create();
    $historicalAndPeriodViewers = User::factory()->count(5)->create();
    $occurredAt = now()->subDay();

    foreach ($periodViewers as $viewer) {
        PageView::query()->create([
            'user_id' => $viewer->id,
            'viewable_type' => $higherPeriodBlog->getMorphClass(),
            'viewable_id' => $higherPeriodBlog->id,
            'ip_address' => '192.0.2.40',
            'user_agent' => 'Test browser',
        ]);
        DB::table('page_view_events')->insert([
            'viewable_type' => $higherPeriodBlog->getMorphClass(),
            'viewable_id' => $higherPeriodBlog->id,
            'viewer_key_hash' => hash('sha256', 'U:' . $viewer->id),
            'idempotency_key' => (string) Str::uuid(),
            'created_at' => $occurredAt,
            'updated_at' => $occurredAt,
        ]);
    }

    foreach ($historicalAndPeriodViewers as $index => $viewer) {
        $pageView = PageView::query()->create([
            'user_id' => $viewer->id,
            'viewable_type' => $higherLifetimeBlog->getMorphClass(),
            'viewable_id' => $higherLifetimeBlog->id,
            'ip_address' => '192.0.2.41',
            'user_agent' => 'Test browser',
        ]);
        $pageView->created_at = $index === 0 ? $occurredAt : $occurredAt->copy()->subDays(8);
        $pageView->save();
    }

    DB::table('page_view_events')->insert([
        'viewable_type' => $higherLifetimeBlog->getMorphClass(),
        'viewable_id' => $higherLifetimeBlog->id,
        'viewer_key_hash' => hash('sha256', 'U:' . $historicalAndPeriodViewers->first()->id),
        'idempotency_key' => (string) Str::uuid(),
        'created_at' => $occurredAt,
        'updated_at' => $occurredAt,
    ]);

    $rows = app(StatsService::class)->blogViews(new StatsCriteria(
        range: StatsRange::Week,
        sort: StatsSort::ViewsDesc,
        limit: null,
    ));

    expect($rows->pluck('blog_id')->all())->toBe([$higherPeriodBlog->id, $higherLifetimeBlog->id])
        ->and($rows->first()['views'])->toBe(2)
        ->and($rows->last()['views'])->toBe(1)
        ->and($rows->last()['total_views'])->toBe(5);
});

it('returns unavailable period values without coverage metadata and keeps lifetime totals', function () {
    $owner = User::factory()->create();
    $blog = Blog::factory()->for($owner)->create();
    $post = Post::factory()->for($blog)->create();
    $viewer = User::factory()->create();
    $userAgent = UserAgent::factory()->create();
    $postType = $post->getMorphClass();

    PageView::query()->create([
        'user_id' => $viewer->id,
        'viewable_type' => $postType,
        'viewable_id' => $post->id,
        'ip_address' => '192.0.2.20',
        'user_agent' => 'Test browser',
    ]);
    AnonymousView::query()->create([
        'user_agent_id' => $userAgent->id,
        'viewable_type' => $postType,
        'viewable_id' => $post->id,
        'hits' => 5,
        'last_seen_at' => now(),
    ]);

    $service = app(StatsService::class);
    $weekCriteria = new StatsCriteria(range: StatsRange::Week, blogId: $blog->id, limit: null);
    $lifetimeCriteria = new StatsCriteria(range: StatsRange::Lifetime, blogId: $blog->id, limit: null);
    $weekPost = $service->postViews($weekCriteria)->first();
    $lifetimePost = $service->postViews($lifetimeCriteria)->first();
    $lifetimeBlog = $service->blogViews($lifetimeCriteria)->firstWhere('blog_id', $blog->id);

    expect($weekPost['views'])->toBeNull()
        ->and($weekPost['anonymous_views'])->toBeNull()
        ->and($weekPost['total_views'])->toBe(1)
        ->and($weekPost['total_anonymous_views'])->toBe(5)
        ->and($lifetimePost['views'])->toBe($lifetimePost['total_views'])
        ->and($lifetimePost['anonymous_views'])->toBe($lifetimePost['total_anonymous_views'])
        ->and($lifetimeBlog['views'])->toBe($lifetimeBlog['total_views'])
        ->and($lifetimeBlog['post_views'])->toBe($lifetimeBlog['total_post_views']);
});

it('marks a period unavailable when it starts before complete statistics coverage', function () {
    $this->travelTo('2026-12-13 12:00:00');
    DB::table('statistics_metadata')->insert([
        'id' => 1,
        'complete_from' => '2026-12-07 00:00:00',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $owner = User::factory()->create();
    $blog = Blog::factory()->for($owner)->create();
    $post = Post::factory()->for($blog)->create();
    PageView::query()->create([
        'viewable_type' => $post->getMorphClass(),
        'viewable_id' => $post->id,
        'visitor_id' => 'known-visitor',
        'ip_address' => '192.0.2.30',
        'user_agent' => 'Test browser',
    ]);

    $rows = app(StatsService::class)->postViews(new StatsCriteria(
        range: StatsRange::Week,
        blogId: $blog->id,
        limit: null,
    ));

    expect($rows->first()['views'])->toBeNull()
        ->and($rows->first()['total_views'])->toBe(1);
});
