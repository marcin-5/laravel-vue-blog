import type { BlogTheme } from '@/types/blog.types';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import EntityThemeSection from '../EntityThemeSection.vue';

vi.mock('@/components/app/blogger/FormThemeSection.vue', () => ({
    default: {
        name: 'FormThemeSection',
        props: ['colors', 'errors', 'idPrefix'],
        emits: ['update:colors'],
        template: `<button :data-testid="idPrefix" @click="$emit('update:colors', { ...colors, '--updated': idPrefix })" />`,
    },
}));

vi.mock('@/components/ui/tooltip', () => ({
    Tooltip: { template: '<div><slot /></div>' },
    TooltipContent: { template: '<div><slot /></div>' },
    TooltipProvider: { template: '<div><slot /></div>' },
    TooltipTrigger: { template: '<div><slot /></div>' },
}));

vi.mock('@lucide/vue', () => ({
    Info: { template: '<span />' },
}));

const translations = {
    title: 'Theme',
    description: 'Theme description',
    light: 'Light',
    dark: 'Dark',
    advancedHint: 'Advanced settings',
    background: 'Background',
    backgroundTooltip: 'Background tooltip',
    foreground: 'Foreground',
    foregroundTooltip: 'Foreground tooltip',
    primary: 'Primary',
    primaryTooltip: 'Primary tooltip',
    primaryForeground: 'Primary foreground',
    primaryForegroundTooltip: 'Primary foreground tooltip',
    secondary: 'Secondary',
    secondaryTooltip: 'Secondary tooltip',
    secondaryForeground: 'Secondary foreground',
    secondaryForegroundTooltip: 'Secondary foreground tooltip',
    mutedForeground: 'Muted foreground',
    mutedForegroundTooltip: 'Muted foreground tooltip',
    border: 'Border',
    borderTooltip: 'Border tooltip',
    link: 'Link',
    linkTooltip: 'Link tooltip',
    linkHover: 'Link hover',
    linkHoverTooltip: 'Link hover tooltip',
    breadcrumbLink: 'Breadcrumb link',
    breadcrumbLinkTooltip: 'Breadcrumb link tooltip',
    breadcrumbLinkActive: 'Active breadcrumb link',
    breadcrumbLinkActiveTooltip: 'Active breadcrumb link tooltip',
    card: 'Card',
    cardTooltip: 'Card tooltip',
};

describe('EntityThemeSection.vue', () => {
    it('preserves the other variant when either variant changes and keeps field errors scoped', async () => {
        const initialTheme: BlogTheme = {
            light: { '--background': '#ffffff' },
            dark: { '--background': '#111111' },
        };
        const wrapper = mount(EntityThemeSection, {
            props: {
                modelValue: initialTheme,
                errors: {
                    'theme.light.--background': 'Invalid light background',
                    'theme.dark.--background': 'Invalid dark background',
                },
                idPrefix: 'theme-management-group-42',
                translations,
            },
        });
        const themeForms = wrapper.findAllComponents({ name: 'FormThemeSection' });

        expect(themeForms[0].props('idPrefix')).toBe('theme-management-group-42-theme-light');
        expect(themeForms[0].props('errors')).toEqual({ '--background': 'Invalid light background' });
        expect(themeForms[1].props('errors')).toEqual({ '--background': 'Invalid dark background' });

        await themeForms[0].get('button').trigger('click');
        const updatedLightTheme = wrapper.emitted('update:modelValue')?.[0]?.[0] as BlogTheme;

        expect(updatedLightTheme.light).toEqual({
            '--background': '#ffffff',
            '--updated': 'theme-management-group-42-theme-light',
        });
        expect(updatedLightTheme.dark).toEqual(initialTheme.dark);

        await wrapper.setProps({ modelValue: updatedLightTheme });
        await themeForms[1].get('button').trigger('click');
        const updatedDarkTheme = wrapper.emitted('update:modelValue')?.[1]?.[0] as BlogTheme;

        expect(updatedDarkTheme.light).toEqual(updatedLightTheme.light);
        expect(updatedDarkTheme.dark).toEqual({
            '--background': '#111111',
            '--updated': 'theme-management-group-42-theme-dark',
        });
    });
});