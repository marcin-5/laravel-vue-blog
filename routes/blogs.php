<?php

use App\Http\Controllers\Blogger\BlogsController;
use App\Http\Controllers\Blogger\GroupMembersController;
use App\Http\Controllers\Blogger\GroupsController;
use App\Http\Controllers\Blogger\PostsController;
use App\Http\Controllers\Blogger\PostExtensionsController;
use App\Http\Controllers\Blogger\TagsController;
use App\Http\Controllers\Blogger\PublicDataController;
use App\Http\Controllers\Blogger\RecommendedLinkCategoriesController;
use App\Http\Controllers\Blogger\RecommendedLinksController;
use App\Http\Controllers\Blogger\StatsController as BloggerStatsController;
use App\Http\Controllers\PrivateConversationController;
use App\Http\Controllers\MarkdownController;
use Illuminate\Support\Facades\Route;

// Blogger routes for managing own blogs
Route::middleware(['auth', 'verified', 'noindex'])->group(function () {
    Route::get('blogs/theme', [BlogsController::class, 'theme'])->name('blogger.blogs.theme.index');
    Route::resource('blogs', BlogsController::class)
        ->only(['index', 'create', 'store', 'edit', 'update']);

    Route::prefix('blogs/{blog}/recommended-links')->name('blogger.recommended-links.')->scopeBindings()->group(function () {
        Route::get('/', [RecommendedLinksController::class, 'index'])->name('index');
        Route::post('/', [RecommendedLinksController::class, 'store'])->name('store');
        Route::put('/reorder', [RecommendedLinksController::class, 'reorder'])->name('reorder');
        Route::patch('/{recommendedLink}', [RecommendedLinksController::class, 'update'])->name('update');
        Route::delete('/{recommendedLink}', [RecommendedLinksController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('blogs/{blog}/recommended-link-categories')->name('blogger.recommended-link-categories.')->scopeBindings()->group(function () {
        Route::get('/', [RecommendedLinkCategoriesController::class, 'index'])->name('index');
        Route::post('/', [RecommendedLinkCategoriesController::class, 'store'])->name('store');
        Route::put('/reorder', [RecommendedLinkCategoriesController::class, 'reorder'])->name('reorder');
        Route::patch('/{recommendedLinkCategory}', [RecommendedLinkCategoriesController::class, 'update'])->name('update');
        Route::delete('/{recommendedLinkCategory}', [RecommendedLinkCategoriesController::class, 'destroy'])->name('destroy');
    });

    // Groups - content management
    Route::get('groups/content/theme', [GroupsController::class, 'theme'])->name('blogger.groups.theme.index');
    Route::get('groups/content/create', [GroupsController::class, 'create'])
        ->name('blogger.groups.content.create');
    Route::get('groups/content/{group}/edit', [GroupsController::class, 'edit'])
        ->name('blogger.groups.content.edit');
    Route::resource('groups/content', GroupsController::class)
        ->only(['index', 'store', 'update'])
        ->names([
            'index' => 'blogger.groups.content.index',
            'store' => 'blogger.groups.content.store',
            'update' => 'blogger.groups.content.update',
        ])
        ->parameters([
            'content' => 'group',
        ]);

    // Groups - membership management
    Route::get('groups/members', [GroupMembersController::class, 'index'])
        ->name('blogger.groups.members.index');
    Route::post('groups/members/{group}', [GroupMembersController::class, 'store'])
        ->name('blogger.groups.members.store');
    Route::patch(
        'groups/members/{group}/{user}',
        [GroupMembersController::class, 'update'],
    )
        ->name('blogger.groups.members.update');
    Route::delete(
        'groups/members/{group}/{user}',
        [GroupMembersController::class, 'destroy'],
    )
        ->name('blogger.groups.members.destroy');

    // Blogger stats
    Route::get('blogs/stats', [BloggerStatsController::class, 'index'])->name('blogger.stats.index');

    // Posts routes
    Route::get('posts/create', [PostsController::class, 'create'])->name('posts.create');
    Route::get('posts/{post}/edit', [PostsController::class, 'edit'])->name('posts.edit');
    Route::post('posts', [PostsController::class, 'store'])->name('posts.store');
    Route::patch('posts/{post}', [PostsController::class, 'update'])->name('posts.update');

    // Blog Tags management
    Route::prefix('blogs/{blog}')->scopeBindings()->group(function () {
        Route::get('tags/options', [TagsController::class, 'options'])->name('blogger.tags.options');
        Route::get('tags', [TagsController::class, 'index'])->name('blogger.tags.index');
        Route::post('tags', [TagsController::class, 'store'])->name('blogger.tags.store');
        Route::put('tags/{tag}/landing-page', [TagsController::class, 'updateLandingPage'])->name('blogger.tags.landing-page.update');
        Route::patch('tags/{tag}', [TagsController::class, 'update'])->name('blogger.tags.update');
        Route::delete('tags/{tag}', [TagsController::class, 'destroy'])->name('blogger.tags.destroy');
    });

    Route::prefix('blogger/posts/{post}/extensions')->name('blogger.posts.extensions.')->group(function () {
        Route::get('/', [PostExtensionsController::class, 'index'])->name('index');
        Route::post('/', [PostExtensionsController::class, 'store'])->name('attach');
        Route::delete('/{extensionPostId}', [PostExtensionsController::class, 'destroy'])
            ->whereNumber('extensionPostId')
            ->name('detach');
        Route::put('/reorder', [PostExtensionsController::class, 'reorder'])->name('reorder');
    });

    // Markdown preview route
    Route::post('markdown/preview', [MarkdownController::class, 'preview'])->name('markdown.preview');

    // Public data routes for related posts selection
    Route::get('data/blogs', [PublicDataController::class, 'blogs'])->name('blogger.data.blogs');
    Route::get('data/blogs/{blog}/posts', [PublicDataController::class, 'posts'])->name('blogger.data.posts');

    Route::get('blog-private-conversations', [PrivateConversationController::class, 'blogIndex'])
        ->defaults('context', 'blog')
        ->name('blog-private-conversations.index');
    Route::get('blog-private-conversations/{privateConversation}', [PrivateConversationController::class, 'blogShow'])
        ->defaults('context', 'blog')
        ->name('blog-private-conversations.show');
    Route::get('group-private-conversations', [PrivateConversationController::class, 'groupIndex'])
        ->defaults('context', 'group')
        ->name('group-private-conversations.index');
    Route::get('group-private-conversations/{privateConversation}', [PrivateConversationController::class, 'groupShow'])
        ->defaults('context', 'group')
        ->name('group-private-conversations.show');
    Route::post('private-conversations/{privateConversation}/messages', [PrivateConversationController::class, 'reply'])
        ->name('private-conversations.messages.store');
    Route::patch('private-messages/{privateMessage}', [PrivateConversationController::class, 'update'])
        ->name('private-messages.update');
    Route::delete('private-messages/{privateMessage}', [PrivateConversationController::class, 'destroy'])
        ->name('private-messages.destroy');
    Route::delete('private-conversations/{privateConversation}', [PrivateConversationController::class, 'destroyConversation'])
        ->name('private-conversations.destroy');
    Route::patch('private-conversations/{privateConversation}/notifications', [PrivateConversationController::class, 'updateNotifications'])
        ->name('private-conversations.notifications.update');
});
