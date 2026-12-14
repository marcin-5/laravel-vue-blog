import { shallowMount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import PostLinksFields from '../PostLinksFields.vue';

const mountFields = (tags: string[]) =>
    shallowMount(PostLinksFields, {
        props: {
            form: {
                external_links: [],
                group_id: null,
                related_posts: [],
                tags,
            } as any,
            idPrefix: 'post',
            tagsBlogId: 1,
            externalLinksErrors: {},
            relatedPostsTranslations: {
                label: 'Related posts',
                addItem: 'Add related post',
                blogId: 'Blog',
                postId: 'Post',
                reason: 'Reason',
            },
            externalLinksTranslations: {
                label: 'External links',
                addItem: 'Add link',
                updateItem: 'Update link',
                title: 'Title',
                url: 'URL',
                description: 'Description',
                reason: 'Reason',
            },
        },
    });

describe('PostLinksFields', () => {
    it('keeps the tag selector visible when no tags are selected', () => {
        const wrapper = mountFields([]);

        expect(wrapper.findComponent({ name: 'PostTagsSelector' }).exists()).toBe(true);
    });
});