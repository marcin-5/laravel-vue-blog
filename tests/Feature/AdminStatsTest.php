<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Blog;
use App\Models\MarkdownView;
use App\Models\PageView;
use App\Models\Post;
use App\Models\RecentReferrer;
use App\Models\User;
use App\Queries\Stats\BlogViewsQuery;
use App\Queries\Stats\PostViewsQuery;
use App\Queries\Stats\VisitorViewsQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;
use Throwable;

class AdminStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_post_stats_without_selecting_blog(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $blogger = User::factory()->create(['role' => UserRole::Blogger->value]);
        $blog = Blog::factory()->create(['user_id' => $blogger->id]);
        $post = Post::factory()->create(['blog_id' => $blog->id, 'title' => 'Top Post']);

        // Create view
        PageView::factory()->create([
            'viewable_type' => $post->getMorphClass(),
            'viewable_id' => $post->id,
            'ip_address' => '127.0.0.1',
            'session_id' => 'sess1',
            'user_agent' => 'test',
        ]);

        // Create markdown view
        MarkdownView::query()->create([
            'viewable_type' => $post->getMorphClass(),
            'viewable_id' => $post->id,
            'user_agent' => 'Markdown-Parser/1.0',
            'last_seen_at' => now(),
            'hits' => 5,
        ]);

        $this
            ->actingAs($admin)
            ->get(route('admin.stats.index'))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/admin/Stats')
                ->has('blogPostStats.posts', 1)
                ->where('blogPostStats.posts.0.title', 'Top Post')
                ->where('blogPostStats.posts.0.views', null)
                ->where('blogPostStats.posts.0.total_views', 1)
                ->where('blogPostStats.posts.0.markdown_views', null)
                ->where('blogPostStats.posts.0.total_markdown_views', 5)
                ->missing('audienceStats')
                ->has('translations')
                ->where('translations.messages.blogger.stats.timeline_title', 'Posts Timeline'),
            );
    }

    public function test_admin_can_filter_posts_independently(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $blogger = User::factory()->create(['role' => UserRole::Blogger->value]);
        $blog = Blog::factory()->create(['user_id' => $blogger->id]);
        $post = Post::factory()->create(['blog_id' => $blog->id, 'title' => 'Filtered Post']);

        // Create a view from 2 weeks ago
        PageView::factory()->create([
            'viewable_type' => $post->getMorphClass(),
            'viewable_id' => $post->id,
            'ip_address' => '127.0.0.1',
            'session_id' => 'sess_old',
            'user_agent' => 'test',
            'created_at' => now()->subDays(10),
        ]);

        $completeFrom = now()->subMonth();
        $occurredAt = now()->subDays(10);
        DB::table('statistics_metadata')->insert([
            'id' => 1,
            'complete_from' => $completeFrom,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('page_view_events')->insert([
            'viewable_type' => $post->getMorphClass(),
            'viewable_id' => $post->id,
            'viewer_key_hash' => hash('sha256', 'V:old-period-visitor'),
            'idempotency_key' => (string) Str::uuid(),
            'created_at' => $occurredAt,
            'updated_at' => $occurredAt,
        ]);

        // Default request (range=week) -> should see 0 posts
        $this
            ->actingAs($admin)
            ->get(route('admin.stats.index'))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/admin/Stats')
                ->has('blogPostStats.posts', 0),
            );

        // Request with posts_range=month -> should see the post
        $this
            ->actingAs($admin)
            ->get(route('admin.stats.index', ['posts_range' => 'month']))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/admin/Stats')
                ->has('blogPostStats.posts', 1)
                ->where('blogPostStats.posts.0.title', 'Filtered Post')
                ->where('blogPostStats.blogFilters.range', 'week')
                ->where('blogPostStats.postFilters.range', 'month'),
            );
    }

    public function test_default_items_size_is_five_for_both_sections(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        $this
            ->actingAs($admin)
            ->get(route('admin.stats.index'))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/admin/Stats')
                ->where('blogPostStats.blogFilters.size', 5)
                ->where('blogPostStats.postFilters.size', 5),
            );
    }

    public function test_invalid_items_size_defaults_to_five_for_both_sections(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        $this
            ->actingAs($admin)
            ->get(route('admin.stats.index', ['size' => 'abc', 'posts_size' => 'abc']))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->where('blogPostStats.blogFilters.size', 5)
                ->where('blogPostStats.postFilters.size', 5),
            );
    }

    public function test_array_sort_defaults_to_views_desc_for_both_sections(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        $this
            ->actingAs($admin)
            ->get(route('admin.stats.index', ['sort' => ['x'], 'posts_sort' => ['x']]))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->where('blogPostStats.blogFilters.sort', 'views_desc')
                ->where('blogPostStats.postFilters.sort', 'views_desc'),
            );
    }

    public function test_explicit_all_items_size_zero_is_preserved(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        $this
            ->actingAs($admin)
            ->get(
                route('admin.stats.index', [
                    'size' => 0,
                    'posts_size' => 0,
                ]),
            )
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/admin/Stats')
                ->where('blogPostStats.blogFilters.size', 0)
                ->where('blogPostStats.postFilters.size', 0),
            );
    }

    /**
     * @throws Throwable
     */
    public function test_admin_full_request_with_audience_screen_returns_only_audience_stats(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        RecentReferrer::factory()->create([
            'origin' => 'https://search.example',
            'visited_at' => '2025-01-02 03:04:05',
        ]);
        $blogViewsQuery = Mockery::mock(BlogViewsQuery::class);
        $blogViewsQuery->shouldNotReceive('handle');
        $postViewsQuery = Mockery::mock(PostViewsQuery::class);
        $postViewsQuery->shouldNotReceive('handle');
        $visitorViewsQuery = Mockery::mock(VisitorViewsQuery::class);
        $visitorViewsQuery->shouldReceive('handle')->twice()->andReturn(collect());
        $this->app->instance(BlogViewsQuery::class, $blogViewsQuery);
        $this->app->instance(PostViewsQuery::class, $postViewsQuery);
        $this->app->instance(VisitorViewsQuery::class, $visitorViewsQuery);

        $this
            ->actingAs($admin)
            ->get(route('admin.stats.index', ['screen' => 'audience']))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/admin/Stats')
                ->has('audienceStats.visitorsFromPage')
                ->has('audienceStats.visitorsFromSpecial')
                ->where('audienceStats.recentReferrers.0.origin', 'https://search.example')
                ->where('audienceStats.recentReferrers.0.visited_at', '2025-01-02T02:04:05.000000Z')
                ->missing('blogPostStats'),
            );
    }

    /**
     * @throws Throwable
     */
    public function test_admin_partial_audience_reload_does_not_calculate_blog_or_post_stats(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        RecentReferrer::factory()->create([
            'origin' => null,
            'visited_at' => '2025-01-02 03:04:05',
        ]);
        $blogViewsQuery = Mockery::mock(BlogViewsQuery::class);
        $blogViewsQuery->shouldNotReceive('handle');
        $postViewsQuery = Mockery::mock(PostViewsQuery::class);
        $postViewsQuery->shouldNotReceive('handle');
        $visitorViewsQuery = Mockery::mock(VisitorViewsQuery::class);
        $visitorViewsQuery->shouldReceive('handle')->twice()->andReturn(collect());
        $this->app->instance(BlogViewsQuery::class, $blogViewsQuery);
        $this->app->instance(PostViewsQuery::class, $postViewsQuery);
        $this->app->instance(VisitorViewsQuery::class, $visitorViewsQuery);
        config(['app.asset_url' => 'https://assets.test']);

        $this
            ->actingAs($admin)
            ->withHeaders([
                'X-Inertia' => 'true',
                'X-Inertia-Partial-Component' => 'app/admin/Stats',
                'X-Inertia-Partial-Data' => 'audienceStats',
                'X-Inertia-Version' => hash('xxh128', config('app.asset_url')),
            ])
            ->get(route('admin.stats.index'))
            ->assertOk()
            ->assertJsonStructure([
                'props' => [
                    'audienceStats' => [
                        'recentReferrers' => ['*' => ['origin', 'visited_at']],
                    ],
                ],
            ])
            ->assertJsonPath('props.audienceStats.visitorFilters.range', 'week')
            ->assertJsonPath('props.audienceStats.recentReferrers.0.origin', null)
            ->assertJsonMissingPath('props.blogPostStats');
    }
}
