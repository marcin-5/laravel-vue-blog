<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Blog;
use App\Models\PageView;
use App\Models\Post;
use App\Models\User;
use App\Models\UserAgent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminStatsVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_does_not_see_other_bloggers_stats_without_own_blogs(): void
    {
        // 1. Create an admin who has NO blogs
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        // 2. Create another blogger who HAS a blog and a post with views
        $blogger = User::factory()->create(['role' => UserRole::Blogger->value]);
        $blog = Blog::factory()->create(['user_id' => $blogger->id, 'name' => 'Other Blogger Blog']);
        $post = Post::factory()->create(['blog_id' => $blog->id, 'title' => 'Other Blogger Post']);

        $ua = UserAgent::factory()->create(['name' => 'Mozilla/5.0']);

        // Add a view to the blog
        PageView::factory()->create([
            'viewable_type' => $blog->getMorphClass(),
            'viewable_id' => $blog->id,
            'created_at' => now(),
            'user_agent' => 'Mozilla/5.0',
            'user_agent_id' => $ua->id,
            'ip_address' => '127.0.0.1',
            'session_id' => 'sess1',
            'visitor_id' => 'v1',
        ]);

        // Add a view to the post
        PageView::factory()->create([
            'viewable_type' => $post->getMorphClass(),
            'viewable_id' => $post->id,
            'created_at' => now(),
            'user_agent' => 'Mozilla/5.0',
            'user_agent_id' => $ua->id,
            'ip_address' => '127.0.0.1',
            'session_id' => 'sess1',
            'visitor_id' => 'v1',
        ]);

        // 3. Act as admin and visit blogger stats page with user's parameters
        $url = route('blogger.stats.index', [
            'posts_range' => 'lifetime',
            'posts_size' => 5,
            'posts_sort' => 'views_desc',
            'range' => 'lifetime',
            'size' => 5,
            'sort' => 'views_desc',
            'special_visitors_group_by' => 'visitor_id',
            'special_visitors_range' => 'lifetime',
            'special_visitors_size' => 5,
            'special_visitors_sort' => 'views_desc',
            'special_visitors_type' => 'all',
            'visitors_group_by' => 'visitor_id',
            'visitors_range' => 'lifetime',
            'visitors_size' => 5,
            'visitors_sort' => 'views_desc',
            'visitors_type' => 'all',
        ]);
        $response = $this->actingAs($admin)->get($url);

        // 4. Assert that admin cannot see another blogger's stats on the blogger page
        $response->assertOk();
        $response->assertInertia(fn(Assert $page) => $page
            ->component('app/blogger/Stats')
            ->has('blogPostStats.blogs', 0)
            ->has('blogPostStats.posts', 0)
            ->missing('audienceStats'),
        );
    }

    public function test_admin_sees_own_stats_but_not_other_bloggers_stats(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $otherBlogger = User::factory()->create(['role' => UserRole::Blogger->value]);
        $ownedBlog = Blog::factory()->create(['user_id' => $admin->id, 'name' => 'Admin Blog']);
        $otherBlog = Blog::factory()->create(['user_id' => $otherBlogger->id, 'name' => 'Other Blogger Blog']);
        $ownedPost = Post::factory()->create(['blog_id' => $ownedBlog->id, 'title' => 'Admin Post']);
        $otherPost = Post::factory()->create(['blog_id' => $otherBlog->id, 'title' => 'Other Blogger Post']);
        $userAgent = UserAgent::factory()->create(['name' => 'Mozilla/5.0']);

        foreach ([
            [$ownedBlog, 'admin-blog-visitor'],
            [$otherBlog, 'other-blog-visitor'],
            [$ownedPost, 'admin-post-visitor'],
            [$otherPost, 'other-post-visitor'],
        ] as [$viewable, $visitorId]) {
            PageView::factory()->create([
                'viewable_type' => $viewable->getMorphClass(),
                'viewable_id' => $viewable->id,
                'created_at' => now(),
                'user_agent' => 'Mozilla/5.0',
                'user_agent_id' => $userAgent->id,
                'ip_address' => '127.0.0.1',
                'session_id' => $visitorId,
                'visitor_id' => $visitorId,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('blogger.stats.index'))
            ->assertOk()
            ->assertInertia(fn(Assert $page) => $page
                ->component('app/blogger/Stats')
                ->has('blogPostStats.blogs', 1)
                ->where('blogPostStats.blogs.0.name', 'Admin Blog')
                ->where('blogPostStats.blogs.0.views', null)
                ->where('blogPostStats.blogs.0.total_views', 1)
                ->has('blogPostStats.posts', 1)
                ->where('blogPostStats.posts.0.title', 'Admin Post')
                ->where('blogPostStats.posts.0.views', null)
                ->where('blogPostStats.posts.0.total_views', 1)
                ->missing('audienceStats'),
            );
    }
}
