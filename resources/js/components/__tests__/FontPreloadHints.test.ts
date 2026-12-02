import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import FontPreloadHints from '../FontPreloadHints.vue';

vi.mock('@inertiajs/vue3', () => ({
    Head: {
        template: '<div><slot /></div>',
    },
}));

describe('FontPreloadHints', () => {
    it('preloads only unique active font assets and Polish subsets', () => {
        const wrapper = mount(FontPreloadHints, {
            props: {
                fontFamilies: ['var(--font-inter)', 'var(--font-inter)', 'var(--font-unknown)'],
                locale: 'pl',
            },
        });
        const links = wrapper.findAll('link');
        const hrefs = links.map((link) => link.attributes('href'));

        expect(links).toHaveLength(2);
        expect(hrefs.some((href) => href?.includes('inter-latin-wght-normal.woff2'))).toBe(true);
        expect(hrefs.some((href) => href?.includes('inter-latin-ext-wght-normal.woff2'))).toBe(true);

        for (const link of links) {
            expect(link.attributes('rel')).toBe('preload');
            expect(link.attributes('as')).toBe('font');
            expect(link.attributes('type')).toBe('font/woff2');
            expect(link.attributes('crossorigin')).toBe('anonymous');
        }
    });

    it('preloads only the Latin subset for English pages', () => {
        const wrapper = mount(FontPreloadHints, {
            props: {
                fontFamilies: ['var(--font-inter)'],
                locale: 'en',
            },
        });

        expect(wrapper.findAll('link')).toHaveLength(1);
        expect(wrapper.get('link').attributes('href')).toContain('inter-latin-wght-normal.woff2');
    });
});
