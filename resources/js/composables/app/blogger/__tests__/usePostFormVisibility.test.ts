import { usePostFormVisibility } from '@/composables/app/blogger/usePostFormVisibility';
import { reactive } from 'vue';
import { describe, expect, it } from 'vitest';

const createForm = () =>
    reactive({
        visibility: 'public',
        seo_title: 'seo',
        excerpt: 'excerpt',
        summary: 'summary',
        related_posts: [{ id: 1 }],
        external_links: [{ id: 1 }],
        tags: ['tag'],
    }) as any;

describe('usePostFormVisibility', () => {
    it('sets visibility to unlisted when checked and back to public when unchecked', () => {
        const form = createForm();
        const { isUnlisted } = usePostFormVisibility(form);

        isUnlisted.value = true;
        expect(form.visibility).toBe('unlisted');

        isUnlisted.value = false;
        expect(form.visibility).toBe('public');
    });

    it('clears SEO, link and tag fields when extension is selected', async () => {
        const form = createForm();
        const { isExtension } = usePostFormVisibility(form);

        isExtension.value = true;
        await Promise.resolve();

        expect(form.seo_title).toBe('');
        expect(form.excerpt).toBe('');
        expect(form.summary).toBe('');
        expect(form.related_posts).toEqual([]);
        expect(form.external_links).toEqual([]);
        expect(form.tags).toEqual([]);
    });
});
