<?php

namespace Tests\Feature\Blogger;

use App\Enums\UserRole;
use App\Models\Blog;
use App\Models\RecentReferrer;
use App\Models\User;
use App\Queries\Stats\BlogViewsQuery;
use App\Queries\Stats\PostViewsQuery;
use App\Queries\Stats\VisitorViewsQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StatsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_blogger_full_request_returns_only_blog_and_post_stats(): void
    {
        $blogger = User::factory()->create(['role' => UserRole::Blogger->value]);
        $blogViewsQuery = \Mockery::mock(BlogViewsQuery::class);
        $blogViewsQuery->shouldReceive('handle')->once()->andReturn(collect());
        $postViewsQuery = \Mockery::mock(PostViewsQuery::class);
        $postViewsQuery->shouldReceive('handle')->once()->andReturn(collect());
        $visitorViewsQuery = \Mockery::mock(VisitorViewsQuery::class);
        $visitorViewsQuery->shouldNotReceive('handle');
        $this->app->instance(BlogViewsQuery::class, $blogViewsQuery);
        $this->app->instance(PostViewsQuery::class, $postViewsQuery);
        $this->app->instance(VisitorViewsQuery::class, $visitorViewsQuery);

        $this->actingAs($blogger)
            ->get(route('blogger.stats.index'))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/blogger/Stats')
                ->has('blogPostStats.blogs')
                ->has('blogPostStats.posts')
                ->where('blogPostStats.blogOptions', [])
                ->missing('audienceStats'),
            );
    }

    public function test_blogger_partial_audience_reload_does_not_calculate_blog_or_post_stats(): void
    {
        $blogger = User::factory()->create(['role' => UserRole::Blogger->value]);
        RecentReferrer::factory()->create([
            'origin' => 'https://private.example',
            'visited_at' => '2025-01-02 03:04:05',
        ]);
        $blogViewsQuery = \Mockery::mock(BlogViewsQuery::class);
        $blogViewsQuery->shouldNotReceive('handle');
        $postViewsQuery = \Mockery::mock(PostViewsQuery::class);
        $postViewsQuery->shouldNotReceive('handle');
        $visitorViewsQuery = \Mockery::mock(VisitorViewsQuery::class);
        $visitorViewsQuery->shouldReceive('handle')->twice()->andReturn(collect());
        $this->app->instance(BlogViewsQuery::class, $blogViewsQuery);
        $this->app->instance(PostViewsQuery::class, $postViewsQuery);
        $this->app->instance(VisitorViewsQuery::class, $visitorViewsQuery);
        config(['app.asset_url' => 'https://assets.test']);

        $this->actingAs($blogger)
            ->withHeaders([
                'X-Inertia' => 'true',
                'X-Inertia-Partial-Component' => 'app/blogger/Stats',
                'X-Inertia-Partial-Data' => 'audienceStats',
                'X-Inertia-Version' => hash('xxh128', config('app.asset_url')),
            ])
            ->get(route('blogger.stats.index'))
            ->assertOk()
            ->assertJsonPath('props.audienceStats.visitorFilters.range', 'week')
            ->assertJsonMissingPath('props.audienceStats.recentReferrers')
            ->assertJsonMissingPath('props.blogPostStats');
    }

    public function test_admin_on_blogger_stats_route_is_limited_to_the_signed_in_users_blogs(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $otherBlogger = User::factory()->create(['role' => UserRole::Blogger->value]);
        $ownedBlog = Blog::factory()->create(['user_id' => $admin->id, 'name' => 'Owned blog']);
        Blog::factory()->create(['user_id' => $otherBlogger->id, 'name' => 'Other blog']);

        $blogViewsQuery = \Mockery::mock(BlogViewsQuery::class);
        $blogViewsQuery->shouldReceive('handle')->once()->with(\Mockery::on(
            fn($criteria) => $criteria->bloggerId === $admin->id,
        ))->andReturn(collect());
        $postViewsQuery = \Mockery::mock(PostViewsQuery::class);
        $postViewsQuery->shouldReceive('handle')->once()->with(\Mockery::on(
            fn($criteria) => $criteria->bloggerId === $admin->id,
        ))->andReturn(collect());
        $this->app->instance(BlogViewsQuery::class, $blogViewsQuery);
        $this->app->instance(PostViewsQuery::class, $postViewsQuery);

        $this->actingAs($admin)
            ->get(route('blogger.stats.index', ['blogger_id' => $otherBlogger->id, 'posts_blogger_id' => $otherBlogger->id]))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->where('blogPostStats.blogOptions', fn(Collection $options) => $options->count() === 1
                    && $options->first()['id'] === $ownedBlog->id
                    && $options->first()['name'] === 'Owned blog')
                ->where('blogPostStats.postBlogOptions', fn(Collection $options) => $options->count() === 1
                    && $options->first()['id'] === $ownedBlog->id
                    && $options->first()['name'] === 'Owned blog')
                ->missing('blogPostStats.bloggers'),
            );
    }

    public function test_admin_on_blogger_audience_stats_can_only_select_their_own_blogs(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $otherBlogger = User::factory()->create(['role' => UserRole::Blogger->value]);
        $ownedBlog = Blog::factory()->create(['user_id' => $admin->id, 'name' => 'Owned blog']);
        Blog::factory()->create(['user_id' => $otherBlogger->id, 'name' => 'Other blog']);

        $visitorViewsQuery = \Mockery::mock(VisitorViewsQuery::class);
        $visitorViewsQuery->shouldReceive('handle')->twice()->with(\Mockery::on(
            fn($criteria) => $criteria->bloggerId === $admin->id,
        ))->andReturn(collect());
        $this->app->instance(VisitorViewsQuery::class, $visitorViewsQuery);

        $this->actingAs($admin)
            ->get(route('blogger.stats.index', [
                'screen' => 'audience',
                'visitors_blogger_id' => $otherBlogger->id,
                'special_visitors_blogger_id' => $otherBlogger->id,
            ]))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->where('audienceStats.visitorBlogOptions', fn(Collection $options) => $options->count() === 1
                    && $options->first()['id'] === $ownedBlog->id
                    && $options->first()['name'] === 'Owned blog')
                ->missing('audienceStats.bloggers'),
            );
    }
}
