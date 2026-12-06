<script lang="ts" setup>
import { Button } from '@/components/ui/button';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { Info } from '@lucide/vue';
import { computed } from 'vue';

interface Props {
    title: string;
    columns: string[];
    rows: Record<string, unknown>[];
}

const props = defineProps<Props>();

const rowCells = computed(() => props.rows.map((row) => Object.entries(row)));
</script>

<template>
    <TooltipProvider>
        <Tooltip :delay-duration="0">
            <TooltipTrigger as-child>
                <Button class="ml-2 flex items-center justify-center text-muted-foreground hover:text-foreground" type="button" variant="ghost">
                    <Info class="h-4 w-4" />
                </Button>
            </TooltipTrigger>
            <TooltipContent class="max-w-xs" side="top">
                <div class="space-y-2">
                    <p class="font-semibold">{{ title }}</p>
                    <div :style="{ gridTemplateColumns: `repeat(${columns.length}, minmax(0, 1fr))` }" class="grid gap-x-4 text-xs">
                        <template v-for="column in columns" :key="column">
                            <div class="font-medium text-muted-foreground">{{ column }}</div>
                        </template>
                        <!-- Rows are read-only tooltip data without an id and never reorder, so the index is a stable key -->
                        <template v-for="(cells, index) in rowCells" :key="index">
                            <template v-for="[column, value] in cells" :key="column">
                                <div>{{ value }}</div>
                            </template>
                        </template>
                    </div>
                </div>
            </TooltipContent>
        </Tooltip>
    </TooltipProvider>
</template>
