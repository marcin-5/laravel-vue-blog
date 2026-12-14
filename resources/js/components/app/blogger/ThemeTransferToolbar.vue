<script lang="ts" setup>
import { TooltipButton } from '@/components/ui/tooltip';
import type { ThemeTranslations } from '@/composables/app/blogger/useThemeSection';
import { ClipboardPaste, Copy, Download, Upload } from '@lucide/vue';
import { useTemplateRef } from 'vue';

interface Props {
    translations: ThemeTranslations;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    import: [event: Event];
    copy: [];
    paste: [];
    export: [];
}>();

const fileInput = useTemplateRef<HTMLInputElement>('fileInput');

function openFilePicker(): void {
    fileInput.value?.click();
}
</script>

<template>
    <div class="flex gap-1">
        <input ref="fileInput" accept=".json" class="hidden" type="file" @change="emit('import', $event)" />
        <TooltipButton :tooltip-content="props.translations.importTooltip || ''" size="sm" type="button" variant="ghost" @click="openFilePicker">
            <Upload class="h-3.5 w-3.5" />
        </TooltipButton>
        <TooltipButton :tooltip-content="props.translations.copyTooltip || ''" size="sm" type="button" variant="ghost" @click="emit('copy')">
            <Copy class="h-3.5 w-3.5" />
        </TooltipButton>
        <TooltipButton :tooltip-content="props.translations.pasteTooltip || ''" size="sm" type="button" variant="ghost" @click="emit('paste')">
            <ClipboardPaste class="h-3.5 w-3.5" />
        </TooltipButton>
        <TooltipButton :tooltip-content="props.translations.exportTooltip || ''" size="sm" type="button" variant="ghost" @click="emit('export')">
            <Download class="h-3.5 w-3.5" />
        </TooltipButton>
    </div>
</template>
