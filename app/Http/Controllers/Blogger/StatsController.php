<?php

namespace App\Http\Controllers\Blogger;

use App\Builders\SimpleSeoBuilder;
use App\Http\Controllers\AuthenticatedController;
use App\Http\Controllers\Concerns\HandlesStatsFilters;
use App\Services\StatsService;
use App\Services\TranslationService;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Http\Request;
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
        $requestedStatsGroup = $this->getRequestedStatsGroup($request);
        $forceBloggerId = $user->id;

        $blogPostStats = function () use ($request, $forceBloggerId, $user): array {
            $statsData = $this->getBlogPostStatsData($request, $forceBloggerId);

            return [
                ...$statsData,
                'blogOptions' => $this->getBlogOptions($user->id),
                'postBlogOptions' => $this->getBlogOptions($user->id),
            ];
        };

        $audienceStats = function () use ($request, $forceBloggerId, $user): array {
            return [
                ...$this->getAudienceStatsData($request, $forceBloggerId),
                'visitorBlogOptions' => $this->getBlogOptions($user->id),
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
}
