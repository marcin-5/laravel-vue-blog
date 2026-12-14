<script lang="ts" setup>
import { Button } from '@/components/ui/button';

defineProps<{
    options: { value: string; label: string }[];
}>();

const model = defineModel<string>({ required: true });
</script>

<template>
    <div class="flex gap-1">
        <Button
            v-for="option in options"
            :key="option.value"
            :class="['h-7 w-auto px-2 text-xs', { 'bg-accent': model === option.value }]"
            size="sm"
            variant="ghost"
            @click="model = option.value"
        >
            {{ option.label }}
        </Button>
    </div>
</template>
