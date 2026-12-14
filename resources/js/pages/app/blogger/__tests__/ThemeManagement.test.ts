import ThemeManagementForm from '@/components/app/blogger/ThemeManagementForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ThemeManagementEntity } from '@/types/blog.types';
import { Head } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import ThemeManagement from '../ThemeManagement.vue';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

vi.mock('@inertiajs/vue3', () => ({
    Head: { name: 'Head', props: ['title'], template: '<span />' },
}));

vi.mock('@/components/app/blogger/ThemeManagementForm.vue', () => ({
    default: {
        name: 'ThemeManagementForm',
        props: ['entityType', 'entities', 'selectedEntity', 'title'],
        template: '<div />',
    },
}));

vi.mock('@/layouts/AppLayout.vue', () => ({
    default: {
        name: 'AppLayout',
        props: ['breadcrumbs'],
        template: '<div><slot /></div>',
    },
}));

vi.mock('@/routes', () => ({
    dashboard: { url: () => '/dashboard' },
}));

vi.mock('@/routes/blogger/blogs/theme', () => ({
    index: { url: () => '/blogger/blogs/theme' },
}));

vi.mock('@/routes/blogger/groups/theme', () => ({
    index: { url: () => '/blogger/groups/theme' },
}));

vi.mock('@/routes/blogs', () => ({
    index: { url: () => '/blogs' },
}));

vi.mock('@/routes/blogger/groups/content', () => ({
    index: { url: () => '/blogger/groups/content' },
}));

describe('ThemeManagement.vue', () => {
    const entities: ThemeManagementEntity[] = [{ id: 1, name: 'Example entity', theme: { light: { '--color': '#fff' } } }];

    it.each([
        {
            entityType: 'blog' as const,
            title: 'blogger.theme_management.blog_title',
            sectionTitle: 'blogger.breadcrumb.index',
            sectionHref: '/blogs',
            themeHref: '/blogger/blogs/theme',
        },
        {
            entityType: 'group' as const,
            title: 'blogger.theme_management.group_title',
            sectionTitle: 'blogger.breadcrumb.groups',
            sectionHref: '/blogger/groups/content',
            themeHref: '/blogger/groups/theme',
        },
    ])('passes $entityType props and page metadata to its child components', ({ entityType, title, sectionTitle, sectionHref, themeHref }) => {
        const selectedEntity = entities[0];
        const wrapper = mount(ThemeManagement, {
            props: { entityType, entities, selectedEntity },
        });

        expect(wrapper.findComponent(Head).props('title')).toBe(title);
        expect(wrapper.findComponent(AppLayout).props('breadcrumbs')).toEqual([
            { title: 'blogger.breadcrumb.dashboard', href: '/dashboard' },
            { title: sectionTitle, href: sectionHref },
            { title, href: themeHref },
        ]);
        expect(wrapper.findComponent(ThemeManagementForm).props()).toEqual({
            entityType,
            entities,
            selectedEntity,
            title,
        });
    });
});
