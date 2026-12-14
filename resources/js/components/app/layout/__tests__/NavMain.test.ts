import { mount } from '@vue/test-utils';
import { defineComponent } from 'vue';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import NavMain from '../NavMain.vue';

const mocks = vi.hoisted(() => ({
    page: {
        url: '/admin/stats',
        props: {
            auth: {
                user: {
                    can: { view_admin_stats: true, view_blogger_stats: true } as Record<string, boolean>,
                },
            },
        },
    },
    visit: vi.fn(),
}));

vi.mock('@inertiajs/vue3', () => ({
    Link: defineComponent({
        props: { href: String, method: String },
        template: '<a :href="href"><slot /></a>',
    }),
    router: { visit: mocks.visit },
    usePage: () => mocks.page,
}));

const SelectStub = defineComponent({
    props: { modelValue: String },
    emits: ['update:modelValue'],
    template: '<div :data-model-value="modelValue"><slot /></div>',
});

const statsNavigation = {
    title: 'Statistics',
    href: '/admin/stats',
    defaultVariant: 'admin',
    variants: [
        { value: 'admin', title: 'admin', href: '/admin/stats', roles: ['view_admin_stats'] },
        { value: 'blogger', title: 'blogger', href: '/blogger/stats', roles: ['view_blogger_stats'] },
    ],
};

function mountNavigation() {
    return mount(NavMain, {
        props: { items: [statsNavigation] },
        global: {
            stubs: {
                Select: SelectStub,
                SelectContent: { template: '<div><slot /></div>' },
                SelectItem: {
                    props: { value: String },
                    template: '<span :data-value="value"><slot /></span>',
                },
                SelectTrigger: { template: '<button><slot /></button>' },
                SelectValue: { template: '<span />' },
                SidebarGroup: { template: '<section><slot /></section>' },
                SidebarGroupLabel: { template: '<span><slot /></span>' },
                SidebarMenu: { template: '<ul><slot /></ul>' },
                SidebarMenuButton: { template: '<div><slot /></div>' },
                SidebarMenuItem: { template: '<li><slot /></li>' },
            },
        },
    });
}

describe('NavMain statistics variants', () => {
    beforeEach(() => {
        mocks.page.url = '/admin/stats';
        mocks.page.props.auth.user.can = { view_admin_stats: true, view_blogger_stats: true };
        mocks.visit.mockReset();
        localStorage.clear();
    });

    it('shows one statistics entry and defaults to admin when both permissions are available', () => {
        const wrapper = mountNavigation();

        expect(wrapper.findAll('li')).toHaveLength(1);
        expect(wrapper.findComponent(SelectStub).attributes('data-model-value')).toBe('admin');
        expect(wrapper.findAll('[data-value]')).toHaveLength(2);
    });

    it('hides the selector for an admin-only user', () => {
        mocks.page.props.auth.user.can = { view_admin_stats: true };

        const wrapper = mountNavigation();

        expect(wrapper.findAll('[data-value]')).toHaveLength(0);
        expect(wrapper.findComponent(SelectStub).exists()).toBe(false);
    });

    it('hides the selector and defaults to the blogger link for a blogger-only user', () => {
        mocks.page.props.auth.user.can = { view_blogger_stats: true };

        const wrapper = mountNavigation();

        expect(wrapper.findComponent(SelectStub).exists()).toBe(false);
        expect(wrapper.get('a').attributes('href')).toBe('/blogger/stats');
    });

    it('restores a previously selected variant from local storage', () => {
        localStorage.setItem('nav-variant:/admin/stats', 'blogger');

        const wrapper = mountNavigation();

        expect(wrapper.findComponent(SelectStub).attributes('data-model-value')).toBe('blogger');
        expect(wrapper.get('a').attributes('href')).toBe('/blogger/stats');
    });

    it('navigates to the selected available variant', async () => {
        const wrapper = mountNavigation();

        wrapper.findComponent(SelectStub).vm.$emit('update:modelValue', 'blogger');
        await wrapper.vm.$nextTick();

        expect(mocks.visit).toHaveBeenCalledWith('/blogger/stats');
        expect(localStorage.getItem('nav-variant:/admin/stats')).toBe('blogger');
    });

    it('selects the variant matching the current route', () => {
        mocks.page.url = '/blogger/stats?screen=audience';

        const wrapper = mountNavigation();

        expect(wrapper.findComponent(SelectStub).attributes('data-model-value')).toBe('blogger');
    });
});