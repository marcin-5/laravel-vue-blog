import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import PostForm from '../PostForm.vue';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

const mockForm = {
    blog_id: 0,
    group_id: 0,
    title: '',
    excerpt: '',
    content: '',
    is_published: false,
    visibility: 'public',
    processing: false,
    errors: {},
    patch: vi.fn(),
};

vi.mock('@inertiajs/vue3', () => ({
    useForm: vi.fn((data) => ({
        ...data,
        processing: false,
        errors: {},
        patch: vi.fn(),
    })),
}));

vi.mock('@vueuse/core', async (importOriginal) => {
    const actual = await importOriginal<typeof import('@vueuse/core')>();

    return {
        ...actual,
        useDebounceFn: vi.fn((fn) => fn),
    };
});

vi.mock('@/composables/app/blogger/useMarkdownPreviewSection', () => ({
    useMarkdownPreviewSection: vi.fn(() => ({
        isPreviewMode: { value: false },
        isFullPreview: { value: false },
        isPreviewVisible: { value: false },
        previewLayout: { value: 'vertical' },
        previewHtml: { value: '' },
        handleInput: vi.fn(),
        togglePreview: vi.fn(),
        toggleFullPreview: vi.fn(),
        setLayout: vi.fn(),
    })),
}));

vi.mock('@/composables/app/blogger/useMarkdownPreview', () => ({
    useMarkdownPreview: vi.fn(() => ({
        isPreviewMode: { value: false },
        isFullPreview: { value: false },
        previewLayout: { value: 'vertical' },
        previewHtml: { value: '' },
        renderMarkdown: vi.fn(),
        togglePreview: vi.fn(),
        toggleFullPreview: vi.fn(),
        setLayout: vi.fn(),
    })),
}));

vi.mock('@/components/app/blogger/FormCheckboxField.vue', () => ({
    default: { name: 'FormCheckboxField', template: '<div>FormCheckboxField</div>' },
}));
vi.mock('@/components/app/blogger/FormSubmitActions.vue', () => ({
    default: {
        name: 'FormSubmitActions',
        props: ['isEdit', 'isProcessing', 'translations'],
        template: '<div>FormSubmitActions</div>',
    },
}));
vi.mock('@/components/app/blogger/MarkdownPreviewSection.vue', () => ({
    default: { name: 'MarkdownPreviewSection', template: '<div>MarkdownPreviewSection</div>' },
}));
vi.mock('@/components/app/blogger/PostFormField.vue', () => ({
    default: {
        name: 'PostFormField',
        props: ['id', 'label', 'error', 'placeholder', 'type', 'rows', 'required', 'tooltip', 'inputClass', 'hint'],
        template: '<div :id="id">PostFormField</div>',
    },
}));
vi.mock('@/components/app/blogger/PostRelatedPostsSection.vue', () => ({
    default: {
        name: 'PostRelatedPostsSection',
        props: ['translations', 'currentPostId'],
        template: '<div><h3>{{ translations.label }}</h3>PostRelatedPostsSection (ID: {{ currentPostId }})</div>',
    },
}));
vi.mock('@/components/app/blogger/PostExternalLinksSection.vue', () => ({
    default: {
        name: 'PostExternalLinksSection',
        props: ['translations'],
        template: '<div><h3>{{ translations.label }}</h3>PostExternalLinksSection</div>',
    },
}));
vi.mock('@/components/app/blogger/PostTagsSelector.vue', () => ({
    default: { name: 'PostTagsSelector', template: '<div>PostTagsSelector</div>' },
}));

describe('PostForm.vue', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it('renders the form', () => {
        const wrapper = mount(PostForm);
        expect(wrapper.find('form').exists()).toBe(true);
    });

    it('renders related posts section', () => {
        const wrapper = mount(PostForm);
        const section = wrapper.findComponent({ name: 'PostRelatedPostsSection' });
        expect(section.exists()).toBe(true);
        expect(section.find('h3').text()).toBe('blogger.post_form.related_posts_label');
    });

    it('does not render related posts section for group posts', () => {
        const wrapper = mount(PostForm, {
            props: {
                groupId: 1,
                form: { ...mockForm, group_id: 1, related_posts: [] } as any,
            },
        });

        expect(wrapper.findComponent({ name: 'PostRelatedPostsSection' }).exists()).toBe(false);
    });

    it('renders external links section', () => {
        const wrapper = mount(PostForm);
        const section = wrapper.findComponent({ name: 'PostExternalLinksSection' });
        expect(section.exists()).toBe(true);
        expect(section.find('h3').text()).toBe('blogger.post_form.external_links_label');
    });

    it('renders seo title field only when NOT in group', () => {
        const wrapper = mount(PostForm, {
            props: {
                groupId: 0,
            },
        });
        const seoTitleField = wrapper.findAllComponents({ name: 'PostFormField' }).find((c) => c.props('id') === 'post-seo-title');
        expect(seoTitleField).toBeDefined();

        const groupWrapper = mount(PostForm, {
            props: {
                groupId: 1,
            },
        });
        const hiddenSeoTitleField = groupWrapper.findAllComponents({ name: 'PostFormField' }).find((c) => c.props('id') === 'post-seo-title');
        expect(hiddenSeoTitleField).toBeUndefined();
    });

    it('adds a related post when @add-item event is emitted', async () => {
        const wrapper = mount(PostForm);
        const section = wrapper.findComponent({ name: 'PostRelatedPostsSection' });

        await section.vm.$emit('add-item', { blog_id: 1, related_post_id: 2, reason: 'test' });

        // Check internal form state
        expect(wrapper.vm.form!.related_posts).toHaveLength(1);
    });

    it('adds an external link when @add-item event is emitted', async () => {
        const wrapper = mount(PostForm);
        const section = wrapper.findComponent({ name: 'PostExternalLinksSection' });

        await section.vm.$emit('add-item', { title: 't', url: 'https://example.com', description: 'd', reason: 'r' });

        expect(wrapper.vm.form!.external_links).toHaveLength(1);
    });

    it('uses the provided external form as-is without overriding its fields', async () => {
        const externalForm = {
            title: 'Test',
            related_posts: [{ blog_id: 1, related_post_id: 2, reason: 'r', display_order: 0 }],
            external_links: [],
            tags: ['foo'],
            errors: {},
            processing: false,
        };

        const wrapper = mount(PostForm, {
            props: {
                form: externalForm as any,
            },
        });

        expect(wrapper.vm.form!.related_posts).toHaveLength(1);
        expect(Array.isArray(wrapper.vm.form!.external_links)).toBe(true);
        expect(wrapper.vm.form!.tags).toEqual(['foo']);
    });

    it('keeps entered values and displays validation errors from the external form', () => {
        const externalForm = {
            ...mockForm,
            title: 'Draft title',
            errors: { title: 'The title field is required.' },
        };

        const wrapper = mount(PostForm, {
            props: { form: externalForm as any },
        });
        const titleField = wrapper.findAllComponents({ name: 'PostFormField' }).find((field) => field.props('id') === 'post-title');

        expect(wrapper.vm.form!.title).toBe('Draft title');
        expect(titleField?.props('error')).toBe('The title field is required.');
    });

    it('emits submit when form is submitted', async () => {
        const wrapper = mount(PostForm);

        await wrapper.find('form').trigger('submit');

        expect(wrapper.emitted('submit')).toBeTruthy();
        expect(wrapper.emitted('submit')![0][0]).toBeDefined();
    });

    it('emits cancel when handleCancel is called', async () => {
        const wrapper = mount(PostForm);

        const submitActions = wrapper.findComponent({ name: 'FormSubmitActions' });
        await submitActions.vm.$emit('cancel');

        expect(wrapper.emitted('cancel')).toBeTruthy();
    });

    it('initializes form with post data when post prop is provided', () => {
        const post = {
            id: 1,
            blog_id: 2,
            group_id: 3,
            title: 'Test Post',
            excerpt: 'Test excerpt',
            content: '# Content',
            is_published: true,
            visibility: 'public',
        };

        const wrapper = mount(PostForm, {
            props: { post: post as any },
        });

        expect(wrapper.find('form').exists()).toBe(true);
    });

    it('uses external form when form prop is provided', () => {
        const wrapper = mount(PostForm, {
            props: { form: mockForm as any },
        });

        expect(wrapper.find('form').exists()).toBe(true);
    });

    it('does not render the tags selector when the form has no tags', () => {
        const wrapper = mount(PostForm, {
            props: { form: mockForm as any },
        });

        expect(wrapper.findComponent({ name: 'PostTagsSelector' }).exists()).toBe(false);
    });

    it('emits apply with the form in edit mode instead of submitting directly', async () => {
        const patchMock = vi.fn();
        const form = { ...mockForm, patch: patchMock };
        const post = {
            id: 5,
            blog_id: 1,
            group_id: 0,
            title: 'Post',
            excerpt: '',
            content: '',
            is_published: false,
            visibility: 'public',
        };

        const wrapper = mount(PostForm, {
            props: {
                isEdit: true,
                post: post as any,
                form: form as any,
            },
        });

        const submitActions = wrapper.findComponent({ name: 'FormSubmitActions' });
        await submitActions.vm.$emit('apply');

        expect(wrapper.emitted('apply')).toEqual([[form]]);
        expect(patchMock).not.toHaveBeenCalled();
    });

    it('passes processing state and edit mode to the shared submit actions', () => {
        const wrapper = mount(PostForm, {
            props: {
                isEdit: true,
                form: { ...mockForm, processing: true } as any,
            },
        });

        const submitActions = wrapper.findComponent({ name: 'FormSubmitActions' });

        expect(submitActions.props('isEdit')).toBe(true);
        expect(submitActions.props('isProcessing')).toBe(true);
    });

    it('renders with isEdit prop set to true', () => {
        const post = {
            id: 1,
            blog_id: 1,
            group_id: 0,
            title: 'Edit Post',
            excerpt: '',
            content: '',
            is_published: false,
            visibility: 'public',
        };

        const wrapper = mount(PostForm, {
            props: { isEdit: true, post: post as any },
        });

        expect(wrapper.find('form').exists()).toBe(true);
    });

    it('calls togglePreview when MarkdownPreviewSection emits toggle-preview', async () => {
        const { useMarkdownPreviewSection } = await import('@/composables/app/blogger/useMarkdownPreviewSection');
        const togglePreviewMock = vi.fn();
        vi.mocked(useMarkdownPreviewSection).mockReturnValue({
            isPreviewMode: { value: false } as any,
            isFullPreview: { value: false } as any,
            isPreviewVisible: { value: false } as any,
            previewLayout: { value: 'vertical' } as any,
            previewHtml: { value: '' } as any,
            handleInput: vi.fn(),
            togglePreview: togglePreviewMock,
            toggleFullPreview: vi.fn(),
            setLayout: vi.fn(),
            renderMarkdown: vi.fn(),
        });

        const wrapper = mount(PostForm);
        const markdownSections = wrapper.findAllComponents({ name: 'MarkdownPreviewSection' });
        // Content section is the second one
        const contentSection = markdownSections[1];
        await contentSection.vm.$emit('toggle-preview');

        expect(togglePreviewMock).toHaveBeenCalled();
    });

    it('calls toggleFullPreview when MarkdownPreviewSection emits toggle-full-preview', async () => {
        const { useMarkdownPreviewSection } = await import('@/composables/app/blogger/useMarkdownPreviewSection');
        const toggleFullPreviewMock = vi.fn();
        vi.mocked(useMarkdownPreviewSection).mockReturnValue({
            isPreviewMode: { value: false } as any,
            isFullPreview: { value: false } as any,
            isPreviewVisible: { value: false } as any,
            previewLayout: { value: 'vertical' } as any,
            previewHtml: { value: '' } as any,
            handleInput: vi.fn(),
            togglePreview: vi.fn(),
            toggleFullPreview: toggleFullPreviewMock,
            setLayout: vi.fn(),
            renderMarkdown: vi.fn(),
        });

        const wrapper = mount(PostForm);
        const markdownSections = wrapper.findAllComponents({ name: 'MarkdownPreviewSection' });
        // Content section is the second one
        const contentSection = markdownSections[1];
        await contentSection.vm.$emit('toggle-full-preview');

        expect(toggleFullPreviewMock).toHaveBeenCalled();
    });
});
