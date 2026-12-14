<script lang="ts" setup>
import InputError from '@/components/shared/forms/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

interface Props {
    id: string;
    label: string;
    error?: string;
    additionalInfo?: string;
}

const props = defineProps<Props>();
const modelValue = defineModel<boolean>({ required: true });
</script>

<template>
    <div class="flex flex-col gap-1">
        <div class="flex items-center gap-2">
            <Checkbox
                :id="props.id"
                :model-value="modelValue"
                @update:model-value="(val: boolean | 'indeterminate') => (modelValue = val === true)"
            />
            <Label :for="props.id" class="cursor-pointer">
                {{ props.label }}
            </Label>
            <span v-if="props.additionalInfo" class="text-xs text-muted-foreground">
                {{ props.additionalInfo }}
            </span>
        </div>
        <InputError :message="props.error" />
    </div>
</template>
