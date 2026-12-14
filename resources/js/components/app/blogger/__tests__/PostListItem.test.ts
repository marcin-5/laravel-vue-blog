import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import PostListItem from '../PostListItem.vue';

vi.mock('@inertiajs/vue3', () => ({
    router: { visit: vi.fn() },
    usePage: () => ({
        props: {
            blogs: [{ id: 4, slug: 'my-blog', main_domain: 'example.com' }],
        },
    }),
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({ t: (key: string) => key }),
}));

vi.mock('@/composables/shared/useToast', () => ({
    useToast: () => ({ toast: vi.fn() }),
}));

vi.mock('@/components/ui/badge', () => ({
    Badge: { template: '<div><slot /></div>' },
}));

vi.mock('@/components/ui/tooltip', () => ({
    TooltipButton: {
        name: 'TooltipButton',
        props: ['tooltipContent'],
        inheritAttrs: false,
        template: '<button v-bind="$attrs" @click="$emit(\'click\')"><slot /></button>',
    },
}));

describe('PostListItem.vue', () => {
    it('opens the shared post editor with its group source context', async () => {
        vi.mocked(router.visit).mockReset();

        const wrapper = mount(PostListItem, {
            props: {
                post: {
                    id: 9,
                    blog_id: null,
                    group_id: 7,
                    title: 'Post',
                    slug: 'post',
                    visibility: 'public',
                } as any,
                sourceContext: 'group',
            },
        });

        await wrapper.get('[data-testid="edit-post"]').trigger('click');

        expect(router.visit).toHaveBeenCalledWith('/posts/9/edit?source_type=group&source_id=7');
    });

    it('opens the shared post editor with its blog source context', async () => {
        vi.mocked(router.visit).mockReset();

        const wrapper = mount(PostListItem, {
            props: {
                post: {
                    id: 9,
                    blog_id: 4,
                    group_id: null,
                    title: 'Post',
                    slug: 'post',
                    visibility: 'public',
                } as any,
                sourceContext: 'blog',
            },
        });

        await wrapper.get('[data-testid="edit-post"]').trigger('click');

        expect(router.visit).toHaveBeenCalledWith('/posts/9/edit?source_type=blog&source_id=4');
    });

    it('navigates to extension management with its source context', async () => {
        vi.mocked(router.visit).mockReset();
        const wrapper = mount(PostListItem, {
            props: {
                post: {
                    id: 9,
                    blog_id: 4,
                    group_id: 7,
                    title: 'Post',
                    slug: 'post',
                    visibility: 'public',
                } as any,
                sourceContext: 'group',
            },
        });

        await wrapper.get('[data-testid="manage-extensions"]').trigger('click');

        expect(router.visit).toHaveBeenCalledWith('/blogger/posts/9/extensions?context=group');
    });
    it('copies the unlisted post URL using its blog subdomain', async () => {
        const writeText = vi.fn().mockResolvedValue(undefined);
        Object.defineProperty(navigator, 'clipboard', {
            configurable: true,
            value: { writeText },
        });
        const wrapper = mount(PostListItem, {
            props: {
                post: {
                    id: 9,
                    blog_id: 4,
                    title: 'Post',
                    slug: 'my-post',
                    visibility: 'unlisted',
                } as any,
                sourceContext: 'blog',
            },
        });

        await wrapper.find('button').trigger('click');

        expect(writeText).toHaveBeenCalledWith(`${window.location.protocol}//my-blog.example.com/my-post`);
    });
});
