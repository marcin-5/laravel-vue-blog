import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import BloggerListItem from '../BloggerListItem.vue';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

describe('BloggerListItem.vue', () => {
    it('passes each post and its source context to the list item', () => {
        const post = {
            id: 7,
            blog_id: 0,
            title: 'Group post',
            slug: 'group-post',
            excerpt: null,
            is_published: true,
        };
        const context = {
            item: {
                id: 2,
                name: 'Group',
                slug: 'group',
                is_published: true,
                posts: [post],
            },
            sourceContext: 'group' as const,
            isEditing: false,
            isPostsExpanded: true,
            actions: {
                edit: vi.fn(),
                createPost: vi.fn(),
                togglePosts: vi.fn(),
                cancelEdit: vi.fn(),
                submitEdit: vi.fn(),
                createExtension: vi.fn(),
                submitCreateExtension: vi.fn(),
                cancelCreateExtension: vi.fn(),
                editExtension: vi.fn(),
                submitEditExtension: vi.fn(),
                cancelEditExtension: vi.fn(),
            },
        };

        const postListItemStub = {
            name: 'PostListItem',
            props: ['post', 'sourceContext'],
            template: '<div />',
        };

        const wrapper = mount(BloggerListItem, {
            props: { context },
            global: {
                stubs: {
                    BaseListItem: {
                        template: '<div><slot name="posts-list" /><slot name="actions" /></div>',
                    },
                    PostListItem: postListItemStub,
                },
            },
        });

        expect(wrapper.findComponent(postListItemStub).props('post')).toEqual(post);
        expect(wrapper.findComponent(postListItemStub).props('sourceContext')).toBe('group');
    });
});
