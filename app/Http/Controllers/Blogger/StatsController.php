<?php

namespace App\Http\Controllers\Blogger;

use App\Builders\SimpleSeoBuilder;
use App\Enums\UserRole;
use App\Http\Controllers\AuthenticatedController;
use App\Http\Controllers\Concerns\HandlesStatsFilters;
use App\Models\User;
use App\Services\StatsService;
use App\Services\TranslationService;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class StatsController extends AuthenticatedController
{
    use HandlesStatsFilters;

    public function __construct(
        private readonly StatsService $stats,
        protected TranslationService $translations,
        private readonly SimpleSeoBuilder $seoBuilder,
    ) {
        parent::__construct();
    }

    /**
     * @throws FileNotFoundException
     */
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $isAdmin = $user->isAdmin();
        $requestedStatsGroup = $this->getRequestedStatsGroup($request);
        $forceBloggerId = $isAdmin ? null : $user->id;

        $blogPostStats = function () use ($request, $forceBloggerId, $isAdmin, $user): array {
            $statsData = $this->getBlogPostStatsData($request, $forceBloggerId);
            $bloggerId = $isAdmin ? $statsData['blogFilters']['blogger_id'] : $user->id;

            return [
                ...$statsData,
                'bloggers' => $isAdmin ? $this->getBloggers() : null,
                'blogOptions' => $this->getBlogOptions($bloggerId),
                'postBlogOptions' => $this->getBlogOptions($isAdmin ? $statsData['postFilters']['blogger_id'] : $user->id),
            ];
        };

        $audienceStats = function () use ($request, $forceBloggerId, $isAdmin, $user): array {
            return [
                ...$this->getAudienceStatsData($request, $forceBloggerId),
                'bloggers' => $isAdmin ? $this->getBloggers() : null,
                'visitorBlogOptions' => $this->getBlogOptions($isAdmin ? null : $user->id),
            ];
        };

        return Inertia::render('app/blogger/Stats', [
            'blogPostStats' => $requestedStatsGroup === 'blogPostStats'
                ? $blogPostStats
                : Inertia::optional($blogPostStats),
            'audienceStats' => $requestedStatsGroup === 'audienceStats'
                ? $audienceStats
                : Inertia::optional($audienceStats),
            'translations' => [
                'locale' => app()->getLocale(),
                'messages' => $this->translations->getPageTranslations('stats'),
            ],
            'seo' => $this->seoBuilder->build('Blog Statistics')->toArray(),
        ]);
    }

    /**
     * @return Collection<int, User>
     */
    private function getBloggers(): Collection
    {
        return User::query()
            ->whereIn('role', [UserRole::Admin->value, UserRole::Blogger->value])
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get();
    }
}
