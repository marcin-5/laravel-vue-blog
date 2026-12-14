<script lang="ts" setup>
import PostFormField from '@/components/app/blogger/PostFormField.vue';
import { Button } from '@/components/ui/button';
import { useTextareaRows } from '@/composables/app/blogger/useTextareaRows';

interface Props {
    id: string;
    storageKey: string;
    label: string;
    error?: string;
    hint?: string;
    placeholder?: string;
    previewMode: boolean;
    previewLabel: string;
    closePreviewLabel: string;
    decreaseRowsLabel: string;
    increaseRowsLabel: string;
}

const props = defineProps<Props>();
const modelValue = defineModel<string | null>({ required: true });
const { rows, canDecrease, canIncrease, decrease, increase } = useTextareaRows();
const emit = defineEmits<{
    input: [value: string];
    togglePreview: [content: string];
    rowsAdjusted: [];
}>();

function decreaseRows() {
    decrease();
    emit('rowsAdjusted');
}

function increaseRows() {
    increase();
    emit('rowsAdjusted');
}
</script>

<template>
    <PostFormField
        :id="props.id"
        :error="props.error"
        :hint="props.hint"
        :label="props.label"
        :model-value="modelValue"
        :placeholder="props.placeholder"
        :rows="rows"
        type="textarea"
        @input="(value: string) => emit('input', value)"
        @update:model-value="(value: string | null) => (modelValue = value ?? '')"
    >
        <template #header-actions>
            <div class="flex items-center gap-2">
                <Button :aria-label="props.decreaseRowsLabel" :disabled="!canDecrease" :title="props.decreaseRowsLabel" size="sm" type="button" variant="outline" @click="decreaseRows">−</Button>
                <Button :aria-label="props.increaseRowsLabel" :disabled="!canIncrease" :title="props.increaseRowsLabel" size="sm" type="button" variant="outline" @click="increaseRows">+</Button>
                <Button :variant="props.previewMode ? 'exit' : 'toggle'" size="sm" type="button" @click="emit('togglePreview', modelValue ?? '')">
                    {{ props.previewMode ? props.closePreviewLabel : props.previewLabel }}
                </Button>
            </div>
        </template>
    </PostFormField>
</template>