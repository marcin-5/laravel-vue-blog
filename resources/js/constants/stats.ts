export const STATS_RANGE_OPTIONS = [
    { value: 'today', labelKey: 'stats.filter_options.today' },
    { value: 'week', labelKey: 'stats.filter_options.week' },
    { value: 'month', labelKey: 'stats.filter_options.month' },
    { value: 'half_year', labelKey: 'stats.filter_options.half_year' },
    { value: 'year', labelKey: 'stats.filter_options.year' },
    { value: 'lifetime', labelKey: 'stats.filter_options.lifetime' },
] as const;

export const STATS_ROW_COUNT_OPTIONS = [5, 10, 20] as const;

export const STATS_GROUP_BY_OPTIONS = [
    { value: 'visitor_id', labelKey: 'stats.filter_options.visitor_id' },
    { value: 'fingerprint', labelKey: 'stats.filter_options.fingerprint' },
] as const;

export const BLOG_SORT_OPTIONS = [
    { value: 'views_desc', label: 'Views ↓' },
    { value: 'views_asc', label: 'Views ↑' },
    { value: 'name_asc', label: 'Name A→Z' },
    { value: 'name_desc', label: 'Name Z→A' },
    { value: 'last_viewed_desc', label: 'Last viewed ↓' },
    { value: 'last_viewed_asc', label: 'Last viewed ↑' },
] as const;

export const POST_SORT_OPTIONS = [
    { value: 'views_desc', label: 'Views ↓' },
    { value: 'views_asc', label: 'Views ↑' },
    { value: 'title_asc', label: 'Title A→Z' },
    { value: 'title_desc', label: 'Title Z→A' },
    { value: 'last_viewed_desc', label: 'Last viewed ↓' },
    { value: 'last_viewed_asc', label: 'Last viewed ↑' },
] as const;

export const VISITOR_SORT_OPTIONS = [
    { value: 'views_desc', label: 'Post views ↓' },
    { value: 'views_asc', label: 'Post views ↑' },
    { value: 'last_seen_desc', label: 'Last seen ↓' },
    { value: 'last_seen_asc', label: 'Last seen ↑' },
    { value: 'name_asc', label: 'Name A→Z' },
    { value: 'name_desc', label: 'Name Z→A' },
] as const;

export const SPECIAL_VISITOR_SORT_OPTIONS = [
    { value: 'views_desc', label: 'Post views ↓' },
    { value: 'views_asc', label: 'Post views ↑' },
    { value: 'last_seen_desc', label: 'Last seen ↓' },
    { value: 'last_seen_asc', label: 'Last seen ↑' },
    { value: 'name_asc', label: 'Name A→Z' },
    { value: 'name_desc', label: 'Name Z→A' },
] as const;
