<?php

namespace App\Http\Controllers\Blogger;

use App\Builders\SimpleSeoBuilder;
use App\DataTransferObjects\Blogger\ThemeManagementEntityData;
use App\Http\Controllers\AuthenticatedController;
use App\Http\Requests\StoreBlogRequest;
use App\Http\Requests\UpdateBlogRequest;
use App\Models\Blog;
use App\Models\Category;
use App\Services\BlogService;
use App\Services\TranslationService;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BlogsController extends AuthenticatedController
{
    public function __construct(
        private readonly BlogService $blogService,
        private readonly TranslationService $translations,
        private readonly SimpleSeoBuilder $seoBuilder,
    ) {
        parent::__construct();
        $this->authorizeResource(Blog::class, 'blog');
    }

    /**
     * Display a listing of the authenticated user's blogs.
     * @throws FileNotFoundException
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Blog::class);
        $user = $request->user();

        $blogs = $this->blogService->getUserBlogs($user);
        return Inertia::render('app/blogger/Blogs', [
            'blogs' => $blogs,
            ...($user->can('view_admin_users') ? [
                'adminBlogs' => Blog::query()
                    ->with('user:id,name')
                    ->orderBy('name')
                    ->get(['id', 'user_id', 'name', 'bing_site_verification_token'])
                    ->map(fn(Blog $blog): array => [
                        'id' => $blog->id,
                        'name' => $blog->name,
                        'owner_name' => $blog->user->name,
                        'bing_site_verification_token' => $blog->bing_site_verification_token,
                    ])
                    ->values(),
            ] : []),
            'canCreate' => $user->canCreateBlog(),
            'translations' => [
                'locale' => app()->getLocale(),
                'messages' => $this->translations->getPageTranslations('dashboard'),
            ],
            'seo' => $this->seoBuilder->build('My Blogs')->toArray(),
        ]);
    }

    public function theme(Request $request): Response
    {
        $this->authorize('viewAny', Blog::class);
        $user = $request->user();

        $blogs = Blog::query()
            ->when(!$user->can('view_admin_users'), fn(Builder $query) => $query->where('user_id', $user->id))
            ->orderBy('name')
            ->get(['id', 'user_id', 'name', 'theme'])
            ->filter(fn(Blog $blog): bool => $user->can('update', $blog))
            ->values();
        $requestedEntityId = $request->query('entity_id');
        $selectedBlog = $blogs->first(
            fn(Blog $blog): bool => is_string($requestedEntityId) && (string) $blog->id === $requestedEntityId,
        ) ?? $blogs->first();
        $entities = $blogs
            ->map(fn(Blog $blog): array => ThemeManagementEntityData::fromValues(
                $blog->id,
                $blog->name,
                $blog->theme,
            )->toArray())
            ->values();
        $selectedEntity = $selectedBlog
            ? ThemeManagementEntityData::fromValues(
                $selectedBlog->id,
                $selectedBlog->name,
                $selectedBlog->theme,
            )->toArray()
            : null;

        return Inertia::render('app/blogger/ThemeManagement', [
            'entityType' => 'blog',
            'entities' => $entities,
            'selectedEntity' => $selectedEntity,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('app/blogger/BlogEditor', [
            'blog' => null,
            'categories' => $this->blogService->getCategories(),
            'isEdit' => false,
        ]);
    }

    public function edit(Blog $blog): Response
    {
        $blog->load(['categories:id,name', 'landingPage:blog_id,content']);

        return Inertia::render('app/blogger/BlogEditor', [
            'blog' => [
                ...$blog->only([
                    'id',
                    'name',
                    'seo_title',
                    'seo_description',
                    'about_seo_description',
                    'contact_seo_description',
                    'slug',
                    'description',
                    'motto',
                    'footer',
                    'about',
                    'is_published',
                    'allow_multiple_tag_filtering',
                    'locale',
                    'sidebar',
                    'page_size',
                ]),
                'categories' => $blog->categories->map(fn(Category $category): array => $category->only(['id', 'name'])),
                'landing_page' => $blog->landingPage?->only(['content']),
            ],
            'categories' => $this->blogService->getCategories(),
            'isEdit' => true,
        ]);
    }

    /**
     * Store a newly created blog in storage.
     */
    public function store(StoreBlogRequest $request): RedirectResponse
    {
        $blogData = $request->getBlogData();
        $categories = $request->getCategories();

        $this->blogService->createBlog($blogData, $categories);

        Inertia::flash('success', __('blogs.messages.blog_created'));

        return redirect()->route('blogs.index')->with('success', __('blogs.messages.blog_created'));
    }

    /**
     * Update the specified blog in storage.
     */
    public function update(UpdateBlogRequest $request, Blog $blog): RedirectResponse
    {
        $blogData = $request->getBlogData();
        $categories = $request->hasCategories() ? $request->getCategories() : null;

        $this->blogService->updateBlog($blog, $blogData, $categories);

        Inertia::flash('success', __('blogs.messages.blog_updated'));

        return back()->with('success', __('blogs.messages.blog_updated'));
    }
}
