<?php

use App\Models\Blog;
use App\Models\Category;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it('renders the blog creation editor with its categories', function () {
    $user = User::factory()->create([
        'role' => 'blogger',
        'blog_quota' => 1,
    ]);
    Category::factory()->create();

    actingAs($user)
        ->get(route('blogs.create'))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->component('app/blogger/BlogEditor')
            ->where('isEdit', false)
            ->where('blog', null)
            ->has('categories', 1),
        );
});

it('renders the blog editor with the blog categories and landing content', function () {
    $owner = User::factory()->create(['role' => 'blogger']);
    $blog = Blog::factory()->create([
        'user_id' => $owner->id,
        'name' => 'Editor Blog',
    ]);
    $category = Category::factory()->create();
    $blog->categories()->attach($category);
    $blog->landingPage()->create(['content' => 'Landing page markdown']);

    actingAs($owner)
        ->get(route('blogs.edit', $blog))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->component('app/blogger/BlogEditor')
            ->where('isEdit', true)
            ->where('blog.id', $blog->id)
            ->where('blog.name', 'Editor Blog')
            ->where('blog.categories.0.id', $category->id)
            ->where('blog.landing_page.content', 'Landing page markdown')
            ->has('categories', 1),
        );
});

it('redirects guests to login from the blog editor routes', function () {
    $owner = User::factory()->create(['role' => 'blogger']);
    $blog = Blog::factory()->create(['user_id' => $owner->id]);

    $this->get(route('blogs.create'))->assertRedirect(route('login'));
    $this->get(route('blogs.edit', $blog))->assertRedirect(route('login'));
});

it('prevents a non-owner from viewing a blog editor', function () {
    $owner = User::factory()->create(['role' => 'blogger']);
    $otherUser = User::factory()->create(['role' => 'blogger']);
    $blog = Blog::factory()->create(['user_id' => $owner->id]);

    actingAs($otherUser)
        ->get(route('blogs.edit', $blog))
        ->assertForbidden();
});

it('updates blog theme colors', function () {
    $user = User::factory()->create();
    $blog = Blog::factory()->create(['user_id' => $user->id]);

    $themeData = [
        'light' => [
            '--background' => '#ffffff',
            '--foreground' => '#000000',
        ],
        'dark' => [
            '--background' => '#111111',
            '--foreground' => '#eeeeee',
        ],
    ];

    actingAs($user)
        ->patch(route('blogs.update', $blog), [
            'name' => 'Updated Name',
            'seo_title' => 'Updated SEO Title',
            'theme' => $themeData,
        ])
        ->assertRedirect()
        ->assertInertiaFlash('success', __('blogs.messages.blog_updated'));

    $blog->refresh();
    expect($blog->name)
        ->toBe('Updated Name')
        ->and($blog->seo_title)->toBe('Updated SEO Title')
        ->and($blog->theme)->toBe($themeData);
});

it('allows bloggers to enable multiple tag filtering', function () {
    $user = User::factory()->create();
    $blog = Blog::factory()->create(['user_id' => $user->id]);

    expect($blog->allow_multiple_tag_filtering)->toBeFalse();

    actingAs($user)
        ->patch(route('blogs.update', $blog), [
            'allow_multiple_tag_filtering' => true,
        ])
        ->assertRedirect();

    expect($blog->refresh()->allow_multiple_tag_filtering)->toBeTrue();
});

it('rejects invalid values for multiple tag filtering', function () {
    $user = User::factory()->create();
    $blog = Blog::factory()->create(['user_id' => $user->id]);

    actingAs($user)
        ->patch(route('blogs.update', $blog), [
            'allow_multiple_tag_filtering' => 'enabled',
        ])
        ->assertSessionHasErrors('allow_multiple_tag_filtering');

    expect($blog->refresh()->allow_multiple_tag_filtering)->toBeFalse();
});

it('can set theme to null or empty', function () {
    $user = User::factory()->create();
    $blog = Blog::factory()->create([
        'user_id' => $user->id,
        'theme' => ['light' => ['--background' => '#ff0000']],
    ]);

    actingAs($user)
        ->patch(route('blogs.update', $blog), [
            'name' => 'Updated Name',
            'theme' => null,
        ])
        ->assertRedirect();

    $blog->refresh();
    expect($blog->theme)->toBeNull();
});
