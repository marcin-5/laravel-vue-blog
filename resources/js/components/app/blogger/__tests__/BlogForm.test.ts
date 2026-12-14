import { useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import BlogForm from '../BlogForm.vue';

// Mock dependencies
vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

vi.mock('@inertiajs/vue3', () => ({
    useForm: vi.fn((data) => ({
        ...data,
        processing: false,
        errors: {},
        patch: vi.fn().mockResolvedValue({}),
    })),
    // Provide useHttp to satisfy composables used inside the form (markdown preview)
    useHttp: () => ({
        post: vi.fn().mockResolvedValue({ data: { html: '<p></p>' } }),
        get: vi.fn().mockResolvedValue({ data: {} }),
        delete: vi.fn().mockResolvedValue({}),
    }),
}));

// Mock components to simplify testing
vi.mock('@/components/app/blogger/CategorySelector.vue', () => ({
    default: { name: 'CategorySelector', template: '<div>CategorySelector</div>' },
}));
vi.mock('@/components/app/blogger/EntityMarkdownField.vue', () => ({
    default: { name: 'EntityMarkdownField', template: '<div>EntityMarkdownField</div>' },
}));
vi.mock('@/components/app/blogger/EntityThemeSection.vue', () => ({
    default: { name: 'EntityThemeSection', template: '<div>EntityThemeSection</div>' },
}));
vi.mock('@/components/app/blogger/FormPublishingSettings.vue', () => ({
    default: { name: 'FormPublishingSettings', template: '<div>FormPublishingSettings</div>' },
}));
vi.mock('@/components/app/blogger/FormSubmitActions.vue', () => ({
    default: { name: 'FormSubmitActions', template: '<div>FormSubmitActions</div>' },
}));
vi.mock('@/components/app/blogger/PostFormField.vue', () => ({
    default: { name: 'PostFormField', template: '<div>PostFormField</div>' },
}));

describe('BlogForm.vue', () => {
    const defaultProps = {
        categories: [],
        isEdit: false,
    };

    it('renders the form', () => {
        const wrapper = mount(BlogForm, {
            props: defaultProps,
        });
        expect(wrapper.find('form').exists()).toBe(true);
    });

    it('renders the dedicated SEO and content field sections', () => {
        const wrapper = mount(BlogForm, {
            props: defaultProps,
        });

        expect(wrapper.findComponent({ name: 'BlogSeoFields' }).exists()).toBe(true);
        expect(wrapper.findComponent({ name: 'BlogContentFields' }).exists()).toBe(true);
    });

    it('does not embed tag management in the blog form', () => {
        const wrapper = mount(BlogForm, {
            props: {
                ...defaultProps,
                isEdit: true,
                blog: { id: 1, name: 'Test Blog', slug: 'test-blog' } as any,
            },
        });

        expect(wrapper.findComponent({ name: 'BlogTagsSection' }).exists()).toBe(false);
    });

    it('does not render a theme editor or include theme in form data', async () => {
        const wrapper = mount(BlogForm, {
            props: defaultProps,
        });

        expect(wrapper.findComponent({ name: 'EntityThemeSection' }).exists()).toBe(false);

        await wrapper.find('form').trigger('submit');

        expect(wrapper.emitted('submit')![0][0]).not.toHaveProperty('theme');
    });

    it('emits submit when handleSubmit is called', async () => {
        const wrapper = mount(BlogForm, {
            props: defaultProps,
        });

        await wrapper.find('form').trigger('submit');

        expect(wrapper.emitted('submit')).toBeTruthy();
        expect(wrapper.emitted('submit')![0][0]).toBeDefined(); // Should be the form object
    });

    it('emits cancel when handleCancel is called', async () => {
        const wrapper = mount(BlogForm, {
            props: defaultProps,
        });

        const submitActions = wrapper.findComponent({ name: 'FormSubmitActions' });
        await submitActions.vm.$emit('cancel');

        expect(wrapper.emitted('cancel')).toBeTruthy();
    });

    it('emits apply with the form when handleApply is called in edit mode', async () => {
        const blog = { id: 1, name: 'Test Blog', slug: 'test-blog' };
        const wrapper = mount(BlogForm, {
            props: {
                ...defaultProps,
                isEdit: true,
                blog: blog as any,
            },
        });

        const submitActions = wrapper.findComponent({ name: 'FormSubmitActions' });
        await submitActions.vm.$emit('apply');

        expect(wrapper.emitted('apply')).toEqual([[vi.mocked(useForm).mock.results[0].value]]);
        expect(vi.mocked(useForm).mock.results[0].value.patch).not.toHaveBeenCalled();
    });
});
