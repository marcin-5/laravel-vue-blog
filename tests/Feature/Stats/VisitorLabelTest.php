<?php

use App\Models\Blog;
use App\Enums\UserRole;
use App\Models\NewsletterSubscription;
use App\Models\PageView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('visitor stats displays user name if available, newsletter email otherwise, or visitor_id fallback', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $this->actingAs($admin);

    $blogger = User::factory()->create(['role' => UserRole::Blogger->value]);
    $blog = Blog::factory()->create(['user_id' => $blogger->id]);

    $now = now();

    // Case 1: Logged user - shows name
    $loggedUser = User::factory()->create(['name' => 'Logged User']);
    PageView::factory()->create([
        'user_id' => $loggedUser->id,
        'visitor_id' => Str::uuid(),
        'viewable_type' => Blog::class,
        'viewable_id' => $blog->id,
        'created_at' => $now->copy()->subDays(3),
    ]);

    // Case 2: Newsletter subscriber - shows email
    $visitorIdNews = Str::uuid();
    NewsletterSubscription::factory()->create([
        'visitor_id' => $visitorIdNews,
        'email' => 'sub@example.com',
        'blog_id' => $blog->id,
        'frequency' => 'weekly',
    ]);
    PageView::factory()->create([
        'visitor_id' => $visitorIdNews,
        'user_id' => null,
        'viewable_type' => Blog::class,
        'viewable_id' => $blog->id,
        'created_at' => $now->copy()->subDays(3),
    ]);

    // Case 3: Anonymous no sub - shows visitor_id
    $visitorIdAnon = Str::uuid();
    PageView::factory()->create([
        'visitor_id' => $visitorIdAnon,
        'user_id' => null,
        'viewable_type' => Blog::class,
        'viewable_id' => $blog->id,
        'created_at' => $now->copy()->subDays(3),
    ]);

    $response = $this->get(route('admin.stats.index') . '?screen=audience&visitors_size=100&visitors_group_by=visitor_id');

    $response->assertInertia(
        fn($page) => $page
            ->component('app/admin/Stats')
            ->where(
                'audienceStats.visitorsFromPage',
                fn($visitors) => collect($visitors)->count() === 3 && collect($visitors)->pluck(
                    'visitor_label',
                )->contains('Logged User') && collect($visitors)->pluck('visitor_label')->contains(
                    'sub@example.com',
                ) && collect($visitors)->pluck('visitor_label')->contains($visitorIdAnon),
            ),
    );
});

it('sorts page visitor statistics by the most recent visit', function (string $sort, array $expectedLabels) {
    $admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $blogger = User::factory()->create(['role' => UserRole::Blogger->value]);
    $blog = Blog::factory()->create(['user_id' => $blogger->id]);

    PageView::factory()->create([
        'visitor_id' => 'recent-visitor',
        'viewable_type' => $blog->getMorphClass(),
        'viewable_id' => $blog->id,
        'created_at' => now()->subDays(30),
    ]);
    PageView::factory()->create([
        'visitor_id' => 'recent-visitor',
        'viewable_type' => $blog->getMorphClass(),
        'viewable_id' => $blog->id,
        'created_at' => now()->subDay(),
    ]);
    PageView::factory()->create([
        'visitor_id' => 'older-visitor',
        'viewable_type' => $blog->getMorphClass(),
        'viewable_id' => $blog->id,
        'created_at' => now()->subDays(8),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.stats.index', [
        'screen' => 'audience',
        'visitors_range' => 'lifetime',
        'visitors_sort' => $sort,
        'visitors_size' => 0,
    ]));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->where('audienceStats.visitorsFromPage.0.visitor_label', $expectedLabels[0])
        ->where('audienceStats.visitorsFromPage.1.visitor_label', $expectedLabels[1])
        ->where('audienceStats.visitorsFromPage.0.last_seen_at', fn($lastSeenAt) => is_string($lastSeenAt)),
    );
})->with([
    'newest visits first' => ['last_seen_desc', ['recent-visitor', 'older-visitor']],
    'oldest visits first' => ['last_seen_asc', ['older-visitor', 'recent-visitor']],
]);
