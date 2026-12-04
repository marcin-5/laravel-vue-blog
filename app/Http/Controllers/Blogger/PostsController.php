<?php

namespace App\Http\Controllers\Blogger;

use App\Http\Controllers\AuthenticatedController;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Blog;
use App\Models\Group;
use App\Models\Post;
use App\Services\PostService;
use App\Services\PostSourceAuthorizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PostsController extends AuthenticatedController
{
    public function __construct(
        private readonly PostService $postService,
        private readonly PostSourceAuthorizer $postSourceAuthorizer,
    ) {
        parent::__construct();
        $this->authorizeResource(Post::class, 'post', ['except' => ['store']]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Post::class);

        $sourceContext = $this->resolveSourceContext($request);
        abort_unless($this->postSourceAuthorizer->canCreateForSource($request->user(), $sourceContext['source']), 403);

        return Inertia::render('app/blogger/PostEditor', [
            'post' => null,
            'isEdit' => false,
            'sourceContext' => [
                'type' => $sourceContext['type'],
                'id' => $sourceContext['id'],
            ],
        ]);
    }

    /**
     * @return array{type: 'blog'|'group', id: int, source: Blog|Group}
     */
    private function resolveSourceContext(Request $request): array
    {
        $validated = $request->validate([
            'source_type' => ['required', Rule::in(['blog', 'group'])],
            'source_id' => ['required', 'integer', 'min:1'],
        ]);

        $sourceType = $validated['source_type'];
        $sourceId = (int) $validated['source_id'];
        $source = $sourceType === 'blog'
            ? Blog::findOrFail($sourceId)
            : Group::findOrFail($sourceId);

        return [
            'type' => $sourceType,
            'id' => $sourceId,
            'source' => $source,
        ];
    }

    public function edit(Request $request, Post $post): Response
    {
        $sourceContext = $this->resolveSourceContext($request);
        abort_unless($this->sourceContextMatchesPost($sourceContext, $post), 403);

        return Inertia::render('app/blogger/PostEditor', [
            'post' => $this->getManagedPostData($post),
            'isEdit' => true,
            'sourceContext' => [
                'type' => $sourceContext['type'],
                'id' => $sourceContext['id'],
            ],
        ]);
    }

    /**
     * @param  array{type: 'blog'|'group', id: int, source: Blog|Group}  $sourceContext
     */
    private function sourceContextMatchesPost(array $sourceContext, Post $post): bool
    {
        return match ($sourceContext['type']) {
            'blog' => $post->blog_id === $sourceContext['id'],
            'group' => $post->group_id === $sourceContext['id'],
        };
    }

    /**
     * @return array{
     *     id: int,
     *     blog_id: ?int,
     *     group_id: ?int,
     *     seo_title: ?string,
     *     title: string,
     *     slug: string,
     *     excerpt: ?string,
     *     summary: ?string,
     *     content: ?string,
     *     is_published: bool,
     *     visibility: string,
     *     allow_comments: bool,
     *     comments_max_depth: int,
     *     published_at: ?string,
     *     created_at: ?string,
     *     extensions: list<array{id: int, title: string, excerpt: ?string, content: ?string, attachment: array{display_order: int}}>,
     *     related_posts: list<array{id: int, blog_id: int, related_post_id: int, reason: ?string, display_order: int, related_post?: array{id: int, title: string, slug: string}}>,
     *     external_links: list<array{id: int, post_id: int, title: string, url: string, description: ?string, reason: ?string, display_order: int}>,
     *     tags: list<array{id: int, blog_id: int, name: string, slug: string}>
     * }
     */
    private function getManagedPostData(Post $post): array
    {
        $post->load([
            'extensions' => fn($query) => $query->select(['posts.id', 'posts.title', 'posts.excerpt', 'posts.content']),
            'relatedPosts.relatedPost:id,title,slug',
            'externalLinks',
            'tags:id,blog_id,name,slug',
        ]);

        return [
            ...$post->only([
                'id',
                'blog_id',
                'group_id',
                'seo_title',
                'title',
                'slug',
                'excerpt',
                'summary',
                'content',
                'is_published',
                'visibility',
                'allow_comments',
                'comments_max_depth',
                'published_at',
                'created_at',
            ]),
            'extensions' => $post->extensions->map(fn(Post $extension): array => [
                ...$extension->only(['id', 'title', 'excerpt', 'content']),
                'attachment' => ['display_order' => $extension->attachment->display_order],
            ])->values()->all(),
            'related_posts' => $post->relatedPosts->map(fn($relatedPost): array => [
                ...$relatedPost->only(['id', 'blog_id', 'related_post_id', 'reason', 'display_order']),
                'related_post' => $relatedPost->relatedPost?->only(['id', 'title', 'slug']),
            ])->values()->all(),
            'external_links' => $post->externalLinks
                ->map(fn($externalLink): array => $externalLink->only([
                    'id',
                    'post_id',
                    'title',
                    'url',
                    'description',
                    'reason',
                    'display_order',
                ]))
                ->values()
                ->all(),
            'tags' => $post->tags->map(fn($tag): array => $tag->only(['id', 'blog_id', 'name', 'slug']),
            )->values()->all(),
        ];
    }

    /**
     * Store a newly created post in storage.
     */
    public function store(StorePostRequest $request): RedirectResponse
    {
        $blog = $request->getBlog();
        $group = $request->getGroup();
        $postData = $request->getPostData();

        $this->postService->createPost($blog, $postData, $request->user()->id, $group);

        return back()->with('success', __('blogs.messages.post_created'));
    }

    /**
     * Update an existing post.
     */
    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        $postData = $request->getPostData();

        $this->postService->updatePost($post, $postData);

        return back()->with('success', __('blogs.messages.post_updated'));
    }
}
