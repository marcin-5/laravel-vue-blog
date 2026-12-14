<script lang="ts" setup>
import InputError from '@/components/shared/forms/InputError.vue';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { InfoIcon } from '@lucide/vue';

interface Props {
    id: string;
    label: string;
    error?: string;
    placeholder?: string;
    type?: 'input' | 'textarea' | 'custom';
    rows?: number;
    autoSize?: boolean;
    required?: boolean;
    tooltip?: string;
    inputClass?: string;
    hint?: string;
}

const props = withDefaults(defineProps<Props>(), {
    type: 'input',
    rows: 2,
    required: false,
    inputClass: '',
});

const modelValue = defineModel<string | null>({ required: false, default: '' });
const emit = defineEmits<{ input: [value: string] }>();

function handleInput(event: Event) {
    const target = event.target as HTMLInputElement | HTMLTextAreaElement;
    modelValue.value = target.value;
    emit('input', target.value);
}
</script>

<template>
    <div>
        <div class="mb-1 flex items-end justify-between gap-2">
            <label :for="props.id" class="flex items-center gap-1 text-sm font-medium">
                {{ props.label }}
                <span v-if="props.tooltip" :title="props.tooltip" class="cursor-help text-muted-foreground">
                    <InfoIcon :size="14" />
                </span>
            </label>
            <slot name="header-actions" />
        </div>
        <Input
            v-if="props.type === 'input'"
            :id="props.id"
            :class="['block w-full rounded-md border px-3 py-2', props.inputClass]"
            :placeholder="props.placeholder"
            :required="props.required"
            :model-value="modelValue ?? ''"
            type="text"
            @input="handleInput"
        />
        <Textarea
            v-else-if="props.type === 'textarea'"
            :id="props.id"
            :class="['block w-full rounded-md border px-3 py-2', props.inputClass]"
            :model-value="modelValue ?? ''"
            :placeholder="props.placeholder"
            :rows="props.autoSize ? undefined : props.rows"
            @input="handleInput"
        />
        <slot v-else />
        <InputError :message="props.error" />
        <p v-if="props.hint" class="mt-1 text-xs text-muted-foreground">{{ props.hint }}</p>
    </div>
</template>
