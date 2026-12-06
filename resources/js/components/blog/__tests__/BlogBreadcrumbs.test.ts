import type { BreadcrumbItem } from '@/types/blog.types';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import BlogBreadcrumbs from '../BlogBreadcrumbs.vue';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({ t: (key: string) => key }),
}));

const breadcrumbs: BreadcrumbItem[] = [
    { label: 'Home', url: 'https://test/blog', is_external: false },
    { label: 'External', url: 'https://example.com', is_external: true },
    { label: 'Current', url: 'https://test/current', is_external: false },
];

const mountBreadcrumbs = (items: BreadcrumbItem[] = breadcrumbs) => mount(BlogBreadcrumbs, { props: { breadcrumbs: items } });

describe('BlogBreadcrumbs.vue', () => {
    it('renders nothing without breadcrumbs', () => {
        const wrapper = mountBreadcrumbs([]);

        expect(wrapper.find('nav').exists()).toBe(false);
    });

    it('labels the navigation landmark and keeps the list inside it', () => {
        const wrapper = mountBreadcrumbs();

        expect(wrapper.find('nav').attributes('aria-label')).toBe('public.blog.breadcrumb.aria');
        expect(wrapper.find('nav > ol').exists()).toBe(true);
        expect(wrapper.findAll('li')).toHaveLength(breadcrumbs.length);
    });

    it('renders the last crumb as the current page without a link', () => {
        const lastItem = mountBreadcrumbs().find('li:last-child');

        expect(lastItem.find('[aria-current="page"]').text()).toBe('Current');
        expect(lastItem.find('a').exists()).toBe(false);
    });

    it('renders internal and external crumbs as links', () => {
        const links = mountBreadcrumbs().findAll('a');

        expect(links).toHaveLength(2);
        expect(links[0].attributes('href')).toBe('https://test/blog');
        expect(links[1].attributes('href')).toBe('https://example.com');
    });

    it('renders crumbs without a url as plain text', () => {
        const wrapper = mountBreadcrumbs([
            { label: 'Home', url: null, is_external: false },
            { label: 'Current', url: 'https://test/current', is_external: false },
        ]);

        expect(wrapper.find('li:first-child a').exists()).toBe(false);
        expect(wrapper.find('li:first-child > span:first-child').text()).toBe('Home');
    });

    it('hides the separators from assistive technology and omits the one after the last crumb', () => {
        const separators = mountBreadcrumbs().findAll('li > span[aria-hidden="true"]');

        expect(separators).toHaveLength(breadcrumbs.length - 1);
        expect(separators.every((separator) => separator.text() === '/')).toBe(true);
    });
});
