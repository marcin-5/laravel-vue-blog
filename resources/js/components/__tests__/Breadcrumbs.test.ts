import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import Breadcrumbs from '../Breadcrumbs.vue';

vi.mock('@inertiajs/vue3', () => ({
    Link: { name: 'Link', props: ['href'], template: '<a :href="href"><slot /></a>' },
}));

const breadcrumbs = [
    { title: 'Home', href: '/' },
    { title: 'Posts', href: '/posts' },
    { title: 'Current' },
];

const mountBreadcrumbs = (items = breadcrumbs) => mount(Breadcrumbs, { props: { breadcrumbs: items } });

describe('Breadcrumbs.vue', () => {
    it('renders only the navigation landmark for an empty list', () => {
        const wrapper = mountBreadcrumbs([]);

        expect(wrapper.findAll('[data-slot="breadcrumb-item"]')).toHaveLength(0);
        expect(wrapper.find('[aria-current="page"]').exists()).toBe(false);
    });

    it('renders the only crumb as the current page without links or separators', () => {
        const wrapper = mountBreadcrumbs([{ title: 'Home' }]);

        expect(wrapper.find('[aria-current="page"]').text()).toBe('Home');
        expect(wrapper.find('a').exists()).toBe(false);
        expect(wrapper.find('[data-slot="breadcrumb-separator"]').exists()).toBe(false);
    });

    it('labels the navigation landmark and does not give the current page a link role', () => {
        const wrapper = mountBreadcrumbs();

        expect(wrapper.find('nav').attributes('aria-label')).toBe('breadcrumb');
        expect(wrapper.find('[aria-current="page"]').attributes('role')).toBeUndefined();
        expect(wrapper.find('[aria-current="page"]').attributes('aria-disabled')).toBeUndefined();
    });

    it('renders earlier crumbs as links and marks only the last crumb as the current page', () => {
        const wrapper = mountBreadcrumbs();
        const links = wrapper.findAll('a');

        expect(links).toHaveLength(2);
        expect(links[0].attributes('href')).toBe('/');
        expect(links[1].attributes('href')).toBe('/posts');
        expect(wrapper.findAll('[aria-current="page"]')).toHaveLength(1);
        expect(wrapper.find('[aria-current="page"]').text()).toBe('Current');
    });

    it('hides separators from assistive technology and omits the one after the last crumb', () => {
        const separators = mountBreadcrumbs().findAll('[data-slot="breadcrumb-separator"]');

        expect(separators).toHaveLength(breadcrumbs.length - 1);
        expect(separators.every((separator) => separator.attributes('aria-hidden') === 'true')).toBe(true);
    });

    it('keeps items with duplicate titles as separate entries', () => {
        const wrapper = mountBreadcrumbs([
            { title: 'Blog', href: '/blog' },
            { title: 'Blog', href: '/blog/archive' },
            { title: 'Blog' },
        ]);

        expect(wrapper.findAll('[data-slot="breadcrumb-item"]')).toHaveLength(3);
        expect(wrapper.findAll('a').map((link) => link.attributes('href'))).toEqual(['/blog', '/blog/archive']);
    });
});
