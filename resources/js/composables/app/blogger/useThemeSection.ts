import { NO_ALTERNATIVE_FONT } from '@/constants/fonts';
import {
    COLOR_FIELD_CONFIG,
    DEFAULT_SCALE,
    DEFAULT_SCALE_MAX,
    DEFAULT_SCALE_MIN,
    FONT_FIELD_DEFINITIONS,
    FONT_OPTIONS,
    PERCENT_MULTIPLIER,
    type AlternativeScaleKey,
    type ColorFieldConfig,
    type FontFieldDefinition,
    type ScaleKey,
} from '@/constants/themeSection';
import type { ThemeColors } from '@/types/blog.types';
import { computed, toValue, type MaybeRefOrGetter, type WritableComputedRef } from 'vue';

export interface ThemeTranslations {
    background: string;
    backgroundTooltip: string;
    foreground: string;
    foregroundTooltip: string;
    primary: string;
    primaryTooltip: string;
    primaryForeground: string;
    primaryForegroundTooltip: string;
    secondary: string;
    secondaryTooltip: string;
    secondaryForeground: string;
    secondaryForegroundTooltip: string;
    mutedForeground: string;
    mutedForegroundTooltip: string;
    border: string;
    borderTooltip: string;
    link: string;
    linkTooltip: string;
    linkHover: string;
    linkHoverTooltip: string;
    breadcrumbLink: string;
    breadcrumbLinkTooltip: string;
    breadcrumbLinkActive: string;
    breadcrumbLinkActiveTooltip: string;
    card: string;
    cardTooltip: string;
    fontHeader?: string;
    fontBody?: string;
    fontHeaderAlternative?: string;
    fontBodyAlternative?: string;
    fontNone?: string;
    fontMotto?: string;
    fontExcerpt?: string;
    fontFooter?: string;
    fontScaleCorrection?: string;
    mottoStyle?: string;
    footerScale?: string;
    exportTooltip?: string;
    importTooltip?: string;
    importError?: string;
    importSuccess?: string;
    copyTooltip?: string;
    pasteTooltip?: string;
    copyError?: string;
    copySuccess?: string;
    pasteError?: string;
    pasteSuccess?: string;
}

export interface UseThemeSectionOptions {
    colors: MaybeRefOrGetter<ThemeColors | undefined>;
    translations: MaybeRefOrGetter<ThemeTranslations>;
    onUpdateColors: (colors: ThemeColors) => void;
}

interface FontFieldConfig extends FontFieldDefinition {
    scaleValue: WritableComputedRef<number[]>;
}

interface AlternativeFontFieldDefinition {
    key: string;
    idSuffix: string;
    label: string;
    scaleKey: AlternativeScaleKey;
    scaleMin: number;
    scaleMax: number;
}

interface AlternativeFontFieldConfig extends AlternativeFontFieldDefinition {
    scaleValue: WritableComputedRef<number[]>;
}

export function useThemeSection(options: UseThemeSectionOptions) {
    const getColors = (): ThemeColors | undefined => toValue(options.colors);
    const getTranslations = (): ThemeTranslations => toValue(options.translations);

    function updateValue(key: string, value: string) {
        options.onUpdateColors({
            ...(getColors() ?? {}),
            [key]: value,
        });
    }

    function getScaleValue(scaleKey: ScaleKey | AlternativeScaleKey, fallbackScaleKey?: ScaleKey): number {
        const colors = getColors();
        const scale = colors?.[scaleKey] ?? (fallbackScaleKey ? colors?.[fallbackScaleKey] : undefined) ?? String(DEFAULT_SCALE);

        return Number.parseFloat(scale);
    }

    function updateScaleValue(scaleKey: ScaleKey | AlternativeScaleKey, nextScale: number) {
        updateValue(scaleKey, nextScale.toString());
    }

    function createScaleComputed(scaleKey: ScaleKey | AlternativeScaleKey, fallbackScaleKey?: ScaleKey): WritableComputedRef<number[]> {
        return computed({
            get: () => [Math.round(getScaleValue(scaleKey, fallbackScaleKey) * PERCENT_MULTIPLIER)],
            set: ([value]) => updateScaleValue(scaleKey, value / PERCENT_MULTIPLIER),
        });
    }

    const scaleValues: Record<ScaleKey, WritableComputedRef<number[]>> = {
        '--header-scale': createScaleComputed('--header-scale'),
        '--body-scale': createScaleComputed('--body-scale'),
        '--motto-scale': createScaleComputed('--motto-scale'),
        '--excerpt-scale': createScaleComputed('--excerpt-scale'),
        '--footer-scale': createScaleComputed('--footer-scale'),
    };

    const alternativeScaleValues: Record<AlternativeScaleKey, WritableComputedRef<number[]>> = {
        '--header-scale-alternative': createScaleComputed('--header-scale-alternative', '--header-scale'),
        '--body-scale-alternative': createScaleComputed('--body-scale-alternative', '--body-scale'),
    };

    const colorFields = computed<ColorFieldConfig[]>(() => COLOR_FIELD_CONFIG);

    const fontFields = computed<FontFieldConfig[]>(() =>
        FONT_FIELD_DEFINITIONS.map((field) => ({
            ...field,
            scaleValue: scaleValues[field.scaleKey],
        })),
    );

    const alternativeFontFields = computed<AlternativeFontFieldConfig[]>(() => {
        const translations = getTranslations();
        const fieldDefinitions: AlternativeFontFieldDefinition[] = [
            {
                key: '--font-header-alternative',
                idSuffix: 'font-header-alternative',
                label: translations.fontHeaderAlternative ?? '',
                scaleKey: '--header-scale-alternative',
                scaleMin: DEFAULT_SCALE_MIN,
                scaleMax: DEFAULT_SCALE_MAX,
            },
            {
                key: '--font-body-alternative',
                idSuffix: 'font-body-alternative',
                label: translations.fontBodyAlternative ?? '',
                scaleKey: '--body-scale-alternative',
                scaleMin: DEFAULT_SCALE_MIN,
                scaleMax: DEFAULT_SCALE_MAX,
            },
        ];

        return fieldDefinitions.map((field) => ({
            ...field,
            scaleValue: alternativeScaleValues[field.scaleKey],
        }));
    });

    const alternativeFontOptions = computed(() => [
        { label: getTranslations().fontNone ?? '', value: NO_ALTERNATIVE_FONT },
        ...FONT_OPTIONS,
    ]);

    return {
        updateValue,
        colorFields,
        fontFields,
        alternativeFontFields,
        alternativeFontOptions,
    };
}
