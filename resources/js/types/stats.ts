import type { index as adminStatsIndex } from '@/routes/admin/stats';
import type { index as bloggerStatsIndex } from '@/routes/blogger/stats';

export type StatsRange = App.Enums.StatsRange;
export type StatsSort = App.Enums.StatsSort;
export type StatsGroupBy = App.DataTransferObjects.Stats.StatsFilterData['group_by'];
export type StatsVisitorType = App.DataTransferObjects.Stats.StatsFilterData['visitor_type'];
export type StatsScreen = 'blog-posts' | 'audience';

export type StatsPageRoute = typeof adminStatsIndex | typeof bloggerStatsIndex;

export type SeoTitleIssue = App.DataTransferObjects.Dashboard.SeoTitleIssueData;

export interface StatsSortOption {
    readonly value: StatsSort;
    readonly label: string;
}

export interface StatsTableColumn<TRow extends object> {
    key: keyof TRow & string;
    label: string;
    visible?: boolean;
    hasInfo?: boolean;
    isDate?: boolean;
    secondaryKey?: keyof TRow & string;
    format?: (row: TRow) => string;
}

export type BlogRow = App.DataTransferObjects.Stats.BlogStatsRow;

export type PostRow = App.DataTransferObjects.Stats.PostStatsRow;

export type VisitorRow = App.DataTransferObjects.Stats.VisitorStatsRow;

export interface RecentReferrerRow {
    origin: string | null;
    visited_at: string;
}

export type UserOption = App.DataTransferObjects.Stats.StatsOptionData;
export type BlogOption = App.DataTransferObjects.Stats.StatsOptionData;

export type FontUsageEntry = App.DataTransferObjects.Dashboard.FontUsageData['fonts'][number];

export type FontUsageStats = App.DataTransferObjects.Dashboard.FontUsageData;

type BackendStatsFilter = App.DataTransferObjects.Stats.StatsFilterData;

export type FilterState = {
    range: BackendStatsFilter['range'];
    sort: BackendStatsFilter['sort'];
    size: number;
    blogger_id?: BackendStatsFilter['blogger_id'];
    blog_id?: BackendStatsFilter['blog_id'];
    group_by?: BackendStatsFilter['group_by'];
    visitor_type?: BackendStatsFilter['visitor_type'];
};

export interface StatsQuery extends Record<string, string | number | undefined> {
    range: StatsRange;
    sort: StatsSort;
    size: number;
    blogger_id?: number;
    blog_id?: number;
    posts_range: StatsRange;
    posts_sort: StatsSort;
    posts_size: number;
    posts_blogger_id?: number;
    posts_blog_id?: number;
    visitors_range: StatsRange;
    visitors_sort: StatsSort;
    visitors_size: number;
    visitors_group_by?: StatsGroupBy;
    visitors_type?: StatsVisitorType;
    visitors_blog_id?: number;
    special_visitors_range: StatsRange;
    special_visitors_sort: StatsSort;
    special_visitors_size: number;
    special_visitors_group_by?: StatsGroupBy;
    special_visitors_type?: StatsVisitorType;
    special_visitors_blog_id?: number;
}

export interface StatsFilterConfig {
    bloggers?: readonly UserOption[];
    blogOptions: readonly BlogOption[];
    showBloggerFilter?: boolean;
    showBlogFilter?: boolean;
    showGroupByFilter?: boolean;
    showVisitorTypeFilter?: boolean;
    showRangeFilter?: boolean;
    blogFilterLabel?: string;
    sortOptions: readonly StatsSortOption[];
}

export interface StatsPageFilters {
    blog: FilterState;
    post: FilterState;
    visitor?: FilterState;
    specialVisitor?: FilterState;
}

export interface StatsPageData {
    blogs: BlogRow[];
    posts: PostRow[];
    visitorsFromPage?: VisitorRow[];
    visitorsFromSpecial?: VisitorRow[];
    recentReferrers?: RecentReferrerRow[];
}

export interface StatsPageOptions {
    bloggers?: UserOption[];
    blogOptions: BlogOption[];
    postBlogOptions?: BlogOption[];
    visitorBlogOptions?: BlogOption[];
}

export interface StatsPageConfig {
    route: StatsPageRoute;
    storageKeyPrefix: string;
    showBloggerFilter?: boolean;
    showBloggerColumn?: boolean;
    showRecentReferrers?: boolean;
    blogFilterLabel?: string;
}

export interface StatsPageProps {
    filters: StatsPageFilters;
    data: StatsPageData;
    options: StatsPageOptions;
    config: StatsPageConfig;
    initialScreen: StatsScreen;
    loadedScreens: Record<StatsScreen, boolean>;
}

export interface BlogPostStatsInertiaProps {
    blogFilters: BackendStatsFilter;
    postFilters: BackendStatsFilter;
    blogs: BlogRow[];
    posts: PostRow[];
    bloggers?: UserOption[] | null;
    blogOptions: BlogOption[];
    postBlogOptions?: BlogOption[];
}

export interface AudienceStatsInertiaProps {
    visitorFilters: BackendStatsFilter;
    specialVisitorFilters: BackendStatsFilter;
    visitorsFromPage: VisitorRow[];
    visitorsFromSpecial: VisitorRow[];
    recentReferrers?: RecentReferrerRow[];
    bloggers?: UserOption[] | null;
    visitorBlogOptions?: BlogOption[];
}

export interface StatsPageInertiaProps {
    blogPostStats?: BlogPostStatsInertiaProps;
    audienceStats?: AudienceStatsInertiaProps;
}

const emptyStatsFilter: BackendStatsFilter = {
    range: 'week',
    sort: 'views_desc',
    size: 5,
    blogger_id: null,
    blog_id: null,
    group_by: 'visitor_id',
    visitor_type: 'all',
};

export function mapStatsPageProps(props: StatsPageInertiaProps, config: StatsPageConfig): StatsPageProps {
    const blogPostStats = props.blogPostStats;
    const audienceStats = props.audienceStats;

    return {
        config,
        initialScreen: audienceStats ? 'audience' : 'blog-posts',
        loadedScreens: {
            'blog-posts': blogPostStats !== undefined,
            audience: audienceStats !== undefined,
        },
        data: {
            blogs: blogPostStats?.blogs ?? [],
            posts: blogPostStats?.posts ?? [],
            visitorsFromPage: audienceStats?.visitorsFromPage,
            visitorsFromSpecial: audienceStats?.visitorsFromSpecial,
            recentReferrers: audienceStats?.recentReferrers,
        },
        filters: {
            blog: blogPostStats?.blogFilters ?? emptyStatsFilter,
            post: blogPostStats?.postFilters ?? emptyStatsFilter,
            visitor: audienceStats?.visitorFilters ?? emptyStatsFilter,
            specialVisitor: audienceStats?.specialVisitorFilters ?? emptyStatsFilter,
        },
        options: {
            bloggers: blogPostStats?.bloggers ?? audienceStats?.bloggers ?? undefined,
            blogOptions: blogPostStats?.blogOptions ?? [],
            postBlogOptions: blogPostStats?.postBlogOptions,
            visitorBlogOptions: audienceStats?.visitorBlogOptions,
        },
    };
}

export type BlogStats = App.DataTransferObjects.Dashboard.BlogStatsData;

export type PostTimelineEntry = App.DataTransferObjects.Dashboard.PostTimelineData;

export type PostPerformanceEntry = App.DataTransferObjects.Dashboard.PostPerformanceData;

export interface PostsStats {
    timeline: PostTimelineEntry[];
    performance: PostPerformanceEntry[];
}

export type UserAgentEntry = App.DataTransferObjects.Dashboard.UserAgentData;

export type UserAgentStats = App.DataTransferObjects.Dashboard.UserAgentStatsData;

export type BotViewEntry = App.DataTransferObjects.Dashboard.BotViewData;

export type BotStats = App.DataTransferObjects.Dashboard.BotStatsData;
