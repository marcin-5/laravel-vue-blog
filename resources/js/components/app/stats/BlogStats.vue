<script lang="ts" setup>
import type { BlogRow, FilterState, StatsFilterConfig, StatsTableColumn } from '@/types/stats';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import StatsDataSection from './StatsDataSection.vue';

interface Props {
    data: BlogRow[];
    filterConfig: StatsFilterConfig;
    showBloggerColumn?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    showBloggerColumn: false,
});

const model = defineModel<FilterState>({ required: true });
const { t } = useI18n();

const columns = computed<StatsTableColumn<BlogRow>[]>(() => [
    { key: 'name', label: t('stats.columns.blog') },
    { key: 'owner_name', label: t('stats.columns.blogger'), visible: props.showBloggerColumn },
    { key: 'views', secondaryKey: 'total_views', label: t('stats.columns.blog_views') },
    { key: 'post_views', secondaryKey: 'total_post_views', label: t('stats.columns.post_views') },
    { key: 'markdown_views', secondaryKey: 'total_markdown_views', label: t('stats.columns.markdown_views') },
]);
</script>

<template>
    <StatsDataSection
        v-model="model"
        :title="t('stats.sections.blog_views')"
        :columns="columns"
        :data="data"
        :filter-config="filterConfig"
        row-key="blog_id"
    />
</template>
