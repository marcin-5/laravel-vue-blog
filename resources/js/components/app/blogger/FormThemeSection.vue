<script lang="ts" setup>
import FormColorField from '@/components/app/blogger/FormColorField.vue';
import FormSelectField from '@/components/app/blogger/FormSelectField.vue';
import ThemeFontScaleControl from '@/components/app/blogger/ThemeFontScaleControl.vue';
import ThemeTransferToolbar from '@/components/app/blogger/ThemeTransferToolbar.vue';
import { useCssVariables } from '@/composables/app/blogger/useCssVariables';
import { NO_ALTERNATIVE_FONT } from '@/constants/fonts';
import { FONT_OPTIONS } from '@/constants/themeSection';
import { type ThemeTranslations, useThemeSection } from '@/composables/app/blogger/useThemeSection';
import { useThemeTransfer } from '@/composables/app/blogger/useThemeTransfer';
import type { ThemeColors } from '@/types/blog.types';
import { useTemplateRef } from 'vue';

interface Props {
    title: string;
    idPrefix: string;
    colors?: ThemeColors;
    errors?: Record<string, string>;
    translations: ThemeTranslations;
}

const DEFAULT_FONT_VALUE = 'inherit';

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'update:colors', value: ThemeColors): void;
}>();

const variantProbe = useTemplateRef<HTMLElement>('variantProbe');

const { variables } = useCssVariables(
    [
        '--background',
        '--foreground',
        '--primary',
        '--primary-foreground',
        '--secondary',
        '--secondary-foreground',
        '--muted-foreground',
        '--border',
        '--link',
        '--link-hover',
        '--breadcrumb-link',
        '--breadcrumb-link-active',
        '--card',
    ],
    variantProbe,
);

const { updateValue, colorFields, fontFields, alternativeFontFields, alternativeFontOptions } = useThemeSection({
    colors: () => props.colors,
    translations: () => props.translations,
    onUpdateColors: (colors) => emit('update:colors', colors),
});

const { resolveThemeVariant, exportTheme, copyTheme, pasteTheme, handleImport } = useThemeTransfer(props, emit);
</script>

<template>
    <div>
        <span ref="variantProbe" :class="resolveThemeVariant()" aria-hidden="true" class="hidden"></span>
        <div class="mb-2 flex items-center justify-between">
            <h4 class="text-sm font-medium opacity-80">{{ props.title }}</h4>
            <ThemeTransferToolbar
                :translations="props.translations"
                @copy="copyTheme"
                @export="exportTheme"
                @import="handleImport"
                @paste="pasteTheme"
            />
        </div>

        <div class="mb-6 grid grid-cols-1 gap-4 border-b border-border pb-6 xl:grid-cols-2">
            <template v-for="field in fontFields" :key="`${props.idPrefix}-${field.idSuffix}`">
                <div class="flex w-full items-end gap-2">
                    <FormSelectField
                        :id="`${props.idPrefix}-${field.idSuffix}`"
                        :font-preview="true"
                        :label="props.translations[field.labelKey] || field.defaultLabel"
                        :model-value="props.colors?.[field.key] || DEFAULT_FONT_VALUE"
                        :options="FONT_OPTIONS"
                        class="grow"
                        @update:model-value="updateValue(field.key, $event.toString())"
                    />
                    <ThemeFontScaleControl
                        v-model="field.scaleValue.value"
                        :correction-label="props.translations.fontScaleCorrection"
                        :scale-max="field.scaleMax"
                        :scale-min="field.scaleMin"
                    />
                </div>

                <FormSelectField
                    v-if="field.additionalField"
                    :id="`${props.idPrefix}-${field.additionalField.idSuffix}`"
                    :label="props.translations[field.additionalField.labelKey] || field.additionalField.defaultLabel"
                    :model-value="props.colors?.[field.additionalField.key] || field.additionalField.defaultValue"
                    :options="field.additionalField.options"
                    class="w-full"
                    @update:model-value="updateValue(field.additionalField!.key, $event.toString())"
                />
            </template>
        </div>

        <div class="mb-6 grid grid-cols-1 gap-4 border-b border-border pb-6 xl:grid-cols-2">
            <div v-for="field in alternativeFontFields" :key="field.key" class="flex w-full items-end gap-2">
                <FormSelectField
                    :id="`${props.idPrefix}-${field.idSuffix}`"
                    :font-preview="true"
                    :label="field.label"
                    :model-value="props.colors?.[field.key] || NO_ALTERNATIVE_FONT"
                    :options="alternativeFontOptions"
                    class="grow"
                    @update:model-value="updateValue(field.key, $event.toString())"
                />
                <ThemeFontScaleControl
                    v-model="field.scaleValue.value"
                    :correction-label="props.translations.fontScaleCorrection"
                    :scale-max="field.scaleMax"
                    :scale-min="field.scaleMin"
                />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
            <FormColorField
                v-for="field in colorFields"
                :id="`${props.idPrefix}-${field.idSuffix}`"
                :key="field.key"
                :error="props.errors?.[field.key]"
                :label="props.translations[field.labelKey] || ''"
                :model-value="props.colors?.[field.key]"
                :placeholder="variables[field.key]"
                :tooltip="props.translations[field.tooltipKey]"
                @update:model-value="updateValue(field.key, $event || '')"
            />
        </div>
    </div>
</template>
