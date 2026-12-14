import StatsPage from '@/components/app/stats/StatsPage.vue';
import { getStatsScreenEntryHref, getStatsScreenStorageKey } from '@/composables/app/stats/useStatsPage';
import { index as adminStatsIndex } from '@/routes/admin/stats';
import type { FilterState, StatsPageProps, StatsScreen } from '@/types/stats';
import { mount, type VueWrapper } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, nextTick } from 'vue';

const { routerGet, routerReload, routerReplace } = vi.hoisted(() => ({
    routerGet: vi.fn(),
    routerReload: vi.fn(),
    routerReplace: vi.fn(),
}));

vi.mock('@inertiajs/vue3', () => ({
    router: {
        get: routerGet,
        reload: routerReload,
        replace: routerReplace,
    },
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

const filterState: FilterState = {
    range: 'week',
    sort: 'views_desc',
    size: 5,
    blogger_id: null,
    blog_id: null,
    group_by: 'visitor_id',
    visitor_type: 'all',
};

const createSectionStub = (name: string) =>
    defineComponent({
        name: `${name}Stub`,
        props: ['data', 'filterConfig', 'showBloggerColumn', 'modelValue'],
        emits: ['update:modelValue'],
        setup() {
            return () => h('div', { 'data-test': name });
        },
    });

const BlogStatsStub = createSectionStub('blog-stats');
const PostStatsStub = createSectionStub('post-stats');
const AudienceStatsStub = createSectionStub('audience-stats');
const SpecialAudienceStatsStub = createSectionStub('special-audience-stats');
const RecentReferrersStub = createSectionStub('recent-referrers');

const SelectStub = defineComponent({
    props: ['modelValue', 'disabled'],
    emits: ['update:modelValue'],
    setup(props, { emit }) {
        return () =>
            h('div', { 'data-test': 'screen-selector', 'aria-busy': props.disabled }, [
                h(
                    'button',
                    {
                        'data-test': 'select-blog-posts',
                        disabled: props.disabled,
                        onClick: () => emit('update:modelValue', 'blog-posts'),
                    },
                    'Blogs and posts',
                ),
                h(
                    'button',
                    {
                        'data-test': 'select-audience',
                        disabled: props.disabled,
                        onClick: () => emit('update:modelValue', 'audience'),
                    },
                    'Audience',
                ),
            ]);
    },
});

const pageProps: StatsPageProps = {
    config: {
        route: adminStatsIndex,
        storageKeyPrefix: 'admin.stats.index',
        showBloggerFilter: true,
        showBloggerColumn: true,
    },
    initialScreen: 'blog-posts',
    loadedScreens: {
        'blog-posts': true,
        audience: false,
    },
    filters: {
        blog: { ...filterState },
        post: { ...filterState },
        visitor: { ...filterState },
        specialVisitor: { ...filterState },
    },
    data: {
        blogs: [
            {
                blog_id: 1,
                name: 'Main blog',
                owner_id: 1,
                owner_name: 'Admin',
                views: 1,
                unique_views: 1,
                post_views: 1,
                unique_post_views: 1,
                markdown_views: 1,
            },
        ],
        posts: [],
        visitorsFromPage: [],
        visitorsFromSpecial: [],
    },
    options: {
        blogOptions: [],
    },
};

const mountedWrappers: VueWrapper[] = [];

function mountStatsPage(props: StatsPageProps = pageProps): VueWrapper {
    const wrapper = mount(StatsPage, {
        props,
        global: {
            stubs: {
                BlogStats: BlogStatsStub,
                PostStats: PostStatsStub,
                AudienceStats: AudienceStatsStub,
                SpecialAudienceStats: SpecialAudienceStatsStub,
                RecentReferrers: RecentReferrersStub,
                Select: SelectStub,
            },
        },
    });
    mountedWrappers.push(wrapper);

    return wrapper;
}

function lastVisitOptions(): { onSuccess?: () => void; onFinish?: () => void } {
    return routerGet.mock.calls.at(-1)?.[2] as { onSuccess?: () => void; onFinish?: () => void };
}

function lastReloadOptions(): { only?: string[]; onFinish?: () => void } {
    return routerReload.mock.calls.at(-1)?.[0] as { only?: string[]; onFinish?: () => void };
}

async function loadScreenProps(wrapper: VueWrapper, screen: StatsScreen): Promise<void> {
    const loadedScreens = { 'blog-posts': true, audience: true };

    await wrapper.setProps({
        ...pageProps,
        initialScreen: screen,
        loadedScreens,
        data: {
            ...pageProps.data,
            visitorsFromPage: [{ visitor_label: 'Visitor' }],
            visitorsFromSpecial: [{ visitor_label: 'Bot' }],
        },
    });

    lastVisitOptions().onSuccess?.();
    await nextTick();
    lastVisitOptions().onFinish?.();
    await nextTick();
}

describe('StatsPage', () => {
    beforeEach(() => {
        window.localStorage.clear();
        window.history.replaceState({}, '', '/');
        routerGet.mockClear();
        routerReload.mockClear();
        routerReplace.mockClear();
    });

    afterEach(() => {
        mountedWrappers.splice(0).forEach((wrapper) => wrapper.unmount());
    });

    it('renders blog and post stats immediately without an extra request', () => {
        const wrapper = mountStatsPage();

        expect(wrapper.find('[data-test="blog-stats"]').exists()).toBe(true);
        expect(wrapper.find('[data-test="post-stats"]').exists()).toBe(true);
        expect(wrapper.find('[data-test="audience-stats"]').exists()).toBe(false);
        expect(routerGet).not.toHaveBeenCalled();
        expect(wrapper.findComponent(BlogStatsStub).props('data')).toEqual(pageProps.data.blogs);
        expect(wrapper.findComponent(BlogStatsStub).props('filterConfig')).toMatchObject({ showBlogFilter: false });
    });

    it('refreshes only the blog and post stats and exposes the loading state', async () => {
        const wrapper = mountStatsPage();
        const refreshButton = wrapper.find('[data-test="refresh-stats"]');

        await refreshButton.trigger('click');

        expect(routerReload).toHaveBeenCalledOnce();
        expect(lastReloadOptions().only).toEqual(['blogPostStats']);
        expect(refreshButton.attributes('disabled')).toBeDefined();

        lastReloadOptions().onFinish?.();
        await nextTick();

        expect(refreshButton.attributes('disabled')).toBeUndefined();
    });

    it('refreshes only audience stats when the audience screen is active', async () => {
        const wrapper = mountStatsPage({
            ...pageProps,
            initialScreen: 'audience',
            loadedScreens: { 'blog-posts': false, audience: true },
        });

        await wrapper.find('[data-test="refresh-stats"]').trigger('click');

        expect(routerReload).toHaveBeenCalledOnce();
        expect(lastReloadOptions().only).toEqual(['audienceStats']);
    });

    it('keeps the current screen visible while loading the selected screen, then switches', async () => {
        const wrapper = mountStatsPage();
        const selector = wrapper.find('[data-test="select-audience"]');

        await selector.trigger('click');

        expect(routerGet).toHaveBeenCalledOnce();
        expect(routerGet.mock.calls[0]?.[2]).toMatchObject({
            only: ['audienceStats'],
            preserveState: true,
            preserveScroll: true,
        });
        expect(wrapper.find('[data-test="blog-stats"]').exists()).toBe(true);
        expect(wrapper.find('[data-test="audience-stats"]').exists()).toBe(false);
        expect(selector.attributes('disabled')).toBeDefined();
        expect(wrapper.find('[data-test="screen-selector"]').attributes('aria-busy')).toBe('true');
        expect(wrapper.find('[role="status"]').text()).toBe('stats.screens.loading');
        expect(window.localStorage.getItem(getStatsScreenStorageKey('admin.stats.index'))).toBe('audience');

        await loadScreenProps(wrapper, 'audience');

        expect(wrapper.find('[data-test="blog-stats"]').exists()).toBe(false);
        expect(wrapper.find('[data-test="audience-stats"]').exists()).toBe(true);
        expect(wrapper.find('[data-test="special-audience-stats"]').exists()).toBe(true);
        expect(wrapper.findComponent(AudienceStatsStub).props('data')).toEqual([{ visitor_label: 'Visitor' }]);
        expect(wrapper.find('[data-test="select-audience"]').attributes('disabled')).toBeUndefined();
        expect(wrapper.find('[data-test="screen-selector"]').attributes('aria-busy')).toBe('false');
    });

    it('restores a saved audience screen through a partial request without blanking the default view', async () => {
        window.localStorage.setItem(getStatsScreenStorageKey('admin.stats.index'), 'audience');

        const wrapper = mountStatsPage();

        expect(routerGet).toHaveBeenCalledOnce();
        expect(routerGet.mock.calls[0]?.[2]).toMatchObject({ only: ['audienceStats'], preserveState: true });
        expect(wrapper.find('[data-test="blog-stats"]').exists()).toBe(true);
        expect(wrapper.find('[data-test="audience-stats"]').exists()).toBe(false);

        await loadScreenProps(wrapper, 'audience');

        expect(wrapper.find('[data-test="audience-stats"]').exists()).toBe(true);
    });

    it('passes recent referrers to the audience screen only when enabled by page configuration', () => {
        const recentReferrers = [{ origin: 'https://source.example', visited_at: '2025-01-02T03:04:05.000000Z' }];
        const wrapper = mountStatsPage({
            ...pageProps,
            config: { ...pageProps.config, showRecentReferrers: true },
            initialScreen: 'audience',
            loadedScreens: { 'blog-posts': false, audience: true },
            data: { ...pageProps.data, recentReferrers },
        });

        expect(wrapper.find('[data-test="recent-referrers"]').exists()).toBe(true);
        expect(wrapper.findComponent(RecentReferrersStub).props('data')).toEqual(recentReferrers);

        const bloggerWrapper = mountStatsPage({
            ...pageProps,
            config: { ...pageProps.config, showRecentReferrers: false },
            initialScreen: 'audience',
            loadedScreens: { 'blog-posts': false, audience: true },
            data: { ...pageProps.data, recentReferrers },
        });

        expect(bloggerWrapper.find('[data-test="recent-referrers"]').exists()).toBe(false);
    });

    it('cleans the one-time screen query and renders the screen supplied by the initial response', () => {
        window.history.replaceState({}, '', '/admin/stats?screen=audience&range=week#summary');
        const wrapper = mountStatsPage({
            ...pageProps,
            initialScreen: 'audience',
            loadedScreens: { 'blog-posts': false, audience: true },
        });

        expect(routerReplace).toHaveBeenCalledWith({ url: '/admin/stats?range=week#summary' });
        expect(routerGet).not.toHaveBeenCalled();
        expect(wrapper.find('[data-test="audience-stats"]').exists()).toBe(true);
        expect(window.localStorage.getItem(getStatsScreenStorageKey('admin.stats.index'))).toBe('audience');
    });

    it('includes the stored screen only on the matching role-specific sidebar link', () => {
        window.localStorage.setItem(getStatsScreenStorageKey('admin.stats.index'), 'audience');
        window.localStorage.setItem(getStatsScreenStorageKey('blogger.stats.index'), 'blog-posts');

        expect(getStatsScreenEntryHref('/admin/stats', 'admin.stats.index')).toBe('/admin/stats?screen=audience');
        expect(getStatsScreenEntryHref('/blogger/stats', 'blogger.stats.index')).toBe('/blogger/stats');
    });

    it('falls back to the default screen when the stored selection is invalid', () => {
        window.localStorage.setItem(getStatsScreenStorageKey('admin.stats.index'), 'unknown');

        const wrapper = mountStatsPage();

        expect(wrapper.find('[data-test="blog-stats"]').exists()).toBe(true);
        expect(routerGet).not.toHaveBeenCalled();
    });

    it('keeps the blog filter state after switching away and back', async () => {
        const wrapper = mountStatsPage();
        const updatedBlogState = { ...filterState, size: 20 };

        wrapper.findComponent(BlogStatsStub).vm.$emit('update:modelValue', updatedBlogState);
        await nextTick();
        routerGet.mockClear();

        await wrapper.find('[data-test="select-audience"]').trigger('click');
        await loadScreenProps(wrapper, 'audience');
        await wrapper.find('[data-test="select-blog-posts"]').trigger('click');
        lastVisitOptions().onSuccess?.();
        await nextTick();
        lastVisitOptions().onFinish?.();
        await nextTick();

        expect(wrapper.findComponent(BlogStatsStub).props('modelValue')).toEqual(updatedBlogState);
        expect(routerGet).toHaveBeenCalledTimes(2);
    });
});
