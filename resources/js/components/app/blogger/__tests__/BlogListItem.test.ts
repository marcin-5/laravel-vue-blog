import type { AdminBlog } from '@/types/blog.types';
import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import BlogListItem from '../BlogListItem.vue';

const mocks = vi.hoisted(() => ({
    postStates: [] as any[],
    uiStates: [] as any[],
}));

vi.mock('vue-i18n', () => ({
    createI18n: vi.fn(() => ({})),
    useI18n: () => ({ t: (key: string) => key }),
}));

vi.mock('@inertiajs/vue3', () => ({
    useForm: vi.fn(),
    router: { reload: vi.fn(), visit: vi.fn() },
}));

vi.mock('@/composables/app/blogger/usePostForm', () => ({
    usePostForm: () => mocks.postStates.shift(),
}));

vi.mock('@/composables/app/blogger/useUIState', () => ({
    useUIState: () => mocks.uiStates.shift(),
}));

vi.mock('@/utils/localization', () => ({
    localizedName: (name: string) => name,
}));

vi.mock('@/components/app/blogger/BloggerListItem.vue', () => ({
    default: {
        name: 'BloggerListItem',
        props: ['context'],
        emits: ['create-post'],
        setup() {
            const noop = () => {};

            return { noop };
        },
        template: `<div>
            <slot
                name="actions"
                :handle-edit="noop"
                :handle-create-post="noop"
                :handle-toggle-posts="noop"
                :is-creating-post="false"
                :is-editing="false"
                :is-posts-expanded="false"
            />
            <button type="button" @click="$emit('create-post', context.item)">{{ context.item.name }}</button>
        </div>`,
    },
}));
vi.mock('@/components/app/blogger/ItemActionGroup.vue', () => ({
    default: {
        name: 'ItemActionGroup',
        emits: ['manage-tags', 'manage-recommended-links'],
        template:
            '<div><button data-testid="manage-tags" type="button" @click="$emit(\'manage-tags\')">Manage tags</button><button data-testid="recommended-links" type="button" @click="$emit(\'manage-recommended-links\')">Recommended links</button></div>',
    },
}));
function createPostState() {
    return {
        creatingExtensionForId: { value: null },
        editingExtensionId: { value: null },
        extensionForm: {},
        extensionEditForm: {},
        startCreateExtension: vi.fn(),
        cancelCreateExtension: vi.fn(),
        submitCreateExtension: vi.fn(),
        startEditExtension: vi.fn(),
        cancelEditExtension: vi.fn(),
        submitEditExtension: vi.fn(),
        resetExtensionForms: vi.fn(),
    };
}

function createUIState() {
    return {
        expandedPostsForId: { value: null },
        togglePosts: vi.fn(),
    };
}

function createBlog(id: number): AdminBlog {
    return {
        id,
        user_id: 1,
        name: `Blog ${id}`,
        slug: `blog-${id}`,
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
    };
}

describe('BlogListItem.vue', () => {
    beforeEach(() => {
        mocks.postStates.length = 0;
        mocks.uiStates.length = 0;
        vi.mocked(router.visit).mockReset();
    });

    it('navigates to the blog tag management page', async () => {
        mocks.postStates.push(createPostState());
        mocks.uiStates.push(createUIState());

        const wrapper = mount(BlogListItem, {
            props: { item: createBlog(1) },
        });

        await wrapper.get('[data-testid="manage-tags"]').trigger('click');

        expect(router.visit).toHaveBeenCalledWith('/blogs/1/tags');
    });

    it('navigates to the dedicated blog editor instead of rendering inline edit', () => {
        mocks.postStates.push(createPostState());
        mocks.uiStates.push(createUIState());

        const wrapper = mount(BlogListItem, {
            props: { item: createBlog(3) },
        });
        const listItem = wrapper.findComponent({ name: 'BloggerListItem' });

        listItem.props('context').actions.edit();

        expect(router.visit).toHaveBeenCalledWith('/blogs/3/edit');
        expect(wrapper.findComponent({ name: 'BlogForm' }).exists()).toBe(false);
    });

    it('keeps recommended links available from the blog list', async () => {
        mocks.postStates.push(createPostState());
        mocks.uiStates.push(createUIState());

        const wrapper = mount(BlogListItem, {
            props: { item: createBlog(5) },
        });

        await wrapper.get('[data-testid="recommended-links"]').trigger('click');

        expect(router.visit).toHaveBeenCalledWith('/blogs/5/recommended-links');
    });

    it('opens the shared post editor with this blog as its source context', async () => {
        const firstPostState = createPostState();

        mocks.postStates.push(firstPostState);
        mocks.uiStates.push(createUIState());

        const wrapper = mount(BlogListItem, {
            props: { item: createBlog(1) },
        });

        wrapper.findComponent({ name: 'BloggerListItem' }).props('context').actions.createPost();

        expect(router.visit).toHaveBeenCalledWith('/posts/create?source_type=blog&source_id=1');
        expect(wrapper.findComponent({ name: 'PostForm' }).exists()).toBe(false);
    });
});
