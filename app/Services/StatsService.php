<?php

declare(strict_types=1);

namespace App\Services;

use App\DataTransferObjects\Stats\StatsCriteria;
use App\Queries\Stats\BlogViewsQuery;
use App\Queries\Stats\PostViewsQuery;
use App\Queries\Stats\RecentReferrersQuery;
use App\Queries\Stats\VisitorViewsQuery;
use Illuminate\Support\Collection;

readonly class StatsService
{
    public function __construct(
        private BlogViewsQuery $blogViewsQuery,
        private PostViewsQuery $postViewsQuery,
        private VisitorViewsQuery $visitorViewsQuery,
        private RecentReferrersQuery $recentReferrersQuery,
    ) {}

    /**
     * Returns aggregated views for blogs within the given period.
     *
     * @return Collection<int, array{
     *     blog_id:int,
     *     name:string,
     *     owner_id:int,
     *     owner_name:string,
     *     views:?int,
     *     total_views:int,
     *     unique_views:?int,
     *     total_unique_views:int,
     *     post_views:?int,
     *     total_post_views:int,
     *     unique_post_views:?int,
     *     total_unique_post_views:int,
     *     markdown_views:?int,
     *     total_markdown_views:int
     * }>
     */
    public function blogViews(StatsCriteria $criteria): Collection
    {
        return $this->blogViewsQuery->handle($criteria);
    }

    /**
     * Returns aggregated views for posts within a blog and period.
     *
     * @return Collection<int, array{
     *     post_id:int,
     *     title:string,
     *     views:?int,
     *     total_views:int,
     *     unique_views:?int,
     *     total_unique_views:int,
     *     bot_views:?int,
     *     total_bot_views:int,
     *     anonymous_views:?int,
     *     total_anonymous_views:int,
     *     markdown_views:?int,
     *     total_markdown_views:int
     * }>
     */
    public function postViews(StatsCriteria $criteria): Collection
    {
        return $this->postViewsQuery->handle($criteria);
    }

    /**
     * Returns special visitors (anonymous and/or bots) with optional merging.
     *
     * @return Collection<int, array{visitor_label:string,blog_views:int,post_views:int,views:int,lifetime_views:int,user_agent:string|null,last_seen_at:string|null,row_id:string|null}>
     */
    public function specialVisitorViews(StatsCriteria $criteria): Collection
    {
        if ($criteria->visitorType !== 'all') {
            return $this->visitorViews($criteria);
        }

        return $this->visitorViews(
            new StatsCriteria(
                range: $criteria->range,
                bloggerId: $criteria->bloggerId,
                blogId: $criteria->blogId,
                limit: $criteria->limit,
                sort: $criteria->sort,
                visitorGroupBy: $criteria->visitorGroupBy,
                visitorType: 'special',
            ),
        );
    }

    /**
     * Returns aggregated views by visitor, split into blog and post views.
     *
     * @return Collection<int, array{visitor_label:string,blog_views:int,post_views:int,views:int,lifetime_views:int,user_agent:string|null,last_seen_at:string|null,row_id:string|null}>
     */
    public function visitorViews(StatsCriteria $criteria): Collection
    {
        return $this->visitorViewsQuery->handle($criteria);
    }

    /**
     * @return Collection<int, array{origin: ?string, visited_at: string}>
     */
    public function recentReferrers(): Collection
    {
        return $this->recentReferrersQuery->handle();
    }
}
