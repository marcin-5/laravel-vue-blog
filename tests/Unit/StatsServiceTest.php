<?php

use App\Enums\StatsRange;
use App\Enums\UserRole;
use App\Enums\StatsSort;
use App\Models\Blog;
use App\Models\PageView;
use App\Models\Post;
use App\Models\User;
use App\DataTransferObjects\Stats\StatsCriteria;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

function createBlogWithOwner(string $role = UserRole::Blogger->value, array $blogAttributes = []): array
{
    $owner = User::factory()->create(['role' => $role]);
    $blog = Blog::factory()->create(array_merge(['user_id' => $owner->id], $blogAttributes));

    return [$owner, $blog];
}

function createPageView(string $viewableType, int $viewableId, array $extra = []): PageView
{
    return PageView::factory()->create(array_merge([
        'viewable_type' => $viewableType,
        'viewable_id' => $viewableId,
        'ip_address' => '127.0.0.1',
        'session_id' => 'sess_' . uniqid('', true),
        'user_agent' => 'test',
    ], $extra));
}

it('aggregates blog views and post views with default sorting and limits', function () {
    Carbon::setTestNow('2025-01-15 12:00:00');

    [$owner1, $blog1] = createBlogWithOwner();
    [$owner2, $blog2] = createBlogWithOwner();

    $post1 = Post::factory()->create(['blog_id' => $blog1->id, 'title' => 'Post A']);
    $post2 = Post::factory()->create(['blog_id' => $blog2->id, 'title' => 'Post B']);

    // Two blog views for blog1, one for blog2 within range
    $blogMorph = $blog1->getMorphClass();
    foreach (
        [
            ['viewable_id' => $blog1->id],
            ['viewable_id' => $blog1->id],
            ['viewable_id' => $blog2->id],
        ] as $data
    ) {
        createPageView($blogMorph, $data['viewable_id']);
    }

    // Post views
    $postMorph = $post1->getMorphClass();
    foreach (
        [
            ['viewable_id' => $post1->id],
            ['viewable_id' => $post1->id],
            ['viewable_id' => $post2->id],
        ] as $data
    ) {
        createPageView($postMorph, $data['viewable_id']);
    }

    $service = app(StatsService::class);
    $criteria = new StatsCriteria(range: StatsRange::Lifetime, limit: 10);

    $results = $service->blogViews($criteria);

    expect($results)->toHaveCount(2);

    // Default sort is ViewsDesc, so blog1 (2 views) comes first
    $first = $results[0];
    $second = $results[1];

    expect($first['blog_id'])->toBe($blog1->id)
        ->and($first['owner_id'])->toBe($owner1->id)
        ->and($first['views'])->toBe(2)
        // blog1 has two post views from post1
        ->and($first['post_views'])->toBe(2)
        ->and($second['blog_id'])->toBe($blog2->id)
        ->and($second['owner_id'])->toBe($owner2->id)
        ->and($second['views'])->toBe(1)
        ->and($second['post_views'])->toBe(1);
});

it('filters blog stats by blogger and blog and applies name sorting', function () {
    Carbon::setTestNow('2025-01-15 12:00:00');

    [$owner1, $blog1] = createBlogWithOwner(blogAttributes: ['name' => 'Alpha']);
    [, $blog2] = createBlogWithOwner(blogAttributes: ['name' => 'Zulu']);

    $blogMorph = $blog1->getMorphClass();

    // views for both blogs
    foreach (
        [
            ['viewable_id' => $blog1->id],
            ['viewable_id' => $blog2->id],
        ] as $data
    ) {
        createPageView($blogMorph, $data['viewable_id']);
    }

    $service = app(StatsService::class);
    $criteria = new StatsCriteria(
        range: StatsRange::Lifetime,
        bloggerId: $owner1->id,
        blogId: $blog1->id,
        limit: null,
        sort: StatsSort::NameAsc,
    );

    $results = $service->blogViews($criteria);

    expect($results)->toHaveCount(1);

    $row = $results->first();
    expect($row['blog_id'])->toBe($blog1->id)
        ->and($row['owner_id'])->toBe($owner1->id)
        ->and($row['name'])->toBe('Alpha');
});

it('sorts blog stats by the latest view across the blog and its posts', function () {
    Carbon::setTestNow('2025-01-15 12:00:00');

    [, $blog1] = createBlogWithOwner(blogAttributes: ['name' => 'Blog view']);
    [, $blog2] = createBlogWithOwner(blogAttributes: ['name' => 'Post view']);
    $post2 = Post::factory()->create(['blog_id' => $blog2->id, 'title' => 'Post']);

    createPageView($blog1->getMorphClass(), $blog1->id, ['created_at' => '2025-01-10 10:00:00']);
    createPageView($post2->getMorphClass(), $post2->id, ['created_at' => '2025-01-12 10:00:00']);

    $service = app(StatsService::class);
    $ascending = $service->blogViews(new StatsCriteria(
        range: StatsRange::Lifetime,
        limit: null,
        sort: StatsSort::LastViewedAsc,
    ));
    $descending = $service->blogViews(new StatsCriteria(
        range: StatsRange::Lifetime,
        limit: null,
        sort: StatsSort::LastViewedDesc,
    ));

    expect($ascending->pluck('blog_id')->all())->toBe([$blog1->id, $blog2->id])
        ->and($descending->pluck('blog_id')->all())->toBe([$blog2->id, $blog1->id]);
});

it('limits number of returned blogs to at least one when size is small positive', function () {
    Carbon::setTestNow('2025-01-15 12:00:00');

    [$owner1, $blog1] = createBlogWithOwner();
    [$owner2, $blog2] = createBlogWithOwner();

    $blogMorph = $blog1->getMorphClass();
    foreach (
        [
            ['viewable_id' => $blog1->id],
            ['viewable_id' => $blog2->id],
        ] as $data
    ) {
        createPageView($blogMorph, $data['viewable_id']);
    }

    $service = app(StatsService::class);
    $criteria = new StatsCriteria(range: StatsRange::Lifetime, limit: 1);

    $results = $service->blogViews($criteria);

    expect($results)->toHaveCount(1);
});

it('aggregates post views with blogger and blog filters using lifetime totals and sorting', function () {
    Carbon::setTestNow('2025-01-15 12:00:00');

    [$owner, $blog] = createBlogWithOwner();
    $otherBlog = Blog::factory()->for(User::factory(), 'user')->create();

    $post1 = Post::factory()->create(['blog_id' => $blog->id, 'title' => 'A Post']);
    $post2 = Post::factory()->create(['blog_id' => $blog->id, 'title' => 'B Post']);
    $otherPost = Post::factory()->create(['blog_id' => $otherBlog->id, 'title' => 'Other']);

    $postMorph = $post1->getMorphClass();

    foreach (
        [
            ['viewable_id' => $post1->id],
            ['viewable_id' => $post1->id],
            ['viewable_id' => $post2->id],
            // other blog post should be ignored when filtering by blogger and blog
            ['viewable_id' => $otherPost->id],
        ] as $data
    ) {
        createPageView($postMorph, $data['viewable_id']);
    }

    // one old view outside of Week range
    $oldView = createPageView($postMorph, $post1->id, ['session_id' => 'old']);
    $oldView->forceFill(['created_at' => now()->subMonths(2)])->save();

    $service = app(StatsService::class);
    $criteria = new StatsCriteria(
        range: StatsRange::Lifetime,
        bloggerId: $owner->id,
        blogId: $blog->id,
        limit: 10,
        sort: StatsSort::ViewsDesc,
    );

    $results = $service->postViews($criteria);

    // Only posts from the selected blogger's blog should be counted.
    expect($results)->toHaveCount(2);

    $first = $results[0];
    $second = $results[1];

    expect($first['post_id'])->toBe($post1->id)
        ->and($first['views'])->toBe(3)
        ->and($second['post_id'])->toBe($post2->id)
        ->and($second['views'])->toBe(1);
});

it('applies title sorting and respects post limit', function () {
    Carbon::setTestNow('2025-01-15 12:00:00');

    [, $blog] = createBlogWithOwner();

    $postA = Post::factory()->create(['blog_id' => $blog->id, 'title' => 'Alpha']);
    $postB = Post::factory()->create(['blog_id' => $blog->id, 'title' => 'Beta']);
    $postC = Post::factory()->create(['blog_id' => $blog->id, 'title' => 'Gamma']);

    $postMorph = $postA->getMorphClass();

    // One view for each post
    foreach ([$postA, $postB, $postC] as $post) {
        createPageView($postMorph, $post->id);
    }

    $service = app(StatsService::class);
    $criteria = new StatsCriteria(
        range: StatsRange::Lifetime,
        blogId: $blog->id,
        limit: 2,
        sort: StatsSort::TitleAsc,
    );

    $results = $service->postViews($criteria);

    // Limited to 2 posts sorted by title
    expect($results)->toHaveCount(2)
        ->and($results[0]['title'])->toBe('Alpha')
        ->and($results[1]['title'])->toBe('Beta');
});

it('sorts posts by their most recent view', function () {
    Carbon::setTestNow('2025-01-15 12:00:00');

    [, $blog] = createBlogWithOwner();
    $postA = Post::factory()->create(['blog_id' => $blog->id, 'title' => 'Older view']);
    $postB = Post::factory()->create(['blog_id' => $blog->id, 'title' => 'Newer view']);
    $postMorph = $postA->getMorphClass();

    createPageView($postMorph, $postA->id, ['created_at' => now()->subDay()]);
    createPageView($postMorph, $postB->id, ['created_at' => now()->subHour()]);

    $service = app(StatsService::class);
    $descending = $service->postViews(new StatsCriteria(
        range: StatsRange::Lifetime,
        blogId: $blog->id,
        sort: StatsSort::LastViewedDesc,
    ));
    $ascending = $service->postViews(new StatsCriteria(
        range: StatsRange::Lifetime,
        blogId: $blog->id,
        sort: StatsSort::LastViewedAsc,
    ));

    expect($descending[0]['title'])->toBe('Newer view')
        ->and($ascending[0]['title'])->toBe('Older view');
});

it('correctly counts post views when blog has multiple blog views', function () {
    Carbon::setTestNow('2025-01-15 12:00:00');

    [$owner, $blog] = createBlogWithOwner();

    // Create 2 posts with different view counts
    $post1 = Post::factory()->create(['blog_id' => $blog->id, 'title' => 'Post 1']);
    $post2 = Post::factory()->create(['blog_id' => $blog->id, 'title' => 'Post 2']);

    // Create 4 views for post1
    $postMorph = $post1->getMorphClass();
    for ($i = 0; $i < 4; $i++) {
        createPageView($postMorph, $post1->id);
    }

    // Create 2 views for post2
    for ($i = 0; $i < 2; $i++) {
        createPageView($postMorph, $post2->id);
    }

    // Create 3 direct blog views (this should not affect post_views count)
    $blogMorph = $blog->getMorphClass();
    for ($i = 0; $i < 3; $i++) {
        createPageView($blogMorph, $blog->id);
    }

    $service = app(StatsService::class);
    $criteria = new StatsCriteria(range: StatsRange::Lifetime);

    $results = $service->blogViews($criteria);

    expect($results)->toHaveCount(1);

    $blogStats = $results[0];
    expect($blogStats['blog_id'])->toBe($blog->id)
        ->and($blogStats['views'])->toBe(3) // 3 direct blog views
        ->and($blogStats['post_views'])->toBe(6); // 4 + 2 = 6 post views total
});

it('aggregates visitor views with blog filter and sorts by post views', function () {
    Carbon::setTestNow('2025-01-15 12:00:00');

    [$owner1, $blog1] = createBlogWithOwner(blogAttributes: ['name' => 'Alpha']);
    [, $blog2] = createBlogWithOwner(blogAttributes: ['name' => 'Beta']);

    $userAlice = User::factory()->create(['name' => 'Alice']);
    $userBob = User::factory()->create(['name' => 'Bob']);

    $postBlog1 = Post::factory()->create(['blog_id' => $blog1->id]);
    $postBlog2 = Post::factory()->create(['blog_id' => $blog2->id]);

    $blogMorph = $blog1->getMorphClass();
    $postMorph = $postBlog1->getMorphClass();

    // Visitor 1 (Alice):
    // - 2 blog views for blog1
    // - 3 post views for blog1's post
    $visitorIdAlice = 'alice_visitor';
    for ($i = 0; $i < 2; $i++) {
        createPageView($blogMorph, $blog1->id, ['user_id' => $userAlice->id, 'visitor_id' => $visitorIdAlice]);
    }

    for ($i = 0; $i < 3; $i++) {
        createPageView($postMorph, $postBlog1->id, ['user_id' => $userAlice->id, 'visitor_id' => $visitorIdAlice]);
    }

    // Visitor 2 (Bob): some views but mostly on blog2 so blog1 filter should exclude most
    $visitorIdBob = 'bob_visitor';
    createPageView($blogMorph, $blog2->id, ['user_id' => $userBob->id, 'visitor_id' => $visitorIdBob]);

    createPageView($postMorph, $postBlog2->id, ['user_id' => $userBob->id, 'visitor_id' => $visitorIdBob]);

    $service = app(StatsService::class);
    $criteria = new StatsCriteria(
        range: StatsRange::Week,
        blogId: $blog1->id,
        limit: 10,
        sort: StatsSort::ViewsDesc,
    );

    $results = $service->visitorViews($criteria);

    expect($results)->toHaveCount(1);

    $row = $results[0];
    expect($row['visitor_label'])->toBe('Alice')
        ->and($row['blog_views'])->toBe(1) // distinct blog pages visited within range
        ->and($row['post_views'])->toBe(1); // distinct posts visited within range
});

it('aggregates visitor views by fingerprint', function () {
    Carbon::setTestNow('2025-01-15 12:00:00');

    [, $blog] = createBlogWithOwner();
    $blogMorph = $blog->getMorphClass();

    // Two different visitor_ids but same fingerprint
    createPageView($blogMorph, $blog->id, ['visitor_id' => 'v1', 'fingerprint' => 'f1']);
    createPageView($blogMorph, $blog->id, ['visitor_id' => 'v2', 'fingerprint' => 'f1']);

    // Another fingerprint
    createPageView($blogMorph, $blog->id, ['visitor_id' => 'v3', 'fingerprint' => 'f2']);

    $service = app(StatsService::class);

    // Group by visitor_id (default)
    $criteria1 = new StatsCriteria(range: StatsRange::Week, visitorGroupBy: 'visitor_id');
    $results1 = $service->visitorViews($criteria1);
    expect($results1)->toHaveCount(3);

    // Group by fingerprint
    $criteria2 = new StatsCriteria(range: StatsRange::Week, visitorGroupBy: 'fingerprint');
    $results2 = $service->visitorViews($criteria2);
    expect($results2)->toHaveCount(2);

    $labels = $results2->pluck('visitor_label')->toArray();
    expect($labels)->toContain('f1')->toContain('f2');
});
