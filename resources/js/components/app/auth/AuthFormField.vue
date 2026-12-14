<script lang="ts" setup>
import InputError from '@/components/shared/forms/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({ inheritAttrs: false });

defineProps<{
    id: string;
    label: string;
    error?: string;
    type?: string;
    name?: string;
}>();

const model = defineModel<string>({ required: true });
</script>

<template>
    <div class="grid gap-2">
        <div v-if="$slots.labelAction" class="flex items-center justify-between">
            <Label :for="id">{{ label }}</Label>
            <slot name="labelAction" />
        </div>
        <Label v-else :for="id">{{ label }}</Label>
        <Input :id="id" v-model="model" v-bind="$attrs" :name="name" :type="type" />
        <InputError :message="error" />
    </div>
</template>
