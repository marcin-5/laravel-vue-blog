<script lang="ts" setup>
import InputError from '@/components/shared/forms/InputError.vue';
import { Input } from '@/components/ui/input';

interface Props {
    id: string;
    label: string;
    error?: string;
    min?: number;
    max?: number;
    step?: number;
    hint?: string;
}

const props = withDefaults(defineProps<Props>(), {
    min: 1,
    max: 100,
    step: 1,
});

const modelValue = defineModel<number>({ required: true });

function handleInput(event: Event) {
    const target = event.target as HTMLInputElement;
    const value = parseInt(target.value, 10);
    modelValue.value = Number.isNaN(value) ? 0 : value;
}
</script>

<template>
    <div>
        <label :for="props.id" class="mb-1 block text-sm font-medium">{{ props.label }}</label>
        <Input
            :id="props.id"
            :max="props.max"
            :min="props.min"
            :step="props.step"
            :model-value="modelValue"
            class="block w-full rounded-md border px-3 py-2"
            type="number"
            @input="handleInput"
        />
        <p v-if="props.hint" class="mt-1 text-xs text-muted-foreground">{{ props.hint }}</p>
        <InputError :message="props.error" />
    </div>
</template>
