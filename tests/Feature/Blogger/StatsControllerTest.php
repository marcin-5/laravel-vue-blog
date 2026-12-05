<?php

namespace Tests\Feature\Blogger;

use App\Enums\UserRole;
use App\Models\RecentReferrer;
use App\Models\User;
use App\Queries\Stats\BlogViewsQuery;
use App\Queries\Stats\PostViewsQuery;
use App\Queries\Stats\VisitorViewsQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
