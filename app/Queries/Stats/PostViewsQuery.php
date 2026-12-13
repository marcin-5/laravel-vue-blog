<?php

declare(strict_types=1);

namespace App\Queries\Stats;

use App\DataTransferObjects\Stats\PostStatsRow;
use App\DataTransferObjects\Stats\StatsCriteria;
use App\Enums\StatsSort;
use App\Models\Post;
use App\Services\Stats\UniqueViewerKeyBuilder;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PostViewsQuery
{
    private ?string $postMorphClass = null;

    public function __construct(
        private readonly UniqueViewerKeyBuilder $uniqueViewerKeyBuilder,
    ) {}

    /**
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
    public function handle(StatsCriteria $criteria): Collection
    {
        $bounds = $criteria->range->bounds();
        $from = $bounds[0] ?? null;
        $to = $bounds[1] ?? null;
        $isLifetime = $bounds === null;
        $periodAvailable = $isLifetime || ($from !== null && $this->isPeriodAvailable($from));

        $query = $this
            ->buildQuery($from, $to, $periodAvailable, $isLifetime)
            ->when($criteria->blogId, fn(Builder $q) => $q->where('posts.blog_id', $criteria->blogId))
            ->when($criteria->bloggerId, function (Builder $q) use ($criteria) {
                $q
                    ->join('blogs', 'blogs.id', '=', 'posts.blog_id')
                    ->where('blogs.user_id', $criteria->bloggerId);
            });

        $this->applySort($query, $criteria->sort, $periodAvailable && !$isLifetime);
        $this->applyLimit($query, $criteria->limit);

        return $query->get()->map(fn(object $row) => PostStatsRow::fromRow($row)->toArray());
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
        $postClass = $this->getPostMorphClass();
        $pageViewTotals = $this->buildPageViewTotalsSubquery($postClass);
        $anonymousTotals = $this->buildCounterTotalsSubquery('anonymous_views', 'total_anonymous_views', $postClass);
        $botTotals = $this->buildCounterTotalsSubquery('bot_views', 'total_bot_views', $postClass);
        $markdownTotals = $this->buildCounterTotalsSubquery('markdown_views', 'total_markdown_views', $postClass);

        $query = Post::query()
            ->select('posts.id as post_id', 'posts.title')
            ->leftJoinSub($pageViewTotals, 'page_lifetime', 'page_lifetime.viewable_id', '=', 'posts.id')
            ->leftJoinSub($anonymousTotals, 'anonymous_lifetime', 'anonymous_lifetime.viewable_id', '=', 'posts.id')
            ->leftJoinSub($botTotals, 'bot_lifetime', 'bot_lifetime.viewable_id', '=', 'posts.id')
            ->leftJoinSub($markdownTotals, 'markdown_lifetime', 'markdown_lifetime.viewable_id', '=', 'posts.id')
            ->selectRaw('COALESCE(page_lifetime.total_views, 0) as total_views')
            ->selectRaw('COALESCE(page_lifetime.total_unique_views, 0) as total_unique_views')
            ->selectRaw('COALESCE(anonymous_lifetime.total_anonymous_views, 0) as total_anonymous_views')
            ->selectRaw('COALESCE(bot_lifetime.total_bot_views, 0) as total_bot_views')
            ->selectRaw('COALESCE(markdown_lifetime.total_markdown_views, 0) as total_markdown_views');

        if ($periodAvailable && !$isLifetime) {
            $pagePeriod = $this->buildEventTotalsSubquery('page_view_events', 'views', $postClass, $from, $to, true);
            $anonymousPeriod = $this->buildEventTotalsSubquery(
                'anonymous_view_events',
                'anonymous_views',
                $postClass,
                $from,
                $to,
            );
            $botPeriod = $this->buildEventTotalsSubquery('bot_view_events', 'bot_views', $postClass, $from, $to);
            $markdownPeriod = $this->buildEventTotalsSubquery(
                'markdown_view_events',
                'markdown_views',
                $postClass,
                $from,
                $to,
            );

            $query
                ->leftJoinSub($pagePeriod, 'page_period', 'page_period.viewable_id', '=', 'posts.id')
                ->leftJoinSub($anonymousPeriod, 'anonymous_period', 'anonymous_period.viewable_id', '=', 'posts.id')
                ->leftJoinSub($botPeriod, 'bot_period', 'bot_period.viewable_id', '=', 'posts.id')
                ->leftJoinSub($markdownPeriod, 'markdown_period', 'markdown_period.viewable_id', '=', 'posts.id')
                ->selectRaw('COALESCE(page_period.views, 0) as views')
                ->selectRaw('COALESCE(page_period.views, 0) as unique_views')
                ->selectRaw('COALESCE(anonymous_period.anonymous_views, 0) as anonymous_views')
                ->selectRaw('COALESCE(bot_period.bot_views, 0) as bot_views')
                ->selectRaw('COALESCE(markdown_period.markdown_views, 0) as markdown_views')
                ->selectRaw(
                    $this->latestViewedAtExpression([
                        'page_period.last_viewed_at',
                        'anonymous_period.last_viewed_at',
                        'bot_period.last_viewed_at',
                        'markdown_period.last_viewed_at',
                    ]) . ' as last_viewed_at',
                )
                ->where(function (Builder $query): void {
                    $query
                        ->whereNotNull('page_period.viewable_id')
                        ->orWhereNotNull('anonymous_period.viewable_id')
                        ->orWhereNotNull('bot_period.viewable_id')
                        ->orWhereNotNull('markdown_period.viewable_id');
                });
        } elseif ($isLifetime) {
            $query
                ->selectRaw('COALESCE(page_lifetime.total_views, 0) as views')
                ->selectRaw('COALESCE(page_lifetime.total_unique_views, 0) as unique_views')
                ->selectRaw('COALESCE(anonymous_lifetime.total_anonymous_views, 0) as anonymous_views')
                ->selectRaw('COALESCE(bot_lifetime.total_bot_views, 0) as bot_views')
                ->selectRaw('COALESCE(markdown_lifetime.total_markdown_views, 0) as markdown_views')
                ->selectRaw(
                    $this->latestViewedAtExpression([
                        'page_lifetime.last_viewed_at',
                        'anonymous_lifetime.last_seen_at',
                        'bot_lifetime.last_seen_at',
                        'markdown_lifetime.last_seen_at',
                    ]) . ' as last_viewed_at',
                )
                ->where(function (Builder $query): void {
                    $query
                        ->whereNotNull('page_lifetime.viewable_id')
                        ->orWhereNotNull('anonymous_lifetime.viewable_id')
                        ->orWhereNotNull('bot_lifetime.viewable_id')
                        ->orWhereNotNull('markdown_lifetime.viewable_id');
                });
        } else {
            $query
                ->selectRaw('NULL as views')
                ->selectRaw('NULL as unique_views')
                ->selectRaw('NULL as anonymous_views')
                ->selectRaw('NULL as bot_views')
                ->selectRaw('NULL as markdown_views')
                ->selectRaw(
                    $this->latestViewedAtExpression([
                        'page_lifetime.last_viewed_at',
                        'anonymous_lifetime.last_seen_at',
                        'bot_lifetime.last_seen_at',
                        'markdown_lifetime.last_seen_at',
                    ]) . ' as last_viewed_at',
                )
                ->where(function (Builder $query): void {
                    $query
                        ->whereNotNull('page_lifetime.viewable_id')
                        ->orWhereNotNull('anonymous_lifetime.viewable_id')
                        ->orWhereNotNull('bot_lifetime.viewable_id')
                        ->orWhereNotNull('markdown_lifetime.viewable_id');
                });
        }

        return $query;
    }

    private function getPostMorphClass(): string
    {
        return $this->postMorphClass ??= (new Post)->getMorphClass();
    }

    private function buildPageViewTotalsSubquery(string $postClass): QueryBuilder
    {
        $uniqueViewerKeySql = $this->uniqueViewerKeyBuilder->build('page_views');

        return DB::table('page_views')
            ->select('viewable_id')
            ->selectRaw('COUNT(*) as total_views')
            ->selectRaw("COUNT(DISTINCT ($uniqueViewerKeySql)) as total_unique_views")
            ->selectRaw('MAX(created_at) as last_viewed_at')
            ->where('viewable_type', $postClass)
            ->groupBy('viewable_id');
    }

    private function buildCounterTotalsSubquery(string $table, string $columnAlias, string $postClass): QueryBuilder
    {
        return DB::table($table)
            ->select('viewable_id')
            ->selectRaw("SUM(hits) as $columnAlias")
            ->selectRaw('MAX(last_seen_at) as last_seen_at')
            ->where('viewable_type', $postClass)
            ->groupBy('viewable_id');
    }

    private function buildEventTotalsSubquery(
        string $table,
        string $columnAlias,
        string $postClass,
        ?DateTimeInterface $from,
        ?DateTimeInterface $to,
        bool $distinctViewers = false,
    ): QueryBuilder {
        $countExpression = $distinctViewers
            ? 'COUNT(DISTINCT viewer_key_hash)'
            : 'COUNT(*)';

        return DB::table($table)
            ->select('viewable_id')
            ->selectRaw("$countExpression as $columnAlias")
            ->selectRaw('MAX(created_at) as last_viewed_at')
            ->where('viewable_type', $postClass)
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('viewable_id');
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
            StatsSort::TitleAsc => $query->orderBy('posts.title', 'asc'),
            StatsSort::TitleDesc => $query->orderBy('posts.title', 'desc'),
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
