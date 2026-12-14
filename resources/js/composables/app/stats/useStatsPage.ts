import { buildStatsQuery, useStatsFilters } from '@/composables/app/stats/useStatsFilters';
import { BLOG_SORT_OPTIONS, POST_SORT_OPTIONS, SPECIAL_VISITOR_SORT_OPTIONS, VISITOR_SORT_OPTIONS } from '@/constants/stats';
import type { StatsFilterConfig, StatsPageProps, StatsScreen } from '@/types/stats';
import { router } from '@inertiajs/vue3';
import { computed, onMounted, readonly, shallowRef } from 'vue';
import { useI18n } from 'vue-i18n';

export function getStatsScreenStorageKey(storageKeyPrefix: string): string {
    return `stats_screen_${storageKeyPrefix}`;
}

export function getSavedStatsScreen(storageKeyPrefix: string): StatsScreen | null {
    if (typeof window === 'undefined') {
        return null;
    }

    try {
        const savedScreen = window.localStorage.getItem(getStatsScreenStorageKey(storageKeyPrefix));

        return savedScreen === 'audience' || savedScreen === 'blog-posts' ? savedScreen : null;
    } catch {
        return null;
    }
}

export function getStatsScreenEntryHref(href: string, storageKeyPrefix: string): string {
    if (getSavedStatsScreen(storageKeyPrefix) !== 'audience' || typeof window === 'undefined') {
        return href;
    }

    const url = new URL(href, window.location.origin);
    url.searchParams.set('screen', 'audience');

    return `${url.pathname}${url.search}${url.hash}`;
}

export function useStatsPage(props: Readonly<StatsPageProps>) {
    const { t } = useI18n();
    const serverFilters = {
        blog: props.filters.blog,
        post: props.filters.post,
        visitor: props.filters.visitor ?? props.filters.blog,
        specialVisitor: props.filters.specialVisitor ?? props.filters.visitor ?? props.filters.blog,
    };

    const filterStates = useStatsFilters(serverFilters, {
        route: props.config.route,
        storageKeyPrefix: props.config.storageKeyPrefix,
        showBloggerFilter: props.config.showBloggerFilter,
        skipInitialApply: true,
    });
    const { blogState, postState, visitorState, specialVisitorState } = filterStates;
    const activeScreen = shallowRef<StatsScreen>(props.initialScreen);
    const isLoadingScreen = shallowRef(false);

    function saveStatsScreen(screen: StatsScreen): void {
        if (typeof window === 'undefined') {
            return;
        }

        try {
            window.localStorage.setItem(getStatsScreenStorageKey(props.config.storageKeyPrefix), screen);
        } catch {
            return;
        }
    }

    function hasFilterChanges(screen: StatsScreen): boolean {
        if (screen === 'blog-posts') {
            return (
                JSON.stringify(blogState.value) !== JSON.stringify(serverFilters.blog) ||
                JSON.stringify(postState.value) !== JSON.stringify(serverFilters.post)
            );
        }

        return (
            JSON.stringify(visitorState.value) !== JSON.stringify(serverFilters.visitor) ||
            JSON.stringify(specialVisitorState.value) !== JSON.stringify(serverFilters.specialVisitor)
        );
    }

    function loadStatsScreen(screen: StatsScreen): void {
        if (isLoadingScreen.value) {
            return;
        }

        isLoadingScreen.value = true;

        router.get(
            props.config.route().url,
            buildStatsQuery(
                {
                    blog: blogState.value,
                    post: postState.value,
                    visitor: visitorState.value,
                    specialVisitor: specialVisitorState.value,
                },
                props.config.showBloggerFilter,
            ),
            {
                only: [screen === 'audience' ? 'audienceStats' : 'blogPostStats'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onSuccess: () => {
                    if (props.loadedScreens[screen]) {
                        activeScreen.value = screen;
                    }
                },
                onFinish: () => {
                    if (activeScreen.value !== screen) {
                        saveStatsScreen(activeScreen.value);
                    }

                    isLoadingScreen.value = false;
                },
            },
        );
    }

    function selectStatsScreen(screen: StatsScreen): void {
        if (screen === activeScreen.value || isLoadingScreen.value) {
            return;
        }

        saveStatsScreen(screen);
        loadStatsScreen(screen);
    }

    function refreshStatsScreen(): void {
        if (isLoadingScreen.value) {
            return;
        }

        isLoadingScreen.value = true;

        router.reload({
            only: [activeScreen.value === 'audience' ? 'audienceStats' : 'blogPostStats'],
            onFinish: () => {
                isLoadingScreen.value = false;
            },
        });
    }

    function restoreStatsScreen(): void {
        const currentUrl = new URL(window.location.href);
        const hasScreenParameter = currentUrl.searchParams.has('screen');
        const requestedScreen = currentUrl.searchParams.get('screen');

        if (hasScreenParameter) {
            currentUrl.searchParams.delete('screen');
            router.replace({ url: `${currentUrl.pathname}${currentUrl.search}${currentUrl.hash}` });
        }

        const screen = hasScreenParameter
            ? requestedScreen === 'audience'
                ? 'audience'
                : 'blog-posts'
            : (getSavedStatsScreen(props.config.storageKeyPrefix) ?? props.initialScreen);

        if (hasScreenParameter && requestedScreen === 'audience') {
            saveStatsScreen(screen);
        }

        if (props.loadedScreens[screen]) {
            activeScreen.value = screen;
        }

        if (!props.loadedScreens[screen] || hasFilterChanges(screen)) {
            loadStatsScreen(screen);
        }
    }

    onMounted(restoreStatsScreen);

    const getEffectiveBlogFilterLabel = (selectedBloggerId?: number | null): string => {
        if (props.config.blogFilterLabel) {
            return props.config.blogFilterLabel;
        }

        if (props.config.showBloggerFilter) {
            return selectedBloggerId ? t('stats.filters.all_my_blogs') : t('stats.filters.all_blogs');
        }

        return t('stats.filters.all_my_blogs');
    };

    const blogFilterLabel = computed(() => getEffectiveBlogFilterLabel(filterStates.blogState.value.blogger_id));
    const postBlogFilterLabel = computed(() => getEffectiveBlogFilterLabel(filterStates.postState.value.blogger_id));
    const visitorBlogFilterLabel = computed(() => getEffectiveBlogFilterLabel(filterStates.visitorState.value.blogger_id));
    const specialVisitorBlogFilterLabel = computed(() => getEffectiveBlogFilterLabel(filterStates.specialVisitorState.value.blogger_id));

    const blogOptions = computed(() => props.options.blogOptions);
    const postBlogOptions = computed(() => props.options.postBlogOptions ?? props.options.blogOptions);
    const visitorBlogOptions = computed(() => props.options.visitorBlogOptions ?? props.options.blogOptions);

    const blogFilterConfig = computed<StatsFilterConfig>(() => ({
        bloggers: props.options.bloggers,
        blogOptions: blogOptions.value,
        showBloggerFilter: props.config.showBloggerFilter,
        showBlogFilter: false,
        blogFilterLabel: blogFilterLabel.value,
        sortOptions: BLOG_SORT_OPTIONS,
    }));

    const postFilterConfig = computed<StatsFilterConfig>(() => ({
        bloggers: props.options.bloggers,
        blogOptions: postBlogOptions.value,
        showBloggerFilter: props.config.showBloggerFilter,
        blogFilterLabel: postBlogFilterLabel.value,
        sortOptions: POST_SORT_OPTIONS,
    }));

    const visitorFilterConfig = computed<StatsFilterConfig>(() => ({
        blogOptions: visitorBlogOptions.value,
        blogFilterLabel: visitorBlogFilterLabel.value,
        showBlogFilter: true,
        showGroupByFilter: true,
        sortOptions: VISITOR_SORT_OPTIONS,
    }));

    const specialVisitorFilterConfig = computed<StatsFilterConfig>(() => ({
        blogOptions: visitorBlogOptions.value,
        blogFilterLabel: specialVisitorBlogFilterLabel.value,
        showBlogFilter: true,
        showRangeFilter: false,
        showVisitorTypeFilter: true,
        sortOptions: SPECIAL_VISITOR_SORT_OPTIONS,
    }));

    return {
        ...filterStates,
        activeScreen: readonly(activeScreen),
        isLoadingScreen: readonly(isLoadingScreen),
        selectStatsScreen,
        refreshStatsScreen,
        blogOptions,
        postBlogOptions,
        visitorBlogOptions,
        blogFilterLabel,
        postBlogFilterLabel,
        visitorBlogFilterLabel,
        specialVisitorBlogFilterLabel,
        blogFilterConfig,
        postFilterConfig,
        visitorFilterConfig,
        specialVisitorFilterConfig,
    };
}
