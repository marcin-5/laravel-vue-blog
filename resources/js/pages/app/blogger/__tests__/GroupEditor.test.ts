import GroupForm from '@/components/app/blogger/GroupForm.vue';
import { useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import GroupEditor from '../GroupEditor.vue';

const formMocks = vi.hoisted(() => ({
    forms: [] as any[],
    visit: vi.fn(),
    toast: vi.fn(),
}));

vi.mock('@inertiajs/vue3', () => ({
    Head: { name: 'Head', props: ['title'], template: '<span />' },
    Link: { name: 'Link', props: ['href'], template: '<a :href="href"><slot /></a>' },
    router: { visit: formMocks.visit },
    useForm: vi.fn((data) => {
        const form = {
            ...data,
            errors: { name: 'The name is required.' },
            processing: false,
            post: vi.fn(),
            patch: vi.fn(),
        };
        formMocks.forms.push(form);

        return form;
    }),
}));

vi.mock('@/composables/shared/useToast', () => ({
    useToast: () => ({ toast: formMocks.toast }),
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
        locale: { value: 'pl' },
    }),
}));

vi.mock('@lucide/vue', () => ({
    ArrowLeft: { template: '<span />' },
}));

vi.mock('@/layouts/AppLayout.vue', () => ({
    default: { name: 'AppLayout', props: ['breadcrumbs'], template: '<div><slot /></div>' },
}));

vi.mock('@/components/ui/button', () => ({
    Button: { name: 'Button', template: '<button><slot /></button>' },
}));

vi.mock('@/components/app/blogger/GroupForm.vue', () => ({
    default: {
        name: 'GroupForm',
        props: ['form', 'group', 'isEdit'],
        emits: ['submit', 'apply', 'cancel'],
        template: '<div><button class="submit-form" @click="$emit(\'submit\')">submit</button><button class="apply-form" @click="$emit(\'apply\')">apply</button><button class="cancel-form" @click="$emit(\'cancel\')">cancel</button></div>',
    },
}));

describe('GroupEditor.vue', () => {
    beforeEach(() => {
        formMocks.forms.length = 0;
        formMocks.visit.mockReset();
        formMocks.toast.mockReset();
    });

    it('initializes the create form, displays a return link, and submits through Inertia', async () => {
        const wrapper = mount(GroupEditor, {
            props: { group: null, isEdit: false },
        });
        const form = formMocks.forms[0];

        expect(useForm).toHaveBeenCalledWith({
            name: '',
            content: null,
            footer: null,
            is_published: false,
            allow_registration: false,
            locale: 'pl',
            sidebar: 0,
            page_size: 10,
        });
        expect(wrapper.text()).toContain('blogger.groups.back_to_list');
        expect(wrapper.findComponent(GroupForm).props('form')).toBe(form);
        expect(wrapper.findComponent(GroupForm).props('isEdit')).toBe(false);

        await wrapper.find('.submit-form').trigger('click');

        expect(form.post).toHaveBeenCalledWith('/groups/content', expect.objectContaining({ preserveScroll: true, onSuccess: expect.any(Function) }));
        expect(formMocks.toast).not.toHaveBeenCalled();
        form.post.mock.calls[0][1].onSuccess({ flash: { success: 'Group created.' } });
        expect(formMocks.toast).toHaveBeenCalledWith({ title: 'Group created.', variant: 'success' });
    });

    it('prefills and updates the form for an existing group', async () => {
        const group = {
            id: 12,
            name: 'Writers',
            content: 'About the group',
            footer: null,
            is_published: true,
            allow_registration: true,
            locale: 'en',
            sidebar: 5,
            page_size: 20,
        };
        const wrapper = mount(GroupEditor, {
            props: { group, isEdit: true },
        });
        const form = formMocks.forms[0];

        expect(form.name).toBe('Writers');
        expect(wrapper.findComponent(GroupForm).props('group')).toEqual(group);
        expect(wrapper.findComponent(GroupForm).props('isEdit')).toBe(true);

        await wrapper.find('.submit-form').trigger('click');

        expect(form.patch).toHaveBeenCalledWith('/groups/content/12', expect.objectContaining({ preserveScroll: true, onSuccess: expect.any(Function) }));
        form.patch.mock.calls[0][1].onSuccess({ flash: { success: 'Group updated.' } });

        expect(formMocks.visit).toHaveBeenCalledWith('/groups/content', expect.objectContaining({ onSuccess: expect.any(Function) }));
        expect(formMocks.toast).not.toHaveBeenCalled();
        formMocks.visit.mock.calls[0][1].onSuccess();
        expect(formMocks.toast).toHaveBeenCalledWith({ title: 'Group updated.', variant: 'success' });
    });

    it('applies group changes in the editor and refreshes the form data', async () => {
        const group = {
            id: 17,
            name: 'Writers',
            content: 'Old content',
            footer: null,
            is_published: true,
            allow_registration: true,
            locale: 'en',
            sidebar: 5,
            page_size: 20,
        };
        const wrapper = mount(GroupEditor, {
            props: { group, isEdit: true },
        });
        const form = formMocks.forms[0];

        await wrapper.find('.apply-form').trigger('click');

        expect(form.patch).toHaveBeenCalledWith('/groups/content/17', expect.objectContaining({ preserveScroll: true, onSuccess: expect.any(Function) }));
        form.patch.mock.calls[0][1].onSuccess({
            flash: { success: 'Group updated.' },
            props: { group: { ...group, content: 'Updated content' } },
        });

        expect(formMocks.visit).not.toHaveBeenCalled();
        expect(form.content).toBe('Updated content');
        expect(formMocks.toast).toHaveBeenCalledWith({ title: 'Group updated.', variant: 'success' });
    });

    it('does not submit group actions while the form is processing', async () => {
        const wrapper = mount(GroupEditor, {
            props: { group: { id: 21, name: 'Editors', content: null, footer: null, is_published: false, allow_registration: false, locale: 'en', sidebar: 0, page_size: 10 }, isEdit: true },
        });
        const form = formMocks.forms[0];
        form.processing = true;

        await wrapper.find('.submit-form').trigger('click');
        await wrapper.find('.apply-form').trigger('click');

        expect(form.patch).not.toHaveBeenCalled();
    });

    it('returns to the groups list when cancel is selected', async () => {
        formMocks.forms.length = 0;
        const wrapper = mount(GroupEditor, {
            props: { group: null, isEdit: false },
        });

        await wrapper.find('.cancel-form').trigger('click');

        expect(formMocks.visit).toHaveBeenCalledWith('/groups/content');
    });
});