<script generic="T extends object" lang="ts" setup>
import type { FilterState, StatsFilterConfig, StatsTableColumn } from '@/types/stats';
import StatsFilters from './StatsFilters.vue';
import StatsSection from './StatsSection.vue';
import StatsTable from './StatsTable.vue';

interface Props {
    title: string;
    columns: StatsTableColumn<T>[];
    data: T[];
    rowKey: keyof T & string;
    infoKey?: keyof T & string;
    filterConfig: StatsFilterConfig;
    showSeparator?: boolean;
}

withDefaults(defineProps<Props>(), {
    infoKey: undefined,
    showSeparator: true,
});

const model = defineModel<FilterState>({ required: true });
</script>

<template>
    <StatsSection :title="title" :show-separator="showSeparator">
        <template #filters>
            <StatsFilters v-model="model" :config="filterConfig" />
        </template>
        <StatsTable :columns="columns" :data="data" :info-key="infoKey" :row-key="rowKey" />
    </StatsSection>
</template>
