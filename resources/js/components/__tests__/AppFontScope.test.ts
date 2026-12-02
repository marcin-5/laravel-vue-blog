import { renderToString } from '@vue/server-renderer';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createSSRApp, h, nextTick } from 'vue';
import AppFontScope from '../AppFontScope.vue';

const mocks = vi.hoisted(() => ({
    page: {
        component: 'public/Blog' as string | undefined,
        props: {
            auth: {
                user: null as null | { font_nav: string | null; font_body: string | null },
            },
        },
    },
    reactivePage: null as any,
}));

vi.mock('@inertiajs/vue3', async () => {
    const { reactive } = await import('vue');

    mocks.reactivePage = reactive(mocks.page);

    return {
        usePage: () => mocks.reactivePage,
    };
});

vi.mock('vue-i18n', () => ({
    useI18n: () => ({ t: (key: string) => key }),
}));

function mountFontScope() {
    return mount(AppFontScope, {
        slots: {
            default: '<p data-test="page-content">Page content</p>',
        },
    });
}

describe('AppFontScope.vue', () => {
    beforeEach(() => {
        mocks.reactivePage.component = 'public/Blog';
        mocks.reactivePage.props.auth.user = null;
    });

    it('keeps the wrapper and slotted content mounted across public and app pages', async () => {
        const wrapper = mountFontScope();
        const fontScopeElement = wrapper.get('.app-font-scope').element;
        const pageContentElement = wrapper.get('[data-test="page-content"]').element;

        expect((fontScopeElement as HTMLElement).style.cssText).toBe('');
        expect(pageContentElement.parentElement).toBe(fontScopeElement);

        mocks.reactivePage.component = 'app/settings/Appearance';
        await nextTick();

        expect(wrapper.get('.app-font-scope').element).toBe(fontScopeElement);
        expect(wrapper.get('[data-test="page-content"]').element).toBe(pageContentElement);

        mocks.reactivePage.component = 'public/Blog';
        await nextTick();

        expect(wrapper.get('.app-font-scope').element).toBe(fontScopeElement);
        expect(wrapper.get('[data-test="page-content"]').element).toBe(pageContentElement);
        expect((fontScopeElement as HTMLElement).style.cssText).toBe('');
    });

    it('applies saved preferences only to private app pages', async () => {
        mocks.reactivePage.component = 'app/settings/Appearance';
        mocks.reactivePage.props.auth.user = {
            font_nav: 'var(--font-inter)',
            font_body: 'var(--font-literata)',
        };

        const wrapper = mountFontScope();
        const fontScope = wrapper.get('.app-font-scope');
        const fontScopeElement = fontScope.element as HTMLElement;

        expect(fontScopeElement.style.getPropertyValue('--font-nav')).toBe('var(--font-inter)');
        expect(fontScopeElement.style.getPropertyValue('--font-nav-default')).toBe('var(--font-inter)');
        expect(fontScopeElement.style.getPropertyValue('--font-body')).toBe('var(--font-literata)');
        expect(fontScopeElement.style.getPropertyValue('--blog-nav-font')).toBe('var(--font-inter)');
        expect(fontScopeElement.style.getPropertyValue('--blog-body-font')).toBe('var(--font-literata)');
        expect(fontScopeElement.style.fontFamily).toBe('var(--font-literata)');

        mocks.reactivePage.component = 'public/Blog';
        await nextTick();

        expect(wrapper.get('.app-font-scope').element).toBe(fontScopeElement);
        expect(fontScopeElement.style.getPropertyValue('--font-nav')).toBe('');

        mocks.reactivePage.component = 'app/settings/Appearance';
        await nextTick();

        expect(wrapper.get('.app-font-scope').element).toBe(fontScopeElement);
        expect(fontScopeElement.style.getPropertyValue('--font-nav')).toBe('var(--font-inter)');
    });

    it('uses the css font defaults when account preferences are unset', () => {
        mocks.reactivePage.component = 'app/dashboard/Index';

        const wrapper = mountFontScope();
        const fontScope = wrapper.get('.app-font-scope');
        const fontScopeElement = fontScope.element as HTMLElement;

        expect(fontScopeElement.style.getPropertyValue('--font-nav')).toBe('var(--font-recursive)');
        expect(fontScopeElement.style.getPropertyValue('--font-body')).toBe('var(--font-figtree)');
    });

    it('renders saved font preferences in the initial ssr markup', async () => {
        mocks.reactivePage.component = 'app/dashboard/Index';
        mocks.reactivePage.props.auth.user = {
            font_nav: 'var(--font-inter)',
            font_body: 'var(--font-literata)',
        };

        const markup = await renderToString(
            createSSRApp({
                render: () => h(AppFontScope, null, { default: () => h('p', 'Private page') }),
            }),
        );

        expect(markup).toContain('class="app-font-scope"');
        expect(markup).toContain('--font-nav:var(--font-inter)');
        expect(markup).toContain('--font-body:var(--font-literata)');
    });

    it('renders safely when the Inertia component name is unavailable', async () => {
        mocks.reactivePage.component = undefined;

        const markup = await renderToString(
            createSSRApp({
                render: () => h(AppFontScope, null, { default: () => h('p', 'Private page') }),
            }),
        );

        expect(markup).toContain('Private page');
        expect(markup).toContain('class="app-font-scope"');
        expect(markup).not.toContain('--font-nav:');
    });
});
