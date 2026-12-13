<script lang="ts" setup>
import type { FilterState, PostRow, StatsFilterConfig, StatsTableColumn } from '@/types/stats';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import StatsDataSection from './StatsDataSection.vue';

interface Props {
    data: PostRow[];
    filterConfig: StatsFilterConfig;
}

defineProps<Props>();

const model = defineModel<FilterState>({ required: true });
const { t } = useI18n();

const columns = computed<StatsTableColumn<PostRow>[]>(() => [
    { key: 'title', label: t('stats.columns.title') },
    { key: 'views', secondaryKey: 'total_views', label: t('stats.columns.consent_views') },
    { key: 'bot_views', secondaryKey: 'total_bot_views', label: t('stats.columns.bot_views') },
    { key: 'anonymous_views', secondaryKey: 'total_anonymous_views', label: t('stats.columns.anonymous_views') },
    { key: 'markdown_views', secondaryKey: 'total_markdown_views', label: t('stats.columns.markdown_views') },
]);
</script>

<template>
    <StatsDataSection
        v-model="model"
        :title="t('stats.sections.post_views')"
        :columns="columns"
        :data="data"
        :filter-config="filterConfig"
        row-key="post_id"
    />
</template>
