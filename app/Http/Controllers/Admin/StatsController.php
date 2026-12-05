<?php

namespace App\Http\Controllers\Admin;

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
        $requestedStatsGroup = $this->getRequestedStatsGroup($request);

        $blogPostStats = function () use ($request): array {
            $statsData = $this->getBlogPostStatsData($request);

            return [
                ...$statsData,
                'bloggers' => $this->getBloggers(),
                'blogOptions' => $this->getBlogOptions($statsData['blogFilters']['blogger_id']),
                'postBlogOptions' => $this->getBlogOptions($statsData['postFilters']['blogger_id']),
            ];
        };

        $audienceStats = function () use ($request): array {
            return [
                ...$this->getAudienceStatsData($request),
                'bloggers' => $this->getBloggers(),
                'visitorBlogOptions' => $this->getBlogOptions(),
                'recentReferrers' => $this->stats->recentReferrers(),
            ];
        };

        return Inertia::render('app/admin/Stats', [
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
            'seo' => $this->seoBuilder->build('Statistics')->toArray(),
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
