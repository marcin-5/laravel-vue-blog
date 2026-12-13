<?php

declare(strict_types=1);

namespace App\Queries\Stats;

use App\DataTransferObjects\Stats\BlogStatsRow;
use App\DataTransferObjects\Stats\StatsCriteria;
use App\Enums\StatsSort;
use App\Models\Blog;
use App\Models\Post;
use App\Services\Stats\UniqueViewerKeyBuilder;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BlogViewsQuery
{
    private ?string $blogMorphClass = null;

    private ?string $postMorphClass = null;

    public function __construct(
        private readonly UniqueViewerKeyBuilder $uniqueViewerKeyBuilder,
    ) {}

    /**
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
    public function handle(StatsCriteria $criteria): Collection
    {
        $bounds = $criteria->range->bounds();
        $from = $bounds[0] ?? null;
        $to = $bounds[1] ?? null;
        $isLifetime = $bounds === null;
        $periodAvailable = $isLifetime || ($from !== null && $this->isPeriodAvailable($from));

        $query = $this
            ->buildQuery($from, $to, $periodAvailable, $isLifetime)
            ->when($criteria->bloggerId, fn(Builder $q) => $q->where('blogs.user_id', $criteria->bloggerId))
            ->when($criteria->blogId, fn(Builder $q) => $q->where('blogs.id', $criteria->blogId));

        $this->applySort($query, $criteria->sort, $periodAvailable && !$isLifetime);
        $this->applyLimit($query, $criteria->limit);

        return $query->get()->map(fn(object $row) => BlogStatsRow::fromRow($row)->toArray());
    }

    private function isPeriodAvailable(DateTimeInterface $from): bool
    {
        $completeFrom = DB::table('statistics_metadata')->where('id', 1)->value('complete_from');

        return $completeFrom !== null
            && CarbonImmutable::parse($completeFrom)->lessThanOrEqualTo($from);
    }

    private function buildQuery(
        ?DateTimeInterface $from,
        ?DateTimeInterface $to,
        bool $periodAvailable,
        bool $isLifetime,
    ): Builder {
        $blogClass = $this->getBlogMorphClass();
        $postClass = $this->getPostMorphClass();
        $blogPageTotals = $this->buildPageViewTotalsSubquery($blogClass, 'total_views', 'total_unique_views');
        $postPageTotals = $this->buildPostPageViewTotalsSubquery($postClass);
        $blogMarkdownTotals = $this->buildCounterTotalsSubquery(
            'markdown_views',
            $blogClass,
            'total_markdown_views',
        );
        $postMarkdownTotals = $this->buildPostCounterTotalsSubquery(
            'markdown_views',
            $postClass,
            'total_markdown_views',
        );

        $query = Blog::query()
            ->select('blogs.id as blog_id', 'blogs.name', 'blogs.user_id as owner_id', 'users.name as owner_name')
            ->leftJoin('users', 'users.id', '=', 'blogs.user_id')
            ->leftJoinSub($blogPageTotals, 'blog_page_lifetime', 'blog_page_lifetime.blog_id', '=', 'blogs.id')
            ->leftJoinSub($postPageTotals, 'post_page_lifetime', 'post_page_lifetime.blog_id', '=', 'blogs.id')
            ->leftJoinSub(
                $blogMarkdownTotals,
                'blog_markdown_lifetime',
                'blog_markdown_lifetime.blog_id',
                '=',
                'blogs.id',
            )
            ->leftJoinSub(
                $postMarkdownTotals,
                'post_markdown_lifetime',
                'post_markdown_lifetime.blog_id',
                '=',
                'blogs.id',
            )
            ->selectRaw('COALESCE(blog_page_lifetime.total_views, 0) as total_views')
            ->selectRaw('COALESCE(blog_page_lifetime.total_unique_views, 0) as total_unique_views')
            ->selectRaw('COALESCE(post_page_lifetime.total_post_views, 0) as total_post_views')
            ->selectRaw('COALESCE(post_page_lifetime.total_unique_post_views, 0) as total_unique_post_views')
            ->selectRaw(
                'COALESCE(blog_markdown_lifetime.total_markdown_views, 0) + ' .
                'COALESCE(post_markdown_lifetime.total_markdown_views, 0) as total_markdown_views',
            );

        if ($periodAvailable && !$isLifetime) {
            $blogPagePeriod = $this->buildEventTotalsSubquery(
                'page_view_events',
                $blogClass,
                'views',
                $from,
                $to,
                true,
            );
            $postPagePeriod = $this->buildPostPagePeriodSubquery($postClass, $from, $to);
            $postUniquePeriod = $this->buildPostUniquePeriodSubquery($postClass, $from, $to);
            $blogMarkdownPeriod = $this->buildEventTotalsSubquery(
                'markdown_view_events',
                $blogClass,
                'markdown_views',
                $from,
                $to,
            );
            $postMarkdownPeriod = $this->buildPostEventPeriodSubquery(
                'markdown_view_events',
                $postClass,
                'markdown_views',
                $from,
                $to,
            );

            $query
                ->leftJoinSub($blogPagePeriod, 'blog_page_period', 'blog_page_period.blog_id', '=', 'blogs.id')
                ->leftJoinSub($postPagePeriod, 'post_page_period', 'post_page_period.blog_id', '=', 'blogs.id')
                ->leftJoinSub(
                    $postUniquePeriod,
                    'post_unique_period',
                    'post_unique_period.blog_id',
                    '=',
                    'blogs.id',
                )
                ->leftJoinSub(
                    $blogMarkdownPeriod,
                    'blog_markdown_period',
                    'blog_markdown_period.blog_id',
                    '=',
                    'blogs.id',
                )
                ->leftJoinSub(
                    $postMarkdownPeriod,
                    'post_markdown_period',
                    'post_markdown_period.blog_id',
                    '=',
                    'blogs.id',
                )
                ->selectRaw('COALESCE(blog_page_period.views, 0) as views')
                ->selectRaw('COALESCE(blog_page_period.views, 0) as unique_views')
                ->selectRaw('COALESCE(post_page_period.post_views, 0) as post_views')
                ->selectRaw('COALESCE(post_unique_period.unique_post_views, 0) as unique_post_views')
                ->selectRaw(
                    'COALESCE(blog_markdown_period.markdown_views, 0) + ' .
                    'COALESCE(post_markdown_period.markdown_views, 0) as markdown_views',
                )
                ->selectRaw(
                    $this->latestViewedAtExpression([
                        'blog_page_period.last_viewed_at',
                        'post_page_period.last_viewed_at',
                        'blog_markdown_period.last_viewed_at',
                        'post_markdown_period.last_viewed_at',
                    ]) . ' as last_viewed_at',
                );
        } elseif ($isLifetime) {
            $query
                ->selectRaw('COALESCE(blog_page_lifetime.total_views, 0) as views')
                ->selectRaw('COALESCE(blog_page_lifetime.total_unique_views, 0) as unique_views')
                ->selectRaw('COALESCE(post_page_lifetime.total_post_views, 0) as post_views')
                ->selectRaw('COALESCE(post_page_lifetime.total_unique_post_views, 0) as unique_post_views')
                ->selectRaw(
                    'COALESCE(blog_markdown_lifetime.total_markdown_views, 0) + ' .
                    'COALESCE(post_markdown_lifetime.total_markdown_views, 0) as markdown_views',
                )
                ->selectRaw(
                    $this->latestViewedAtExpression([
                        'blog_page_lifetime.last_viewed_at',
                        'post_page_lifetime.last_viewed_at',
                        'blog_markdown_lifetime.last_seen_at',
                        'post_markdown_lifetime.last_seen_at',
                    ]) . ' as last_viewed_at',
                );
        } else {
            $query
                ->selectRaw('NULL as views')
                ->selectRaw('NULL as unique_views')
                ->selectRaw('NULL as post_views')
                ->selectRaw('NULL as unique_post_views')
                ->selectRaw('NULL as markdown_views')
                ->selectRaw(
                    $this->latestViewedAtExpression([
                        'blog_page_lifetime.last_viewed_at',
                        'post_page_lifetime.last_viewed_at',
                        'blog_markdown_lifetime.last_seen_at',
                        'post_markdown_lifetime.last_seen_at',
                    ]) . ' as last_viewed_at',
                );
        }

        return $query;
    }

    private function getBlogMorphClass(): string
    {
        return $this->blogMorphClass ??= (new Blog)->getMorphClass();
    }

    private function getPostMorphClass(): string
    {
        return $this->postMorphClass ??= (new Post)->getMorphClass();
    }

    private function buildPageViewTotalsSubquery(
        string $morphClass,
        string $countAlias,
        string $uniqueCountAlias,
    ): QueryBuilder {
        $uniqueViewerKeySql = $this->uniqueViewerKeyBuilder->build('page_views');

        return DB::table('page_views')
            ->select('viewable_id as blog_id')
            ->selectRaw("COUNT(*) as $countAlias")
            ->selectRaw("COUNT(DISTINCT ($uniqueViewerKeySql)) as $uniqueCountAlias")
            ->selectRaw('MAX(created_at) as last_viewed_at')
            ->where('viewable_type', $morphClass)
            ->groupBy('viewable_id');
    }

    private function buildPostPageViewTotalsSubquery(string $postClass): QueryBuilder
    {
        $uniqueViewerKeySql = $this->uniqueViewerKeyBuilder->build('page_views');

        return DB::table('page_views')
            ->join('posts', 'posts.id', '=', 'page_views.viewable_id')
            ->select('posts.blog_id')
            ->selectRaw('COUNT(page_views.id) as total_post_views')
            ->selectRaw("COUNT(DISTINCT ($uniqueViewerKeySql)) as total_unique_post_views")
            ->selectRaw('MAX(page_views.created_at) as last_viewed_at')
            ->where('page_views.viewable_type', $postClass)
            ->groupBy('posts.blog_id');
    }

    private function buildCounterTotalsSubquery(string $table, string $morphClass, string $columnAlias): QueryBuilder
    {
        return DB::table($table)
            ->select('viewable_id as blog_id')
            ->selectRaw("SUM(hits) as $columnAlias")
            ->selectRaw('MAX(last_seen_at) as last_seen_at')
            ->where('viewable_type', $morphClass)
            ->groupBy('viewable_id');
    }

    private function buildPostCounterTotalsSubquery(string $table, string $postClass, string $columnAlias): QueryBuilder
    {
        return DB::table($table)
            ->join('posts', 'posts.id', '=', $table . '.viewable_id')
            ->select('posts.blog_id')
            ->selectRaw("SUM($table.hits) as $columnAlias")
            ->selectRaw("MAX($table.last_seen_at) as last_seen_at")
            ->where($table . '.viewable_type', $postClass)
            ->groupBy('posts.blog_id');
    }

    private function buildEventTotalsSubquery(
        string $table,
        string $morphClass,
        string $columnAlias,
        ?DateTimeInterface $from,
        ?DateTimeInterface $to,
        bool $distinctViewers = false,
    ): QueryBuilder {
        $countExpression = $distinctViewers
            ? 'COUNT(DISTINCT viewer_key_hash)'
            : 'COUNT(*)';

        return DB::table($table)
            ->select('viewable_id as blog_id')
            ->selectRaw("$countExpression as $columnAlias")
            ->selectRaw('MAX(created_at) as last_viewed_at')
            ->where('viewable_type', $morphClass)
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('viewable_id');
    }

    private function buildPostPagePeriodSubquery(
        string $postClass,
        ?DateTimeInterface $from,
        ?DateTimeInterface $to,
    ): QueryBuilder {
        $postPeriod = DB::table('page_view_events')
            ->select('viewable_id')
            ->selectRaw('COUNT(DISTINCT viewer_key_hash) as post_views')
            ->selectRaw('MAX(created_at) as last_viewed_at')
            ->where('viewable_type', $postClass)
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('viewable_id');

        return DB::query()
            ->fromSub($postPeriod, 'post_period')
            ->join('posts', 'posts.id', '=', 'post_period.viewable_id')
            ->select('posts.blog_id')
            ->selectRaw('SUM(post_period.post_views) as post_views')
            ->selectRaw('MAX(post_period.last_viewed_at) as last_viewed_at')
            ->groupBy('posts.blog_id');
    }

    private function buildPostUniquePeriodSubquery(
        string $postClass,
        ?DateTimeInterface $from,
        ?DateTimeInterface $to,
    ): QueryBuilder {
        return DB::table('page_view_events')
            ->join('posts', 'posts.id', '=', 'page_view_events.viewable_id')
            ->select('posts.blog_id')
            ->selectRaw('COUNT(DISTINCT page_view_events.viewer_key_hash) as unique_post_views')
            ->where('page_view_events.viewable_type', $postClass)
            ->whereBetween('page_view_events.created_at', [$from, $to])
            ->groupBy('posts.blog_id');
    }

    private function buildPostEventPeriodSubquery(
        string $table,
        string $postClass,
        string $columnAlias,
        ?DateTimeInterface $from,
        ?DateTimeInterface $to,
    ): QueryBuilder {
        return DB::table($table)
            ->join('posts', 'posts.id', '=', $table . '.viewable_id')
            ->select('posts.blog_id')
            ->selectRaw("COUNT(*) as $columnAlias")
            ->selectRaw("MAX($table.created_at) as last_viewed_at")
            ->where($table . '.viewable_type', $postClass)
            ->whereBetween($table . '.created_at', [$from, $to])
            ->groupBy('posts.blog_id');
    }

    /** @param  list<string>  $columns */
    private function latestViewedAtExpression(array $columns): string
    {
        $latest = array_shift($columns);

        foreach ($columns as $column) {
            $latest = "CASE WHEN $latest IS NULL THEN $column " .
                "WHEN $column IS NULL THEN $latest " .
                "WHEN $column > $latest THEN $column ELSE $latest END";
        }

        return $latest;
    }

    private function applySort(Builder $query, StatsSort $sort, bool $periodAvailable): void
    {
        $viewsColumn = $periodAvailable ? 'views' : 'total_views';

        match ($sort) {
            StatsSort::ViewsAsc => $query->orderBy($viewsColumn, 'asc'),
            StatsSort::NameAsc => $query->orderBy('blogs.name', 'asc'),
            StatsSort::NameDesc => $query->orderBy('blogs.name', 'desc'),
            StatsSort::LastViewedAsc => $query->orderBy('last_viewed_at', 'asc'),
            StatsSort::LastViewedDesc => $query->orderBy('last_viewed_at', 'desc'),
            default => $query->orderBy($viewsColumn, 'desc'),
        };
    }

    private function applyLimit(Builder $query, ?int $limit): void
    {
        if ($limit !== null) {
            $query->limit(max(1, $limit));
        }
    }
}
