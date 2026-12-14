import BlogForm from '@/components/app/blogger/BlogForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import BlogEditor from '../BlogEditor.vue';

const mocks = vi.hoisted(() => ({
    forms: [] as any[],
    visit: vi.fn(),
    toast: vi.fn(),
}));

vi.mock('@inertiajs/vue3', () => ({
    Head: { name: 'Head', props: ['title'], template: '<span />' },
    Link: { name: 'Link', props: ['href'], template: '<a :href="href"><slot /></a>' },
    router: { visit: mocks.visit },
    useForm: vi.fn((data) => {
        const form = {
            ...data,
            errors: {},
            processing: false,
            post: vi.fn(),
            patch: vi.fn(),
        };
        mocks.forms.push(form);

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

vi.mock('@/composables/shared/useToast', () => ({
    useToast: () => ({ toast: mocks.toast }),
}));

vi.mock('@/components/app/blogger/BlogForm.vue', () => ({
    default: {
        name: 'BlogForm',
        props: ['blog', 'categories', 'form', 'isEdit'],
        emits: ['submit', 'apply', 'cancel'],
        template: '<div><button class="submit-form" @click="$emit(\'submit\', form)">submit</button><button class="apply-form" @click="$emit(\'apply\', form)">apply</button><button class="cancel-form" @click="$emit(\'cancel\')">cancel</button></div>',
    },
}));

describe('BlogEditor.vue', () => {
    beforeEach(() => {
        mocks.forms.length = 0;
        mocks.visit.mockReset();
        mocks.toast.mockReset();
    });

    it('submits blog creation and toasts only after the redirect response', async () => {
        const wrapper = mount(BlogEditor, {
            props: { blog: null, categories: [], isEdit: false },
        });
        const form = mocks.forms[0];

        expect(useForm).toHaveBeenCalledWith(expect.objectContaining({ name: '', categories: [], locale: 'pl' }));
        expect(wrapper.findComponent(BlogForm).props()).toMatchObject({ form, isEdit: false, categories: [] });

        await wrapper.find('.submit-form').trigger('click');

        expect(form.post).toHaveBeenCalledWith('/blogs', expect.objectContaining({ preserveScroll: true, onSuccess: expect.any(Function) }));
        expect(mocks.toast).not.toHaveBeenCalled();

        form.post.mock.calls[0][1].onSuccess({ flash: { success: 'Blog created.' } });

        expect(mocks.toast).toHaveBeenCalledWith({ title: 'Blog created.', variant: 'success' });
    });

    it('saves an existing blog to the list and shows the flash toast after navigation', async () => {
        const blog = {
            id: 12,
            name: 'News',
            slug: 'news',
            seo_title: 'News SEO',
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
            categories: [{ id: 4, name: 'Updates' }],
            landing_page: null,
        };
        const wrapper = mount(BlogEditor, {
            props: { blog, categories: blog.categories, isEdit: true },
        });
        const form = mocks.forms[0];

        expect(form.name).toBe('News');
        expect(form.categories).toEqual([4]);
        expect(wrapper.findComponent(BlogForm).props('isEdit')).toBe(true);
        expect(wrapper.findComponent(AppLayout).props('breadcrumbs')).toEqual([
            { title: 'blogger.breadcrumb.dashboard', href: '/dashboard' },
            { title: 'blogger.breadcrumb.index', href: '/blogs' },
            { title: 'blogger.create_section.edit_heading', href: '/blogs/12/edit' },
        ]);

        await wrapper.find('.submit-form').trigger('click');

        expect(form.patch).toHaveBeenCalledWith('/blogs/12', expect.objectContaining({ preserveScroll: true, onSuccess: expect.any(Function) }));
        form.patch.mock.calls[0][1].onSuccess({ flash: { success: 'Blog updated.' } });

        expect(mocks.visit).toHaveBeenCalledWith('/blogs', expect.objectContaining({ onSuccess: expect.any(Function) }));
        expect(mocks.toast).not.toHaveBeenCalled();

        mocks.visit.mock.calls[0][1].onSuccess();

        expect(mocks.toast).toHaveBeenCalledWith({ title: 'Blog updated.', variant: 'success' });
    });

    it('applies blog changes without leaving the editor and toasts after success', async () => {
        const blog = {
            id: 15,
            name: 'Journal',
            slug: 'journal',
            seo_title: null,
            seo_description: null,
            about_seo_description: null,
            contact_seo_description: null,
            description: null,
            motto: null,
            footer: null,
            about: null,
            is_published: false,
            allow_multiple_tag_filtering: false,
            locale: 'pl',
            sidebar: null,
            page_size: null,
            categories: [],
            landing_page: null,
        };
        const wrapper = mount(BlogEditor, {
            props: { blog, categories: [], isEdit: true },
        });
        const form = mocks.forms[0];

        await wrapper.find('.apply-form').trigger('click');

        expect(form.patch).toHaveBeenCalledWith('/blogs/15', expect.objectContaining({ preserveScroll: true, onSuccess: expect.any(Function) }));
        form.patch.mock.calls[0][1].onSuccess({
            flash: { success: 'Blog updated.' },
            props: {
                blog: { ...blog, name: 'Updated Journal', is_published: true },
            },
        });

        expect(mocks.visit).not.toHaveBeenCalled();
        expect(form.name).toBe('Updated Journal');
        expect(mocks.toast).toHaveBeenCalledWith({ title: 'Blog updated.', variant: 'success' });
    });

    it('returns to the blog list when cancelled', async () => {
        const wrapper = mount(BlogEditor, {
            props: { blog: null, categories: [], isEdit: false },
        });

        await wrapper.find('.cancel-form').trigger('click');

        expect(mocks.visit).toHaveBeenCalledWith('/blogs');
    });

    it('does not send form actions while the request is processing', async () => {
        const wrapper = mount(BlogEditor, {
            props: {
                blog: {
                    id: 18,
                    name: 'Research',
                    slug: 'research',
                    seo_title: null,
                    seo_description: null,
                    about_seo_description: null,
                    contact_seo_description: null,
                    description: null,
                    motto: null,
                    footer: null,
                    about: null,
                    is_published: false,
                    allow_multiple_tag_filtering: false,
                    locale: 'en',
                    sidebar: null,
                    page_size: null,
                    categories: [],
                    landing_page: null,
                },
                categories: [],
                isEdit: true,
            },
        });
        const form = mocks.forms[0];
        form.processing = true;

        await wrapper.find('.submit-form').trigger('click');
        await wrapper.find('.apply-form').trigger('click');

        expect(form.patch).not.toHaveBeenCalled();
    });
});