<script generic="T extends string | number" lang="ts" setup>
import InputError from '@/components/InputError.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { AcceptableValue } from 'reka-ui';
import { useI18n } from 'vue-i18n';

interface SelectOption<T extends string | number> {
    readonly value: T;
    readonly label: string;
}

interface Props<T extends string | number> {
    id: string;
    label: string;
    modelValue: T;
    options: readonly SelectOption<T>[];
    error?: string;
    fontPreview?: boolean;
}

interface Emits<T extends string | number> {
    (e: 'update:modelValue', value: T): void;
}

const props = defineProps<Props<T>>();
const emit = defineEmits<Emits<T>>();
const { t } = useI18n();

function handleUpdate(value: AcceptableValue): void {
    if (typeof value !== 'string' && typeof value !== 'number') {
        return;
    }

    const selectedOption = props.options.find((option) => option.value.toString() === value.toString());

    if (selectedOption) {
        emit('update:modelValue', selectedOption.value);
    }
}
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label :for="props.id" class="text-xs font-medium opacity-70">{{ props.label }}</label>
        <Select :model-value="props.modelValue.toString()" @update:model-value="handleUpdate">
            <SelectTrigger :id="props.id" class="h-8 w-full">
                <SelectValue :placeholder="t('blogger.form.select_option_placeholder')" :style="props.fontPreview ? { fontFamily: props.modelValue.toString() } : undefined" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem
                    v-for="option in props.options"
                    :key="option.value"
                    :style="props.fontPreview ? { fontFamily: option.value.toString() } : undefined"
                    :value="option.value.toString()"
                >
                    {{ option.label }}
                </SelectItem>
            </SelectContent>
        </Select>
        <InputError :message="props.error" />
    </div>
</template>
