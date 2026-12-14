<?php

namespace App\Http\Middleware;

use App\DataTransferObjects\InertiaSharedPropsData;
use App\Models\Group;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * App pages may depend on browser state such as localStorage, which is unavailable during SSR.
     *
     * @var array<int, string>
     */
    protected $withoutSsr = [
        'dashboard',
        'admin/*',
        'blogs',
        'blogs/*',
        'blogger/*',
        'groups/*',
        'posts/*',
        'blog-private-conversations',
        'blog-private-conversations/*',
        'group-private-conversations',
        'group-private-conversations/*',
        'private-conversations',
        'private-conversations/*',
        'private-messages/*',
        '_/*',
        'settings/*',
        'login',
        'register',
        'register/group/*',
        'forgot-password',
        'reset-password/*',
        'verify-email',
        'verify-email/*',
        'confirm-password',
    ];

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     * @see InertiaSharedPropsData
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user() ? array_merge($request->user()->toArray(), [
                    'can' => [
                        'view_admin_users' => $request->user()->can('view_admin_users'),
                        'view_admin_categories' => $request->user()->can('view_admin_categories'),
                        'view_admin_stats' => $request->user()->can('view_admin_stats'),
                        'view_blogs' => $request->user()->can('view_blogs'),
                        'view_blogger_stats' => $request->user()->can('view_blogger_stats'),
                        'manage_groups' => $request->user()->can('manage_groups'),
                        'contribute_groups' => $request->user()->can('contribute_groups'),
                    ],
                ]) : null,
            ],
            'registrationEnabled' => filter_var(config('auth.registration_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'userGroups' => fn(): array => $request->user() === null ? [] : Group::query()
                ->where(function ($query) use ($request): void {
                    $query
                        ->where('groups.user_id', $request->user()->id)
                        ->orWhereHas('members', fn($members) => $members->where('users.id', $request->user()->id));
                })
                ->select('groups.id', 'groups.name', 'groups.slug')
                ->get()
                ->map(fn(Group $group): array => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'slug' => $group->slug,
                ])
                ->all() ?? [],
            'locale' => app()->getLocale(),
            'mainDomain' => $mainDomain = (string) collect([config('app.domain'), config('app.domain_secondary')])
                ->first(fn($d) => $d && str_ends_with($request->getHost(), (string) $d)),
            'currentBlogSlug' => $mainDomain && str_ends_with($request->getHost(), '.' . $mainDomain)
                ? str_replace('.' . $mainDomain, '', $request->getHost())
                : null,
            'sidebarOpen' => !$request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'appearance' => $request->cookie('appearance', 'system'),
        ];
    }
}
