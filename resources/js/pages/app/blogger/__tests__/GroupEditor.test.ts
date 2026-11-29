import GroupForm from '@/components/blogger/GroupForm.vue';
import { useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import GroupEditor from '../GroupEditor.vue';

const formMocks = vi.hoisted(() => ({
    forms: [] as any[],
}));

vi.mock('@inertiajs/vue3', () => ({
    Head: { name: 'Head', props: ['title'], template: '<span />' },
    Link: { name: 'Link', props: ['href'], template: '<a :href="href"><slot /></a>' },
    router: { visit: vi.fn() },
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

vi.mock('@/components/blogger/GroupForm.vue', () => ({
    default: {
        name: 'GroupForm',
        props: ['form', 'group', 'isEdit'],
        emits: ['submit', 'cancel'],
        template: '<div><button class="submit-form" @click="$emit(\'submit\')">submit</button><button class="cancel-form" @click="$emit(\'cancel\')">cancel</button></div>',
    },
}));

const routeMock = vi.fn((name: string, id?: number) => (id ? `/${name}/${id}` : `/${name}`));
(global as any).route = routeMock;

describe('GroupEditor.vue', () => {
    it('initializes the create form, displays a return link, and submits through Inertia', async () => {
        formMocks.forms.length = 0;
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

        expect(form.post).toHaveBeenCalledWith('/blogger.groups.content.store', { preserveScroll: true });
    });

    it('prefills and updates the form for an existing group', async () => {
        formMocks.forms.length = 0;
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

        expect(form.patch).toHaveBeenCalledWith('/blogger.groups.content.update/12', { preserveScroll: true });
    });

    it('returns to the groups list when cancel is selected', async () => {
        formMocks.forms.length = 0;
        const wrapper = mount(GroupEditor, {
            props: { group: null, isEdit: false },
        });

        await wrapper.find('.cancel-form').trigger('click');

        expect((await import('@inertiajs/vue3')).router.visit).toHaveBeenCalledWith('/blogger.groups.content.index');
    });
});