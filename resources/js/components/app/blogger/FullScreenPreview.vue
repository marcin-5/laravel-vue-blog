<script lang="ts" setup>
import { type PreviewLayout } from '@/types/blog.types';
import MarkdownPreview from '@/components/app/blogger/MarkdownPreview.vue';
import PostFormField from '@/components/app/blogger/PostFormField.vue';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/composables/shared/appearance/useAppearance';
import { MoonIcon, SunIcon } from '@heroicons/vue/24/outline';
import { useMediaQuery } from '@vueuse/core';
import { FocusScope } from 'reka-ui';
import { computed } from 'vue';

interface Props {
    content: string;
    previewHtml: string;
    previewLayout: PreviewLayout;
    saveButtonLabel: string;
    createButtonLabel?: string;
    cancelButtonLabel: string;
    toggleLayoutButtonLabel: string;
    exitPreviewButtonLabel: string;
    previewModeTitleLabel: string;
    markdownLabel: string;
    previewLabel: string;
    markdownPlaceholder?: string;
    hint?: string;
    isEdit: boolean;
    isProcessing?: boolean;
    hideSaveButton?: boolean;
}

interface Emits {
    (e: 'update:content', value: string): void;
    (e: 'input', value: string): void;
    (e: 'save'): void;
    (e: 'cancel'): void;
    (e: 'exit'): void;
    (e: 'layout', value: PreviewLayout): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

// Theme management
const { appearance, updateAppearance } = useAppearance();
const isSystemDark = useMediaQuery('(prefers-color-scheme: dark)');
const isDarkMode = computed(() => {
    if (appearance.value === 'system') {
        return isSystemDark.value;
    }
    return appearance.value === 'dark';
});

function toggleTheme() {
    updateAppearance(isDarkMode.value ? 'light' : 'dark');
}

function handleInput(value: string) {
    emit('input', value);
}

function toggleLayout() {
    const newLayout = props.previewLayout === 'vertical' ? 'horizontal' : 'vertical';
    emit('layout', newLayout);
}

function handleExit() {
    emit('exit');
}

function handleSave() {
    emit('save');
}

function handleCancel() {
    emit('cancel');
}
</script>

<template>
    <Teleport to="body">
        <FocusScope as-child loop trapped>
            <div
                class="pointer-events-auto fixed inset-0 z-50 flex h-dvh flex-col overflow-hidden bg-background text-foreground"
                data-dismissable-layer=""
            >
                <div class="z-10 flex shrink-0 items-center justify-between border-b border-border bg-background p-4">
                    <h2 class="text-lg font-semibold">{{ props.previewModeTitleLabel }}</h2>
                    <div class="flex gap-2">
                        <Button v-if="!props.hideSaveButton" :disabled="props.isProcessing" type="button" variant="constructive" @click="handleSave">
                            {{ props.isEdit ? props.saveButtonLabel : props.createButtonLabel || props.saveButtonLabel }}
                        </Button>
                        <Button type="button" variant="destructive" @click="handleCancel">{{ props.cancelButtonLabel }}</Button>
                        <Button type="button" variant="toggle" @click="toggleLayout">
                            {{ props.toggleLayoutButtonLabel }}
                        </Button>
                        <Button class="flex items-center gap-2" type="button" variant="toggle" @click="toggleTheme">
                            <SunIcon v-if="isDarkMode" class="h-4 w-4" />
                            <MoonIcon v-else class="h-4 w-4" />
                        </Button>
                        <Button type="button" variant="exit" @click="handleExit">{{ props.exitPreviewButtonLabel }}</Button>
                    </div>
                </div>
                <div class="min-h-0 flex-1 overflow-auto p-4">
                    <div :class="props.previewLayout === 'vertical' ? 'flex h-full min-h-0 gap-4' : 'flex h-full min-h-0 flex-col gap-4'">
                        <div :class="props.previewLayout === 'vertical' ? 'w-1/2 min-w-0' : 'h-1/2 min-h-0 overflow-auto'">
                            <PostFormField
                                class="flex h-full min-h-0 flex-col"
                                id="fullscreen-markdown"
                                :auto-size="true"
                                :hint="props.hint"
                                :input-class="'min-h-0 flex-1 resize-none font-mono text-sm'"
                                :label="props.markdownLabel"
                                :model-value="props.content"
                                :placeholder="props.markdownPlaceholder"
                                type="textarea"
                                @input="handleInput"
                                @update:model-value="(value: string | null) => emit('update:content', value ?? '')"
                            />
                        </div>
                        <div :class="props.previewLayout === 'vertical' ? 'w-1/2 min-w-0' : 'h-1/2 min-h-0 overflow-auto'">
                            <h3 class="mb-2 text-sm font-medium">{{ props.previewLabel }}</h3>
                            <MarkdownPreview :html="props.previewHtml" class="h-full" />
                        </div>
                    </div>
                </div>
            </div>
        </FocusScope>
    </Teleport>
</template>
