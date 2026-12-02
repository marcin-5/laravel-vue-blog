import type { index as adminStatsIndex } from '@/routes/admin/stats';
import type { index as bloggerStatsIndex } from '@/routes/blogger/stats';

export type StatsRange = App.Enums.StatsRange;
export type StatsSort = App.Enums.StatsSort;
export type StatsGroupBy = App.DataTransferObjects.Stats.StatsFilterData['group_by'];
export type StatsVisitorType = App.DataTransferObjects.Stats.StatsFilterData['visitor_type'];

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
}

export type BlogRow = App.DataTransferObjects.Stats.BlogStatsRow;

export type PostRow = App.DataTransferObjects.Stats.PostStatsRow;

export type VisitorRow = App.DataTransferObjects.Stats.VisitorStatsRow;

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
    blogFilterLabel?: string;
}

export interface StatsPageProps {
    filters: StatsPageFilters;
    data: StatsPageData;
    options: StatsPageOptions;
    config: StatsPageConfig;
}

export interface StatsPageInertiaProps {
    blogFilters: BackendStatsFilter;
    postFilters: BackendStatsFilter;
    visitorFilters: BackendStatsFilter;
    specialVisitorFilters: BackendStatsFilter;
    blogs: BlogRow[];
    posts: PostRow[];
    visitorsFromPage: VisitorRow[];
    visitorsFromSpecial: VisitorRow[];
    bloggers?: UserOption[] | null;
    blogOptions: BlogOption[];
    postBlogOptions?: BlogOption[];
    visitorBlogOptions?: BlogOption[];
}

export function mapStatsPageProps(props: StatsPageInertiaProps, config: StatsPageConfig): StatsPageProps {
    return {
        config,
        data: {
            blogs: props.blogs,
            posts: props.posts,
            visitorsFromPage: props.visitorsFromPage,
            visitorsFromSpecial: props.visitorsFromSpecial,
        },
        filters: {
            blog: props.blogFilters,
            post: props.postFilters,
            visitor: props.visitorFilters,
            specialVisitor: props.specialVisitorFilters,
        },
        options: {
            bloggers: props.bloggers ?? undefined,
            blogOptions: props.blogOptions,
            postBlogOptions: props.postBlogOptions,
            visitorBlogOptions: props.visitorBlogOptions,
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
