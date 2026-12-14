import { usePostFormLinks } from '@/composables/app/blogger/usePostFormLinks';
import { reactive } from 'vue';
import { describe, expect, it } from 'vitest';

const createForm = () =>
    reactive({
        related_posts: [] as Array<Record<string, unknown>>,
        external_links: [] as Array<Record<string, unknown>>,
        errors: {} as Record<string, string>,
    }) as any;

describe('usePostFormLinks', () => {
    it('adds related posts with display order and removes them by index', () => {
        const form = createForm();
        const { addRelatedPost, removeRelatedPost } = usePostFormLinks(form);

        addRelatedPost({ blog_id: 1, related_post_id: 2, reason: 'r' });
        addRelatedPost({ blog_id: 1, related_post_id: 3, reason: 'r2' });

        expect(form.related_posts[1]).toMatchObject({ related_post_id: 3, display_order: 1 });

        removeRelatedPost(0);
        expect(form.related_posts).toHaveLength(1);
        expect(form.related_posts[0]).toMatchObject({ related_post_id: 3 });
    });

    it('adds, updates and removes external links', () => {
        const form = createForm();
        const { addExternalLink, updateExternalLink, removeExternalLink } = usePostFormLinks(form);

        addExternalLink({ title: 'A', url: 'https://a.test', description: '', reason: '' });
        updateExternalLink(0, { title: 'B', url: 'https://b.test', description: 'd', reason: 'r' });

        expect(form.external_links[0]).toMatchObject({ title: 'B', url: 'https://b.test', display_order: 0 });

        removeExternalLink(0);
        expect(form.external_links).toEqual([]);
    });

    it('exposes only string errors for external_links keys', () => {
        const form = createForm();
        form.errors = {
            'external_links.0.url': 'Invalid URL',
            'external_links.1.title': 'Required',
            title: 'Not a link error',
        };
        const { externalLinksErrors } = usePostFormLinks(form);

        expect(externalLinksErrors.value).toEqual({
            'external_links.0.url': 'Invalid URL',
            'external_links.1.title': 'Required',
        });
    });
});
