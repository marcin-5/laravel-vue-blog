import FONT_OPTIONS_DATA from '../../data/font-options.json';
import type { ThemeTranslations } from '@/composables/app/blogger/useThemeSection';

export type ScaleKey = '--header-scale' | '--body-scale' | '--motto-scale' | '--excerpt-scale' | '--footer-scale';
export type AlternativeScaleKey = '--header-scale-alternative' | '--body-scale-alternative';

export interface ColorFieldConfig {
    key: string;
    idSuffix: string;
    labelKey: keyof ThemeTranslations;
    tooltipKey: keyof ThemeTranslations;
}

export interface AdditionalSelectFieldConfig {
    key: string;
    idSuffix: string;
    labelKey: keyof ThemeTranslations;
    defaultLabel: string;
    options: typeof MOTTO_STYLE_OPTIONS;
    defaultValue: string;
}

export interface FontFieldDefinition {
    key: string;
    idSuffix: string;
    labelKey: keyof ThemeTranslations;
    defaultLabel: string;
    scaleKey: ScaleKey;
    scaleMin: number;
    scaleMax: number;
    additionalField?: AdditionalSelectFieldConfig;
}

export const DEFAULT_SCALE = 1;
export const PERCENT_MULTIPLIER = 100;
export const DEFAULT_SCALE_MIN = 90;
export const DEFAULT_SCALE_MAX = 120;
const FOOTER_SCALE_MIN = 80;
const FOOTER_SCALE_MAX = 110;

export const FONT_OPTIONS = FONT_OPTIONS_DATA;

export const MOTTO_STYLE_OPTIONS = [
    { label: 'Italic', value: 'italic' },
    { label: 'Normal', value: 'normal' },
] as const;

export const COLOR_FIELD_CONFIG: ColorFieldConfig[] = [
    { key: '--primary', idSuffix: 'primary', labelKey: 'primary', tooltipKey: 'primaryTooltip' },
    { key: '--background', idSuffix: 'background', labelKey: 'background', tooltipKey: 'backgroundTooltip' },
    { key: '--secondary', idSuffix: 'secondary', labelKey: 'secondary', tooltipKey: 'secondaryTooltip' },
    { key: '--foreground', idSuffix: 'foreground', labelKey: 'foreground', tooltipKey: 'foregroundTooltip' },
    {
        key: '--primary-foreground',
        idSuffix: 'primary-fg',
        labelKey: 'primaryForeground',
        tooltipKey: 'primaryForegroundTooltip',
    },
    {
        key: '--muted-foreground',
        idSuffix: 'muted-fg',
        labelKey: 'mutedForeground',
        tooltipKey: 'mutedForegroundTooltip',
    },
    {
        key: '--secondary-foreground',
        idSuffix: 'secondary-fg',
        labelKey: 'secondaryForeground',
        tooltipKey: 'secondaryForegroundTooltip',
    },
    { key: '--border', idSuffix: 'border', labelKey: 'border', tooltipKey: 'borderTooltip' },
    { key: '--link', idSuffix: 'link', labelKey: 'link', tooltipKey: 'linkTooltip' },
    {
        key: '--breadcrumb-link',
        idSuffix: 'breadcrumb-link',
        labelKey: 'breadcrumbLink',
        tooltipKey: 'breadcrumbLinkTooltip',
    },
    { key: '--link-hover', idSuffix: 'link-hover', labelKey: 'linkHover', tooltipKey: 'linkHoverTooltip' },
    {
        key: '--breadcrumb-link-active',
        idSuffix: 'breadcrumb-link-active',
        labelKey: 'breadcrumbLinkActive',
        tooltipKey: 'breadcrumbLinkActiveTooltip',
    },
    { key: '--card', idSuffix: 'card', labelKey: 'card', tooltipKey: 'cardTooltip' },
];

export const FONT_FIELD_DEFINITIONS: FontFieldDefinition[] = [
    {
        key: '--font-header',
        idSuffix: 'font-header',
        labelKey: 'fontHeader',
        defaultLabel: 'Font nagłówków',
        scaleKey: '--header-scale',
        scaleMin: DEFAULT_SCALE_MIN,
        scaleMax: DEFAULT_SCALE_MAX,
    },
    {
        key: '--font-body',
        idSuffix: 'font-body',
        labelKey: 'fontBody',
        defaultLabel: 'Font treści',
        scaleKey: '--body-scale',
        scaleMin: DEFAULT_SCALE_MIN,
        scaleMax: DEFAULT_SCALE_MAX,
    },
    {
        key: '--font-motto',
        idSuffix: 'font-motto',
        labelKey: 'fontMotto',
        defaultLabel: 'Font motto/cytatów',
        scaleKey: '--motto-scale',
        scaleMin: DEFAULT_SCALE_MIN,
        scaleMax: DEFAULT_SCALE_MAX,
        additionalField: {
            key: '--motto-style',
            idSuffix: 'motto-style',
            labelKey: 'mottoStyle',
            defaultLabel: 'Styl motto/cytatów',
            options: MOTTO_STYLE_OPTIONS,
            defaultValue: 'italic',
        },
    },
    {
        key: '--font-excerpt',
        idSuffix: 'font-excerpt',
        labelKey: 'fontExcerpt',
        defaultLabel: 'Font tekstu zachęty',
        scaleKey: '--excerpt-scale',
        scaleMin: DEFAULT_SCALE_MIN,
        scaleMax: DEFAULT_SCALE_MAX,
    },
    {
        key: '--font-footer',
        idSuffix: 'font-footer',
        labelKey: 'fontFooter',
        defaultLabel: 'Font stopki',
        scaleKey: '--footer-scale',
        scaleMin: FOOTER_SCALE_MIN,
        scaleMax: FOOTER_SCALE_MAX,
    },
];
