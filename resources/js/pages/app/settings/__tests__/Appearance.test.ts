import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import FONT_OPTIONS_DATA from '../../../../../data/font-options.json';
import Appearance from '../Appearance.vue';

const mocks = vi.hoisted(() => ({
    patch: vi.fn(),
    page: {
        props: {
            locale: 'en',
            auth: {
                user: {
                    font_nav: null as string | null,
                    font_body: null as string | null,
                },
            },
        },
    },
}));

vi.mock('@inertiajs/vue3', () => ({
    Head: { template: '<span />' },
    router: { patch: mocks.patch, post: vi.fn() },
    usePage: () => mocks.page,
}));

vi.mock('@/i18n', () => ({ setLocale: vi.fn() }));
vi.mock('@/components/app/settings/AppearanceTabs.vue', () => ({ default: { template: '<div />' } }));
vi.mock('@/components/app/settings/HeadingSmall.vue', () => ({ default: { template: '<div />' } }));
vi.mock('@/layouts/AppLayout.vue', () => ({ default: { template: '<div><slot /></div>' } }));
vi.mock('@/layouts/settings/Layout.vue', () => ({ default: { template: '<div><slot /></div>' } }));
vi.mock('@/components/ui/select', () => ({
    Select: {
        name: 'Select',
        props: ['modelValue'],
        emits: ['update:modelValue'],
        template: '<div class="select" :data-model-value="modelValue"><slot /></div>',
    },
    SelectContent: { template: '<div><slot /></div>' },
    SelectItem: {
        props: ['value'],
        template: '<div class="select-item" :data-value="value" v-bind="$attrs"><slot /></div>',
    },
    SelectTrigger: { props: ['id'], template: '<div :id="id"><slot /></div>' },
    SelectValue: { template: '<span class="select-value" v-bind="$attrs" />' },
}));
vi.mock('vue-i18n', () => ({ useI18n: () => ({ t: (key: string) => key }) }));

function mountAppearance() {
    return mount(Appearance, {
        global: {
            mocks: {
                $page: mocks.page,
            },
        },
    });
}

describe('Appearance.vue font preferences', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        mocks.page.props.auth.user = {
            font_nav: null,
            font_body: null,
        };
    });

    it('shows saved fonts and uses their font family for selected values and options', () => {
        mocks.page.props.auth.user = {
            font_nav: 'var(--font-inter)',
            font_body: 'var(--font-literata)',
        };

        const wrapper = mountAppearance();
        const selects = wrapper.findAllComponents({ name: 'Select' });

        expect(selects[1].props('modelValue')).toBe('var(--font-inter)');
        expect(selects[2].props('modelValue')).toBe('var(--font-literata)');
        expect(wrapper.find('#font-nav .select-value').attributes('style')).toContain('font-family: var(--font-inter)');
        expect(wrapper.find('#font-body .select-value').attributes('style')).toContain('font-family: var(--font-literata)');

        const fontOption = wrapper.findAll('.select-item').find((item) => item.attributes('data-value') === 'var(--font-inter)');

        expect(fontOption?.text()).toBe('[Sn] Inter');
        expect(fontOption?.attributes('style')).toContain('font-family: var(--font-inter)');
    });

    it('uses the css defaults when no font preferences are saved', () => {
        const wrapper = mountAppearance();
        const selects = wrapper.findAllComponents({ name: 'Select' });

        expect(selects[1].props('modelValue')).toBe('var(--font-recursive)');
        expect(selects[2].props('modelValue')).toBe('var(--font-figtree)');
    });

    it('saves the selected field immediately', () => {
        const wrapper = mountAppearance();
        const selects = wrapper.findAllComponents({ name: 'Select' });

        selects[1].vm.$emit('update:modelValue', 'var(--font-inter)');
        selects[2].vm.$emit('update:modelValue', 'var(--font-literata)');

        expect(mocks.patch).toHaveBeenNthCalledWith(
            1,
            '/settings/appearance',
            { font_nav: 'var(--font-inter)' },
            {
                preserveScroll: true,
                preserveState: true,
            },
        );
        expect(mocks.patch).toHaveBeenNthCalledWith(
            2,
            '/settings/appearance',
            { font_body: 'var(--font-literata)' },
            {
                preserveScroll: true,
                preserveState: true,
            },
        );
        expect(FONT_OPTIONS_DATA).toContainEqual({ label: '[Sn] Inter', value: 'var(--font-inter)' });
    });
});
