<?php

use App\Models\Blog;
use App\Models\Group;
use App\Models\Post;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it('renders the create editor with the authorized blog source context', function () {
    $user = User::factory()->create();
    $blog = Blog::factory()->create(['user_id' => $user->id]);

    actingAs($user)
        ->get(route('posts.create', ['source_type' => 'blog', 'source_id' => $blog->id]))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('app/blogger/PostEditor')
            ->where('post', null)
            ->where('isEdit', false)
            ->where('sourceContext.type', 'blog')
            ->where('sourceContext.id', $blog->id)
        );
});

it('allows a group contributor to open the create editor for that group', function () {
    $owner = User::factory()->create();
    $contributor = User::factory()->create();
    $group = Group::factory()->create(['user_id' => $owner->id]);
    $group->members()->attach($contributor->id, ['role' => 'contributor']);

    actingAs($contributor)
        ->get(route('posts.create', ['source_type' => 'group', 'source_id' => $group->id]))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('app/blogger/PostEditor')
            ->where('isEdit', false)
            ->where('sourceContext.type', 'group')
            ->where('sourceContext.id', $group->id)
        );
});

it('forbids opening the create editor for an inaccessible source', function () {
    $owner = User::factory()->create();
    $user = User::factory()->create();
    $group = Group::factory()->create(['user_id' => $owner->id]);

    actingAs($user)
        ->get(route('posts.create', ['source_type' => 'group', 'source_id' => $group->id]))
        ->assertForbidden();
});

it('requires a valid source context for the create editor', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->get(route('posts.create'))
        ->assertSessionHasErrors(['source_type', 'source_id']);
});

it('renders the edit editor with managed post data and a matching source context', function () {
    $user = User::factory()->create();
    $blog = Blog::factory()->create(['user_id' => $user->id]);
    $post = Post::factory()->create([
        'blog_id' => $blog->id,
        'title' => 'Editor post',
        'content' => 'Post content',
        'visibility' => Post::VIS_UNLISTED,
    ]);

    actingAs($user)
        ->get(route('posts.edit', [
            'post' => $post,
            'source_type' => 'blog',
            'source_id' => $blog->id,
        ]))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('app/blogger/PostEditor')
            ->where('isEdit', true)
            ->where('sourceContext.type', 'blog')
            ->where('sourceContext.id', $blog->id)
            ->has('post', fn(Assert $page) => $page
                ->where('id', $post->id)
                ->where('title', 'Editor post')
                ->where('content', 'Post content')
                ->where('visibility', Post::VIS_UNLISTED)
                ->missing('user_id')
                ->etc()
            )
        );
});

it('forbids users without post access from opening the edit editor', function () {
    $owner = User::factory()->create();
    $user = User::factory()->create();
    $blog = Blog::factory()->create(['user_id' => $owner->id]);
    $post = Post::factory()->create(['blog_id' => $blog->id]);

    actingAs($user)
        ->get(route('posts.edit', [
            'post' => $post,
            'source_type' => 'blog',
            'source_id' => $blog->id,
        ]))
        ->assertForbidden();
});

it('forbids editing a post through an unrelated source context', function () {
    $user = User::factory()->create();
    $blog = Blog::factory()->create(['user_id' => $user->id]);
    $otherBlog = Blog::factory()->create(['user_id' => $user->id]);
    $post = Post::factory()->create(['blog_id' => $blog->id]);

    actingAs($user)
        ->get(route('posts.edit', [
            'post' => $post,
            'source_type' => 'blog',
            'source_id' => $otherBlog->id,
        ]))
        ->assertForbidden();
});

it('redirects guests to login when opening the edit editor', function () {
    $owner = User::factory()->create();
    $blog = Blog::factory()->create(['user_id' => $owner->id]);
    $post = Post::factory()->create(['blog_id' => $blog->id]);

    $this->get(route('posts.edit', [
        'post' => $post,
        'source_type' => 'blog',
        'source_id' => $blog->id,
    ]))
        ->assertRedirect('/login');
});

it('redirects guests to login when opening the create editor', function () {
    $owner = User::factory()->create();
    $blog = Blog::factory()->create(['user_id' => $owner->id]);

    $this->get(route('posts.create', ['source_type' => 'blog', 'source_id' => $blog->id]))
        ->assertRedirect('/login');
});
