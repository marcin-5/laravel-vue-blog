<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\StatsRange;
use App\Enums\StatsSort;
use App\Models\Blog;
use App\DataTransferObjects\Stats\StatsCriteria;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

trait HandlesStatsFilters
{
    /**
     * @return Collection<int, Blog>
     */
    protected function getBlogOptions(?int $bloggerId = null): Collection
    {
        return Blog::query()
            ->select(['id', 'name'])
            ->orderBy('name')
            ->when($bloggerId, fn($q) => $q->where('user_id', $bloggerId))
            ->get();
    }

    protected function getRequestedStatsGroup(Request $request): string
    {
        $partialData = explode(',', (string) $request->header('X-Inertia-Partial-Data'));

        if (in_array('audienceStats', $partialData, true)) {
            return 'audienceStats';
        }

        if (in_array('blogPostStats', $partialData, true)) {
            return 'blogPostStats';
        }

        return $request->query('screen') === 'audience' ? 'audienceStats' : 'blogPostStats';
    }

    /**
     * @return array{
     *     blogFilters: array{range: string, sort: string, size: int, blogger_id: ?int, blog_id: ?int, group_by: string, visitor_type: string},
     *     postFilters: array{range: string, sort: string, size: int, blogger_id: ?int, blog_id: ?int, group_by: string, visitor_type: string},
     *     blogs: Collection<int, array{
     *         blog_id: int, name: string, owner_id: int, owner_name: string,
     *         views: ?int, total_views: int, unique_views: ?int, total_unique_views: int,
     *         post_views: ?int, total_post_views: int, unique_post_views: ?int,
     *         total_unique_post_views: int, markdown_views: ?int, total_markdown_views: int
     *     }>,
     *     posts: Collection<int, array{
     *         post_id: int, title: string, views: ?int, total_views: int,
     *         unique_views: ?int, total_unique_views: int, bot_views: ?int,
     *         total_bot_views: int, anonymous_views: ?int, total_anonymous_views: int,
     *         markdown_views: ?int, total_markdown_views: int
     *     }>
     * }
     */
    protected function getBlogPostStatsData(Request $request, ?int $forceBloggerId = null): array
    {
        $blogFilters = $this->parseStatsFilters($request);
        $postFilters = $this->parseStatsFilters($request, 'posts_');

        return [
            'blogFilters' => $this->formatFiltersForResponse($blogFilters, $blogFilters['limit']),
            'postFilters' => $this->formatFiltersForResponse($postFilters, $postFilters['limit']),
            'blogs' => $this->stats->blogViews($this->createCriteria($blogFilters, $forceBloggerId)),
            'posts' => $this->stats->postViews($this->createCriteria($postFilters, $forceBloggerId)),
        ];
    }

    /**
     * @return array{
     *     visitorFilters: array{range: string, sort: string, size: int, blogger_id: ?int, blog_id: ?int, group_by: string, visitor_type: string},
     *     specialVisitorFilters: array{range: string, sort: string, size: int, blogger_id: ?int, blog_id: ?int, group_by: string, visitor_type: string},
     *     visitorsFromPage: Collection<int, array{visitor_label: string, blog_views: int, post_views: int, views: int, lifetime_views: int, user_agent: ?string, last_seen_at: ?string, row_id: ?string}>,
     *     visitorsFromSpecial: Collection<int, array{visitor_label: string, blog_views: int, post_views: int, views: int, lifetime_views: int, user_agent: ?string, last_seen_at: ?string, row_id: ?string}>
     * }
     */
    protected function getAudienceStatsData(Request $request, ?int $forceBloggerId = null): array
    {
        $visitorFilters = $this->parseStatsFilters($request, 'visitors_');
        $specialVisitorFilters = $this->parseStatsFilters($request, 'special_visitors_');

        // Force lifetime range for Anonymous and Bot Views regardless of incoming query, as the range selector is hidden in UI
        $specialVisitorFilters['range'] = 'lifetime';

        $visitorCriteria = $this->createCriteria($visitorFilters, $forceBloggerId);
        $specialVisitorCriteria = $this->createCriteria($specialVisitorFilters, $forceBloggerId);

        return [
            'visitorFilters' => $this->formatFiltersForResponse($visitorFilters, $visitorFilters['limit']),
            'specialVisitorFilters' => $this->formatFiltersForResponse(
                $specialVisitorFilters,
                $specialVisitorFilters['limit'],
            ),
            // First subsection: strictly from page_views table, ignore selected visitor_type
            'visitorsFromPage' => $this->stats->visitorViews(
                new StatsCriteria(
                    range: $visitorCriteria->range,
                    bloggerId: $visitorCriteria->bloggerId,
                    blogId: $visitorCriteria->blogId,
                    limit: $visitorCriteria->limit,
                    sort: $visitorCriteria->sort,
                    visitorGroupBy: $visitorCriteria->visitorGroupBy,
                    visitorType: 'all',
                ),
            ),
            // Second subsection: from anonymous_views and/or bot_views based on selected type
            'visitorsFromSpecial' => $this->stats->specialVisitorViews($specialVisitorCriteria),
        ];
    }

    /**
     * @return array{range: string, sort: string, size: int, limit: ?int, blogger_id: ?int, blog_id: ?int, group_by: string, visitor_type: string}
     */
    protected function parseStatsFilters(Request $request, string $prefix = ''): array
    {
        $range = $request->string($prefix . 'range', 'week', strict: true)->value();
        $sort = $request->string($prefix . 'sort', 'views_desc', strict: true)->value();
        // Default to 5 items when no explicit size is provided; 0 still means "All".
        $size = $request->integer($prefix . 'size', 5, strict: true);
        // 0 means "All" -> no limit
        if ($size === 0) {
            $limit = null;
        } elseif (in_array($size, [5, 10, 20], true)) {
            $limit = $size;
        } else {
            $limit = 5;
        }
        $bloggerId = $request->has($prefix . 'blogger_id')
            ? ($request->integer($prefix . 'blogger_id', strict: true) ?: null)
            : null;
        $blogId = $request->has($prefix . 'blog_id')
            ? ($request->integer($prefix . 'blog_id', strict: true) ?: null)
            : null;
        $groupBy = $request->string($prefix . 'group_by', 'visitor_id', strict: true)->value();
        $visitorType = $request->string($prefix . 'type', 'all', strict: true)->value();

        return [
            'range' => $range,
            'sort' => $sort,
            'size' => $size,
            'limit' => $limit,
            'blogger_id' => $bloggerId,
            'blog_id' => $blogId,
            'group_by' => $groupBy,
            'visitor_type' => $visitorType,
        ];
    }

    /**
     * @param  array{range: string, sort: string, size: int, limit: ?int, blogger_id: ?int, blog_id: ?int, group_by?: string, visitor_type?: string}  $filters
     */
    protected function createCriteria(array $filters, ?int $forceBloggerId = null): StatsCriteria
    {
        return new StatsCriteria(
            range: StatsRange::from($filters['range']),
            bloggerId: $forceBloggerId ?? $filters['blogger_id'],
            blogId: $filters['blog_id'],
            limit: $filters['limit'],
            sort: StatsSort::from($filters['sort']),
            visitorGroupBy: $filters['group_by'] ?? 'visitor_id',
            visitorType: $filters['visitor_type'] ?? 'all',
        );
    }

    /**
     * @param  array{range: string, sort: string, size: int, limit: ?int, blogger_id: ?int, blog_id: ?int, group_by?: string, visitor_type?: string}  $filters
     * @return array{range: string, sort: string, size: int, blogger_id: ?int, blog_id: ?int, group_by: string, visitor_type: string}
     */
    protected function formatFiltersForResponse(array $filters, ?int $limit): array
    {
        return [
            'range' => $filters['range'],
            'sort' => $filters['sort'],
            'size' => $filters['size'] === 0 ? 0 : ($limit ?? 5),
            'blogger_id' => $filters['blogger_id'],
            'blog_id' => $filters['blog_id'],
            'group_by' => $filters['group_by'] ?? 'visitor_id',
            'visitor_type' => $filters['visitor_type'] ?? 'all',
        ];
    }
}
