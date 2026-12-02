<script lang="ts" setup>
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { AcceptableValue } from 'reka-ui';

interface Option {
    value: string | number;
    label: string;
}

interface Props {
    label: string;
    modelValue: string | number | null | undefined;
    options: Option[];
    placeholder?: string;
    minWidth?: string;
}

const props = withDefaults(defineProps<Props>(), {
    placeholder: undefined,
    minWidth: 'auto',
});

const emit = defineEmits<{
    'update:modelValue': [value: string | number | undefined];
}>();

function updateModelValue(value: AcceptableValue | undefined): void {
    if (value == null || value === 'all') {
        emit('update:modelValue', undefined);

        return;
    }

    const option = props.options.find((item) => item.value.toString() === value.toString());

    emit('update:modelValue', option?.value);
}
</script>

<template>
    <div class="flex flex-col">
        <label class="mb-1 ml-1 text-xs text-muted-foreground">{{ label }}</label>
        <Select
            :model-value="modelValue?.toString() ?? 'all'"
            @update:model-value="updateModelValue"
        >
            <SelectTrigger :class="minWidth !== 'auto' ? minWidth : ''" class="h-9">
                <SelectValue :placeholder="placeholder" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem v-for="opt in options" :key="opt.value" :value="opt.value.toString()">{{ opt.label }}</SelectItem>
            </SelectContent>
        </Select>
    </div>
</template>
