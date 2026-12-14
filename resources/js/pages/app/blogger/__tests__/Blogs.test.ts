import BlogListItem from '@/components/app/blogger/BlogListItem.vue';
import CreateSection from '@/components/app/blogger/CreateSection.vue';
import BlogList from '@/components/app/blogger/BlogList.vue';
import type { AdminBlog } from '@/types/blog.types';
import { create as createBlogRoute } from '@/routes/blogs';
import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import Blogs from '../Blogs.vue';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

vi.mock('@inertiajs/vue3', () => ({
    router: {
        visit: vi.fn(),
    },
}));

vi.mock('@/layouts/AppLayout.vue', () => ({
    default: { name: 'AppLayout', template: '<div><slot /></div>' },
}));

vi.mock('@/components/app/blogger/BlogListItem.vue', () => ({
    default: { name: 'BlogListItem', template: '<div>BlogListItem</div>' },
}));

vi.mock('@/components/app/blogger/CreateSection.vue', () => ({
    default: {
        name: 'CreateSection',
        props: ['canCreate', 'title', 'showCreate'],
        emits: ['update:showCreate'],
        template: '<button class="create-section" :disabled="!canCreate" @click="$emit(\'update:showCreate\', true)">{{ title }}</button>',
    },
}));
vi.mock('@/components/ui/button', () => ({
    Button: { name: 'Button', inheritAttrs: false, template: '<button v-bind="$attrs"><slot /></button>' },
}));

describe('Blogs.vue', () => {
    beforeEach(() => {
        vi.mocked(router.visit).mockReset();
    });
    const mockBlogs: AdminBlog[] = [
        {
            id: 1,
            user_id: 1,
            name: 'Blog 1',
            slug: 'blog-1',
            seo_title: null,
            seo_description: null,
            about_seo_description: null,
            contact_seo_description: null,
            description: null,
            motto: null,
            footer: null,
            about: null,
            is_published: true,
            allow_multiple_tag_filtering: false,
            locale: 'en',
            sidebar: null,
            page_size: null,
            creation_date: null,
            main_domain: null,
            created_at: null,
            categories: [],
            posts: [],
            theme: null,
            landing_page: null,
        },
        {
            id: 2,
            user_id: 1,
            name: 'Blog 2',
            slug: 'blog-2',
            seo_title: null,
            seo_description: null,
            about_seo_description: null,
            contact_seo_description: null,
            description: null,
            motto: null,
            footer: null,
            about: null,
            is_published: true,
            allow_multiple_tag_filtering: false,
            locale: 'en',
            sidebar: null,
            page_size: null,
            creation_date: null,
            main_domain: null,
            created_at: null,
            categories: [],
            posts: [],
            theme: null,
            landing_page: null,
        },
    ];
    it('composes the create navigation and blog list with page props', () => {
        const wrapper = mount(Blogs, {
            props: { blogs: mockBlogs, canCreate: true },
            global: { stubs: { Head: true } },
        });

        const panel = wrapper.findComponent({ name: 'BloggerManagementPanel' });

        expect(panel.exists()).toBe(true);
        expect(panel.props()).toMatchObject({ items: mockBlogs, canCreate: true });
        expect(wrapper.findComponent(CreateSection).props()).toMatchObject({ canCreate: true, showCreate: false });
        expect(wrapper.findComponent(BlogList).props()).toMatchObject({ blogs: mockBlogs, canCreate: true });
        expect(wrapper.findAllComponents(BlogListItem)).toHaveLength(mockBlogs.length);
    });

    it('navigates to the create route from the top-level create action', async () => {
        const wrapper = mount(Blogs, {
            props: { blogs: mockBlogs, canCreate: true },
            global: { stubs: { Head: true } },
        });

        await wrapper.find('.create-section').trigger('click');

        expect(router.visit).toHaveBeenCalledWith(createBlogRoute.url());
    });

    it('navigates to the create route from the empty-state CTA', async () => {
        const wrapper = mount(Blogs, {
            props: { blogs: [], canCreate: true },
            global: { stubs: { Head: true } },
        });

        await wrapper.findAll('button')[1].trigger('click');

        expect(router.visit).toHaveBeenCalledWith(createBlogRoute.url());
    });

    it('keeps both create actions disabled when creation is unavailable', () => {
        const wrapper = mount(Blogs, {
            props: { blogs: [], canCreate: false },
            global: { stubs: { Head: true } },
        });

        expect(wrapper.find('.create-section').attributes('disabled')).toBeDefined();
        expect(wrapper.findAll('button')[1].attributes('disabled')).toBeDefined();
        expect(wrapper.findComponent(BlogList).props('canCreate')).toBe(false);
        expect(wrapper.findComponent({ name: 'BloggerManagementPanel' }).props('canCreate')).toBe(false);
    });
});
