<script lang="ts" setup>
import PostFormField from '@/components/app/blogger/PostFormField.vue';
import { Input } from '@/components/ui/input';

interface Props {
    id: string;
    label: string;
    error?: string;
    placeholder?: string;
    tooltip?: string;
}

const props = defineProps<Props>();
const modelValue = defineModel<string | null | undefined>();

function handleInput(event: Event) {
    const target = event.target as HTMLInputElement;
    modelValue.value = target.value;
}
</script>

<template>
    <PostFormField :id="props.id" :error="props.error" :label="props.label" :tooltip="props.tooltip" type="custom">
        <div class="flex items-center gap-2">
            <span
                :style="{ backgroundColor: modelValue || props.placeholder || 'transparent' }"
                aria-hidden="true"
                class="h-6 w-9 shrink-0 rounded border border-border"
                data-testid="color-preview"
            ></span>
            <Input
                :id="props.id"
                :placeholder="props.placeholder"
                :model-value="modelValue ?? ''"
                class="w-full rounded border border-border bg-background p-2 text-foreground"
                type="text"
                @input="handleInput"
            />
        </div>
    </PostFormField>
</template>
