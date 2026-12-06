import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import PostCoreFields from '../PostCoreFields.vue';

const translations = {
    published: 'published',
    unlisted: 'unlisted',
    extension: 'extension',
    allowComments: 'allowComments',
    commentsMaxDepth: 'commentsMaxDepth',
    commentsMaxDepthHint: 'commentsMaxDepthHint',
    title: 'title',
    titlePlaceholder: 'titlePlaceholder',
    seoTitle: 'seoTitle',
    seoTitlePlaceholder: 'seoTitlePlaceholder',
    excerpt: 'excerpt',
    excerptPlaceholder: 'excerptPlaceholder',
    characters: 'characters',
};

const createForm = (overrides: Record<string, unknown> = {}) => ({
    is_published: false,
    allow_comments: false,
    comments_max_depth: 3,
    title: 'Post',
    seo_title: '',
    excerpt: '',
    group_id: null,
    errors: {},
    ...overrides,
}) as any;

const mountFields = (form: any, isExtension = false) =>
    mount(PostCoreFields, {
        props: {
            form,
            idPrefix: 'post',
            translations,
            unlisted: false,
            extension: isExtension,
            'onUpdate:unlisted': () => {},
            'onUpdate:extension': () => {},
        },
    });

describe('PostCoreFields', () => {
    it('renders SEO title and excerpt fields when not an extension', () => {
        const wrapper = mountFields(createForm(), false);

        expect(wrapper.find('#post-seo-title').exists()).toBe(true);
        expect(wrapper.find('#post-excerpt').exists()).toBe(true);
    });

    it('hides SEO, excerpt and comments fields when an extension', () => {
        const wrapper = mountFields(createForm({ allow_comments: true }), true);

        expect(wrapper.find('#post-seo-title').exists()).toBe(false);
        expect(wrapper.find('#post-excerpt').exists()).toBe(false);
        expect(wrapper.find('#post-allow-comments').exists()).toBe(false);
    });

    it('shows the comments depth field only when comments are allowed', () => {
        const wrapper = mountFields(createForm({ allow_comments: true }), false);

        expect(wrapper.find('#post-comments-max-depth').exists()).toBe(true);
    });
});
