import { Select } from '@/components/ui/select';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import RecommendedLinks from '../RecommendedLinks.vue';

const mocks = vi.hoisted(() => ({ form: {} as Record<string, unknown> }));

vi.mock('@/routes/blogs', () => ({
    index: { url: vi.fn(() => '/blogs') },
}));

vi.mock('@inertiajs/vue3', () => ({
    Head: { props: ['title'], template: '<span />' },
    Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
    useForm: (data: Record<string, unknown>) => {
        const form = {
            ...data,
            errors: {},
            processing: false,
            post: vi.fn(),
            reset: vi.fn(),
        };

        mocks.form = form;

        return form;
    },
}));

vi.mock('@/layouts/AppLayout.vue', () => ({
    default: { template: '<div><slot /></div>' },
}));

vi.mock('@/components/app/blogger/RecommendedLinkSections.vue', () => ({
    default: { template: '<div />' },
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({ t: (key: string) => key }),
}));

describe('RecommendedLinks.vue', () => {
    it('includes navigation back to the blogs list', () => {
        const wrapper = mount(RecommendedLinks, {
            props: {
                blog: { id: 6, name: 'Example blog' },
                categories: [],
                recommendedLinks: [],
            },
        });

        expect(wrapper.find('a[href="/blogs"]').text()).toContain('blogger.recommended_links.back_to_blogs');
    });

    it('maps selected categories to numeric IDs and uncategorized to null', () => {
        const wrapper = mount(RecommendedLinks, {
            props: {
                blog: { id: 6, name: 'Example blog' },
                categories: [{ id: 9, name: 'Resources', display_order: 0 }],
                recommendedLinks: [],
            },
        });
        const categorySelect = wrapper.findComponent(Select);

        categorySelect.vm.$emit('update:modelValue', '9');
        expect(mocks.form.category_id).toBe(9);

        categorySelect.vm.$emit('update:modelValue', 'uncategorized');
        expect(mocks.form.category_id).toBeNull();
    });
});
