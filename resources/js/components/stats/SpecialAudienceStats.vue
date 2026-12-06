<script lang="ts" setup>
import type { FilterState, StatsFilterConfig, StatsTableColumn, VisitorRow } from '@/types/stats';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import StatsDataSection from './StatsDataSection.vue';

interface Props {
    data: VisitorRow[];
    filterConfig: StatsFilterConfig;
}

defineProps<Props>();

const model = defineModel<FilterState>({ required: true });
const { t } = useI18n();

const columns = computed<StatsTableColumn<VisitorRow>[]>(() => [
    { key: 'visitor_label', label: t('stats.columns.user_agent') },
    { key: 'blog_views', label: t('stats.columns.blog_views') },
    { key: 'post_views', label: t('stats.columns.post_views') },
    { key: 'lifetime_views', label: t('stats.columns.lifetime_visits') },
    { key: 'last_seen_at', label: t('stats.columns.last_seen'), isDate: true },
]);
</script>

<template>
    <StatsDataSection
        v-model="model"
        :title="t('stats.sections.special_views')"
        :columns="columns"
        :data="data"
        :filter-config="filterConfig"
        :show-separator="false"
        row-key="row_id"
    />
</template>
