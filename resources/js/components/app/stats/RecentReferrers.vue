<script lang="ts" setup>
import FilterSelect from '@/components/app/shared/FilterSelect.vue';
import { STATS_ROW_COUNT_OPTIONS } from '@/constants/stats';
import type { RecentReferrerRow, StatsTableColumn } from '@/types/stats';
import { computed, shallowRef } from 'vue';
import { useI18n } from 'vue-i18n';
import StatsSection from './StatsSection.vue';
import StatsTable from './StatsTable.vue';

type RecentReferrerTableRow = RecentReferrerRow & { rowId: number };

const props = defineProps<{ data: RecentReferrerRow[] }>();

const { t } = useI18n();
const rowCount = shallowRef<number>(STATS_ROW_COUNT_OPTIONS[0]);
const rowCountOptions = STATS_ROW_COUNT_OPTIONS.map((value) => ({ value, label: String(value) }));
const visibleReferrers = computed(() =>
    props.data.slice(0, rowCount.value).map((row, rowId) => ({ ...row, rowId })),
);

const columns = computed<StatsTableColumn<RecentReferrerTableRow>[]>(() => [
    { key: 'origin', label: t('stats.columns.referrer'), format: (row) => row.origin ?? t('stats.no_referrer') },
    { key: 'visited_at', label: t('stats.columns.visited_at'), isDate: true },
]);
</script>

<template>
    <StatsSection :title="t('stats.sections.recent_referrers')">
        <template #filters>
            <div class="flex flex-wrap items-end justify-end gap-3">
                <FilterSelect v-model="rowCount" :label="t('stats.filters.size')" :options="rowCountOptions" />
            </div>
        </template>
        <StatsTable
            :caption="t('stats.sections.recent_referrers')"
            :columns="columns"
            :data="visibleReferrers"
            row-key="rowId"
        />
    </StatsSection>
</template>
