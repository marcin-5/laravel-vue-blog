<script lang="ts" setup>
import { useMarkdownPreviewSection } from '@/composables/app/blogger/useMarkdownPreviewSection';
import type { MarkdownPreviewTranslations } from '@/types/blog.types';
import MarkdownPreviewSection from './MarkdownPreviewSection.vue';

interface Props {
    id: string;
    storageKey: string;
    error?: string;
    label: string;
    placeholder?: string;
    isEdit?: boolean;
    isProcessing?: boolean;
    translations: MarkdownPreviewTranslations;
}

const props = defineProps<Props>();
const modelValue = defineModel<string | null>({ required: true });
const emit = defineEmits<{
    (e: 'cancel'): void;
}>();

const preview = useMarkdownPreviewSection();

function handleTogglePreview() {
    preview.togglePreview(modelValue.value || '');
}

function handleToggleFullPreview() {
    preview.toggleFullPreview(modelValue.value || '');
}

function handleCancel() {
    emit('cancel');
}
</script>

<template>
    <MarkdownPreviewSection
        :id="props.id"
        :storage-key="props.storageKey"
        v-model="modelValue"
        :error="props.error"
        :is-edit="props.isEdit"
        :is-full-preview="preview.isFullPreview.value"
        :is-preview-mode="preview.isPreviewMode.value"
        :is-processing="props.isProcessing"
        :label="props.label"
        :placeholder="props.placeholder"
        :preview-html="preview.previewHtml.value"
        :preview-layout="preview.previewLayout.value"
        :show-save-button="false"
        :translations="props.translations"
        @cancel="handleCancel"
        @input="(value: string) => preview.handleInput(value || '', preview.isPreviewVisible.value)"
        @set-layout="preview.setLayout"
        @toggle-full-preview="handleToggleFullPreview"
        @toggle-preview="handleTogglePreview"
    />
</template>
