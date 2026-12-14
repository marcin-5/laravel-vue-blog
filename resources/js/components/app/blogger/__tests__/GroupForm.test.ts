import { useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import GroupForm from '../GroupForm.vue';

// Mock dependencies
vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

vi.mock('@inertiajs/vue3', () => ({
    useForm: vi.fn(),
}));

// Mock components to simplify testing
vi.mock('@/components/app/blogger/EntityMarkdownField.vue', () => ({
    default: {
        name: 'EntityMarkdownField',
        props: ['id', 'storageKey', 'modelValue', 'error', 'label', 'placeholder', 'isEdit', 'isProcessing', 'translations'],
        template: '<div>EntityMarkdownField</div>',
    },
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
    default: { name: 'PostFormField', props: ['id', 'modelValue', 'error', 'label', 'placeholder'], template: '<div>PostFormField</div>' },
}));

describe('GroupForm.vue', () => {
    const createForm = () => ({
        name: 'Example group',
        content: null,
        footer: null,
        is_published: false,
        allow_registration: false,
        locale: 'en',
        sidebar: 0,
        page_size: 10,
        errors: { name: 'The name is required.' },
        processing: false,
    }) as any;

    const defaultProps = () => ({
        isEdit: false,
        form: createForm(),
    });

    it('renders the form', () => {
        const wrapper = mount(GroupForm, {
            props: defaultProps(),
        });
        expect(wrapper.find('form').exists()).toBe(true);
    });

    it('passes independent Markdown field configuration', () => {
        const wrapper = mount(GroupForm, {
            props: defaultProps(),
        });
        const fields = wrapper.findAllComponents({ name: 'EntityMarkdownField' });

        expect(fields).toHaveLength(2);
        expect(fields[0].props()).toMatchObject({
            id: 'create-group-new-content',
            storageKey: 'group.content',
            label: 'blogger.group_form.content_label',
            placeholder: 'blogger.group_form.content_placeholder',
            isEdit: false,
            isProcessing: false,
            translations: expect.objectContaining({ horizontalLayout: expect.any(String), verticalLayout: expect.any(String) }),
        });
        expect(fields[1].props()).toMatchObject({
            id: 'create-group-new-footer',
            storageKey: 'group.footer',
            label: 'blogger.group_form.footer_label',
            placeholder: 'blogger.group_form.footer_placeholder',
            isEdit: false,
            isProcessing: false,
            translations: expect.objectContaining({ horizontalLayout: expect.any(String), verticalLayout: expect.any(String) }),
        });
    });

    it('does not render a theme editor or include theme in form data', async () => {
        const wrapper = mount(GroupForm, {
            props: defaultProps(),
        });

        expect(wrapper.findComponent({ name: 'EntityThemeSection' }).exists()).toBe(false);

        await wrapper.find('form').trigger('submit');

        expect(wrapper.emitted('submit')![0]).toEqual([]);
        expect(wrapper.findComponent({ name: 'PostFormField' }).props('error')).toBe('The name is required.');
    });

    it('emits submit when handleSubmit is called', async () => {
        const wrapper = mount(GroupForm, {
            props: defaultProps(),
        });

        await wrapper.find('form').trigger('submit');

        expect(wrapper.emitted('submit')).toBeTruthy();
        expect(wrapper.emitted('submit')![0]).toEqual([]);
    });

    it('emits apply separately from submit', async () => {
        const wrapper = mount(GroupForm, {
            props: {
                ...defaultProps(),
                isEdit: true,
            },
        });

        const submitActions = wrapper.findComponent({ name: 'FormSubmitActions' });
        await submitActions.vm.$emit('apply');

        expect(wrapper.emitted('apply')).toEqual([[]]);
        expect(wrapper.emitted('submit')).toBeUndefined();
    });

    it('emits cancel when handleCancel is called', async () => {
        const wrapper = mount(GroupForm, {
            props: defaultProps(),
        });

        const submitActions = wrapper.findComponent({ name: 'FormSubmitActions' });
        await submitActions.vm.$emit('cancel');

        expect(wrapper.emitted('cancel')).toBeTruthy();
    });

    it('uses the parent-provided form and does not create Inertia state or send requests', async () => {
        const form = createForm();
        const wrapper = mount(GroupForm, {
            props: {
                form,
                isEdit: true,
                group: { id: 5 },
            },
        });

        expect(wrapper.props('form')).toBe(form);
        expect(useForm).not.toHaveBeenCalled();
    });
});
