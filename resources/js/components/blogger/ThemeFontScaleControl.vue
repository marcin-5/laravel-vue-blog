<script lang="ts" setup>
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Slider } from '@/components/ui/slider';
import { Settings2 } from '@lucide/vue';

interface Props {
    correctionLabel?: string;
    scaleMin: number;
    scaleMax: number;
}

const props = defineProps<Props>();
const scaleValue = defineModel<number[]>({ required: true });
</script>

<template>
    <Popover>
        <PopoverTrigger as-child>
            <Button class="h-8 w-8 shrink-0" size="icon" variant="ghost">
                <Settings2 class="h-4 w-4" />
            </Button>
        </PopoverTrigger>
        <PopoverContent class="w-64">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium">{{ props.correctionLabel || 'Size correction' }}</span>
                    <span class="font-mono text-xs">{{ scaleValue[0] }}%</span>
                </div>
                <Slider
                    :max="props.scaleMax"
                    :min="props.scaleMin"
                    :model-value="scaleValue"
                    :step="1"
                    @update:model-value="scaleValue = $event as number[]"
                />
            </div>
        </PopoverContent>
    </Popover>
</template>
