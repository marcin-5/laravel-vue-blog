<?php

use App\Models\Blog;
use App\Models\Post;
use App\Models\Tag;
use App\Models\Thread;
use App\Models\User;
use App\Http\Controllers\BasePublicController;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;

function createPublicBlogWithPosts(array $attributes = []): Blog
{
    $owner = User::factory()->create();

    /** @var Blog $blog */
    $blog = Blog::factory()->for($owner)->create(array_merge([
        'is_published' => true,
        'locale' => 'pl',
        'sidebar' => -30,
        'footer' => 'Footer **content**',
    ], $attributes));

    Post::factory()->count(2)->for($blog)->create([
        'is_published' => true,
        'visibility' => Post::VIS_PUBLIC,
        'published_at' => now()->subDay(),
    ]);

    return $blog;
}

it('exposes grouped chrome and listing props on the landing page', function () {
    $theme = [
        'light' => ['--background' => '#ffffff'],
        'dark' => ['--background' => '#111111'],
    ];
    $blog = createPublicBlogWithPosts(['theme' => $theme]);

    $this
        ->get(getBlogUrl($blog))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->component('public/blog/Landing')
            ->has('blog')
            ->where('blog.theme', $theme)
            ->where('blog.allowMultipleTagFiltering', false)
            ->has('landingHtml')
            ->where('chrome.locale', 'pl')
            ->where('chrome.sidebar', -30)
            ->where('chrome.sidebarPosition', 'left')
            ->has('chrome.navigation')
            ->has('chrome.footerHtml')
            ->has('listing.posts', 2)
            ->has('listing.pagination')
            ->has('listing.allTags')
            ->where('listing.activeTag', null)
            ->has('seo')
            ->has('translations.messages')
            ->where('translations.locale', 'pl')
            ->where('translations.messages.blog.breadcrumb.aria', 'Nawigacja okruszków')
            ->etc(),
        );
});

it('retains page translations when a public controller provides partial messages', function () {
    app()->setLocale('pl');

    $controller = new class(app(TranslationService::class)) extends BasePublicController {
        public function show(): \Inertia\Response
        {
            return $this->renderWithTranslations('public/blog/Landing', 'blog', [
                'seo' => [],
                'translations' => [
                    'messages' => [
                        'blog' => ['author' => 'Custom author label'],
                    ],
                ],
            ]);
        }
    };

    $request = Request::create('/', 'GET', [], [], [], ['HTTP_X_INERTIA' => 'true']);
    $response = $controller->show()->toResponse($request);
    $props = json_decode($response->getContent(), true)['props'];

    expect(data_get($props, 'translations.messages.blog.author'))->toBe('Custom author label')
        ->and(data_get($props, 'translations.messages.blog.breadcrumb.aria'))->toBe('Nawigacja okruszków');
});

it('renders public listing excerpts with the existing target blank policy', function () {
    $blog = createPublicBlogWithPosts();
    $blog->posts()->first()->update(['excerpt' => '[Read more](https://example.com)']);

    $this
        ->get(getBlogUrl($blog))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->where('listing.posts.0.excerpt', fn(string $excerpt) => str_contains($excerpt, '<a')
                && str_contains($excerpt, 'target="_blank"'))
            ->etc(),
        );
});

it('exposes whether a blog allows filtering by multiple tags', function () {
    $blog = createPublicBlogWithPosts(['allow_multiple_tag_filtering' => true]);

    $this
        ->get(getBlogUrl($blog))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->where('blog.allowMultipleTagFiltering', true)
            ->etc(),
        );
});

it('exposes grouped chrome and listing props alongside the post on the post page', function () {
    $blog = createPublicBlogWithPosts(['allow_multiple_tag_filtering' => true]);
    $post = $blog->posts()->first();
    $post->update(['content' => '[Post link](https://example.com)']);

    $this
        ->get(getBlogUrl($blog, "/$post->slug"))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->component('public/blog/Post')
            ->has('blog')
            ->where('blog.allowMultipleTagFiltering', true)
            ->has('post')
            ->where('post.contentHtml', fn(string $html) => str_contains($html, '<a')
                && !str_contains($html, 'target="_blank"'))
            ->has('seo')
            ->where('chrome.locale', 'pl')
            ->where('chrome.sidebar', -30)
            ->has('chrome.navigation')
            ->has('listing.posts', 2)
            ->has('listing.pagination')
            ->has('listing.allTags')
            ->has('translations.messages')
            ->where('translations.locale', 'pl')
            ->etc(),
        );
});

it('exposes comment settings and thread summaries on the post page', function () {
    $blog = createPublicBlogWithPosts();
    $post = $blog->posts()->first();
    $post->update([
        'allow_comments' => false,
        'comments_max_depth' => 0,
    ]);
    Thread::factory()->create([
        'post_id' => $post->id,
        'user_id' => $blog->user_id,
        'visibility' => Thread::VIS_PUBLIC,
    ]);

    $this
        ->get(getBlogUrl($blog, "/$post->slug"))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->where('post.allow_comments', false)
            ->where('post.comments_max_depth', 0)
            ->has('post.threads', 1)
            ->where('post.threads.0.title', fn(string $title) => $title !== '')
            ->etc(),
        );
});

it('shares registration availability with public pages', function (bool $registrationEnabled) {
    Config::set('auth.registration_enabled', $registrationEnabled);
    $blog = createPublicBlogWithPosts();

    $this
        ->get(getBlogUrl($blog))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->where('registrationEnabled', $registrationEnabled)
            ->etc(),
        );
})->with([
    'enabled' => true,
    'disabled' => false,
]);

it('exposes the active tag and the filtered posts on the tag page', function () {
    $blog = createPublicBlogWithPosts();

    /** @var Tag $tag */
    $tag = Tag::factory()->for($blog)->create(['name' => 'Laravel']);
    $blog->posts()->first()->tags()->attach($tag->id);

    $this
        ->get(getBlogUrl($blog, "/tags/$tag->slug"))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->component('public/blog/Landing')
            ->has('blog')
            ->has('landingHtml')
            ->has('chrome.navigation')
            ->where('listing.activeTag.slug', $tag->slug)
            ->has('listing.posts', 1)
            ->has('seo')
            ->has('translations.messages')
            ->missing('viewStats')
            ->where('translations.locale', 'pl')
            ->loadDeferredProps(fn(Assert $reload) => $reload
                ->has('viewStats'),
            )
            ->etc(),
        );
});

it('exposes an empty posts listing for a tag without posts', function () {
    $blog = createPublicBlogWithPosts();

    /** @var Tag $tag */
    $tag = Tag::factory()->for($blog)->create(['name' => 'Empty']);

    $this
        ->get(getBlogUrl($blog, "/tags/$tag->slug"))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->has('listing.posts', 0)
            ->where('listing.activeTag.slug', $tag->slug)
            ->has('listing.pagination')
            ->etc(),
        );
});

it('exposes the footer html through chrome on the about and contact pages', function (string $path, string $component) {
    $blog = createPublicBlogWithPosts([
        'description' => '[Description](https://example.com/description)',
        'about' => '[About](https://example.com/about)',
        'footer' => '[Footer](https://example.com/footer)',
    ]);

    $this
        ->get(getBlogUrl($blog, $path))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->component($component)
            ->has('blog')
            ->where('blog.descriptionHtml', fn(string $html) => str_contains($html, 'target="_blank"'))
            ->where('blog.aboutHtml', fn(string $html) => str_contains($html, 'target="_blank"'))
            ->where('blog.footerHtml', fn(string $html) => str_contains($html, 'target="_blank"'))
            ->has('chrome.footerHtml')
            ->has('seo')
            ->has('translations.messages')
            ->where('chrome.locale', 'pl')
            ->where('translations.locale', 'pl')
            ->etc(),
        );
})->with([
    'about' => ['/about', 'public/blog/About'],
    'contact' => ['/contact', 'public/blog/Contact'],
]);

it('exposes a displayed motto picked from the configured mottos', function () {
    $blog = createPublicBlogWithPosts(['motto' => "First motto\n\nSecond motto"]);

    $this
        ->get(getBlogUrl($blog))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->where('blog.displayedMotto', fn(?string $motto) => in_array($motto, ['First motto', 'Second motto'], true),
            )
            ->etc(),
        );
});

it('exposes a null displayed motto when the blog has no motto', function () {
    $blog = createPublicBlogWithPosts(['motto' => null]);

    $this
        ->get(getBlogUrl($blog))
        ->assertSuccessful()
        ->assertInertia(fn(Assert $page) => $page
            ->where('blog.displayedMotto', null)
            ->etc(),
        );
});
