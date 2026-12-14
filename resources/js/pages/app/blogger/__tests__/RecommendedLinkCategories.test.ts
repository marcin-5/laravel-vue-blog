import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import RecommendedLinkCategories from '../RecommendedLinkCategories.vue';

const mocks = vi.hoisted(() => ({
    put: vi.fn(),
    toast: vi.fn(),
    reorderUrl: vi.fn((blogId: number) => `/blogs/${blogId}/recommended-link-categories/reorder`),
}));

vi.mock('@/routes/blogger/recommended-link-categories', () => ({
    destroy: { url: vi.fn() },
    index: { url: vi.fn((blogId: number) => `/blogs/${blogId}/recommended-link-categories`) },
    reorder: { url: mocks.reorderUrl },
}));

vi.mock('@inertiajs/vue3', () => ({
    Head: { props: ['title'], template: '<span />' },
    Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
    router: { put: mocks.put, delete: vi.fn() },
}));

vi.mock('@/layouts/AppLayout.vue', () => ({
    default: { template: '<div><slot /></div>' },
}));

vi.mock('@/components/app/blogger/RecommendedLinkCategoryForm.vue', () => ({
    default: { template: '<div />' },
}));

vi.mock('@/components/app/blogger/RecommendedLinkCategoryList.vue', () => ({
    default: {
        name: 'RecommendedLinkCategoryList',
        props: ['categories', 'processing'],
        emits: ['move', 'edit', 'delete'],
        template: '<ol><li v-for="category in categories" :key="category.id">{{ category.name }}</li></ol>',
    },
}));

vi.mock('@/composables/shared/useToast', () => ({
    useToast: () => ({ toast: mocks.toast }),
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({ t: (key: string) => key }),
}));

describe('RecommendedLinkCategories.vue', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it('uses optimistic category ordering and rolls back when Inertia returns validation errors', async () => {
        const wrapper = mount(RecommendedLinkCategories, {
            props: {
                blog: { id: 4, name: 'Example blog' },
                categories: [
                    { id: 1, name: 'First', display_order: 0 },
                    { id: 2, name: 'Second', display_order: 1 },
                ],
            },
        });

        const list = wrapper.findComponent({ name: 'RecommendedLinkCategoryList' });
        list.vm.$emit('move', 1, -1);
        await nextTick();

        expect(list.props('categories').map((category: { name: string }) => category.name)).toEqual(['Second', 'First']);
        expect(router.put).toHaveBeenCalledWith(
            '/blogs/4/recommended-link-categories/reorder',
            { category_ids: [2, 1] },
            expect.objectContaining({ only: ['categories'], preserveScroll: true, onError: expect.any(Function) }),
        );

        const visitOptions = vi.mocked(router.put).mock.calls[0][2];
        visitOptions!.onError!({ category_ids: 'Invalid order.' });
        await nextTick();

        expect(list.props('categories').map((category: { name: string }) => category.name)).toEqual(['First', 'Second']);
        expect(mocks.toast).toHaveBeenCalledWith({
            title: 'blogger.recommended_link_categories.reorder_failed',
            variant: 'destructive',
        });
    });
});