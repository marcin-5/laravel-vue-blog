import PostForm from '@/components/app/blogger/PostForm.vue';
import { useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import PostEditor from '../PostEditor.vue';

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

vi.mock('@/components/app/blogger/PostForm.vue', () => ({
    default: {
        name: 'PostForm',
        props: ['blogId', 'form', 'groupId', 'idPrefix', 'isEdit', 'post'],
        emits: ['submit', 'apply', 'cancel'],
        template:
            '<div><button class="submit-form" @click="$emit(\'submit\', form)">submit</button><button class="apply-form" @click="$emit(\'apply\', form)">apply</button><button class="cancel-form" @click="$emit(\'cancel\')">cancel</button></div>',
    },
}));

describe('PostEditor.vue', () => {
    beforeEach(() => {
        mocks.forms.length = 0;
        mocks.visit.mockReset();
        mocks.toast.mockReset();
    });

    it('stores a blog post and toasts only after returning to its source list', async () => {
        const wrapper = mount(PostEditor, {
            props: { post: null, isEdit: false, sourceContext: { type: 'blog', id: 4 } },
        });
        const form = mocks.forms[0];

        expect(useForm).toHaveBeenCalledWith(expect.objectContaining({ blog_id: 4, title: '' }));
        expect(wrapper.findComponent(PostForm).props()).toMatchObject({ form, isEdit: false, blogId: 4 });

        await wrapper.find('.submit-form').trigger('click');

        expect(form.post).toHaveBeenCalledWith('/posts', expect.objectContaining({ preserveScroll: true, onSuccess: expect.any(Function) }));
        expect(mocks.visit).not.toHaveBeenCalled();
        expect(mocks.toast).not.toHaveBeenCalled();

        form.post.mock.calls[0][1].onSuccess({ flash: { success: 'Post created.' } });

        expect(mocks.visit).toHaveBeenCalledWith('/blogs#blog-4', expect.objectContaining({ onSuccess: expect.any(Function) }));
        expect(mocks.toast).not.toHaveBeenCalled();
        mocks.visit.mock.calls[0][1].onSuccess();
        expect(mocks.toast).toHaveBeenCalledWith({ title: 'Post created.', variant: 'success' });
    });

    it('sets the group id when creating a group post and returns to that group on cancel', async () => {
        const wrapper = mount(PostEditor, {
            props: { post: null, isEdit: false, sourceContext: { type: 'group', id: 7 } },
        });

        expect(mocks.forms[0].group_id).toBe(7);
        expect(wrapper.findComponent(PostForm).props()).toMatchObject({ groupId: 7, isEdit: false });

        await wrapper.find('.cancel-form').trigger('click');

        expect(mocks.visit).toHaveBeenCalledWith('/groups/content#group-7');
    });

    it('updates a post and returns to its source list with the flash toast', async () => {
        const post = {
            id: 12,
            blog_id: null,
            group_id: 7,
            title: 'Post',
            slug: 'post',
            excerpt: null,
            is_published: false,
            visibility: 'public',
            related_posts: [],
            external_links: [],
            tags: [],
        };
        const wrapper = mount(PostEditor, {
            props: { post: post as any, isEdit: true, sourceContext: { type: 'group', id: 7 } },
        });
        const form = mocks.forms[0];

        await wrapper.find('.submit-form').trigger('click');

        expect(form.patch).toHaveBeenCalledWith('/posts/12', expect.objectContaining({ preserveScroll: true, onSuccess: expect.any(Function) }));
        form.patch.mock.calls[0][1].onSuccess({ flash: { success: 'Post updated.' } });

        expect(mocks.visit).toHaveBeenCalledWith('/groups/content#group-7', expect.objectContaining({ onSuccess: expect.any(Function) }));
        expect(mocks.toast).not.toHaveBeenCalled();
        mocks.visit.mock.calls[0][1].onSuccess();
        expect(mocks.toast).toHaveBeenCalledWith({ title: 'Post updated.', variant: 'success' });
    });

    it('applies post changes in place, refreshes the form data, and shows a toast', async () => {
        const post = {
            id: 12,
            blog_id: 4,
            group_id: null,
            title: 'Post',
            slug: 'post',
            excerpt: null,
            is_published: false,
            visibility: 'public',
            related_posts: [],
            external_links: [],
            tags: [],
        };
        const wrapper = mount(PostEditor, {
            props: { post: post as any, isEdit: true, sourceContext: { type: 'blog', id: 4 } },
        });
        const form = mocks.forms[0];

        await wrapper.find('.apply-form').trigger('click');

        expect(form.patch).toHaveBeenCalledWith('/posts/12', expect.objectContaining({ preserveScroll: true, onSuccess: expect.any(Function) }));
        form.patch.mock.calls[0][1].onSuccess({
            flash: { success: 'Post updated.' },
            props: {
                post: {
                    ...post,
                    title: 'Refreshed post title',
                    seo_title: 'Refreshed SEO',
                    summary: 'Refreshed summary',
                    content: 'Refreshed content',
                    allow_comments: true,
                    comments_max_depth: 4,
                },
            },
        });

        expect(mocks.visit).not.toHaveBeenCalled();
        expect(form.title).toBe('Refreshed post title');
        expect(form.content).toBe('Refreshed content');
        expect(mocks.toast).toHaveBeenCalledWith({ title: 'Post updated.', variant: 'success' });
    });

    it('keeps form data and shows no success or navigation for failed submissions', async () => {
        const wrapper = mount(PostEditor, {
            props: { post: null, isEdit: false, sourceContext: { type: 'blog', id: 4 } },
        });
        const form = mocks.forms[0];
        form.title = 'Draft title';
        form.errors.title = 'The title field is required.';

        await wrapper.find('.submit-form').trigger('click');

        expect(form.title).toBe('Draft title');
        expect(form.errors.title).toBe('The title field is required.');
        expect(mocks.visit).not.toHaveBeenCalled();
        expect(mocks.toast).not.toHaveBeenCalled();
    });

    it('does not submit either action while the form is processing', async () => {
        const wrapper = mount(PostEditor, {
            props: {
                post: { id: 12, blog_id: 4, group_id: null, title: 'Post', slug: 'post' } as any,
                isEdit: true,
                sourceContext: { type: 'blog', id: 4 },
            },
        });
        const form = mocks.forms[0];
        form.processing = true;

        await wrapper.find('.submit-form').trigger('click');
        await wrapper.find('.apply-form').trigger('click');

        expect(form.patch).not.toHaveBeenCalled();
        expect(mocks.visit).not.toHaveBeenCalled();
        expect(mocks.toast).not.toHaveBeenCalled();
    });
});
