<script lang="ts" setup>
import type { FilterState, StatsFilterConfig } from '@/types/stats';
import { STATS_GROUP_BY_OPTIONS, STATS_RANGE_OPTIONS, STATS_ROW_COUNT_OPTIONS } from '@/constants/stats';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import FilterSelect from '@/components/app/shared/FilterSelect.vue';

interface Props {
    config: StatsFilterConfig;
}

const props = defineProps<Props>();

const model = defineModel<FilterState>({ required: true });

const { t } = useI18n();

const updateFilter = <K extends keyof FilterState>(key: K, value: FilterState[K]) => {
    model.value = { ...model.value, [key]: value };
};

const ranges = computed(() => STATS_RANGE_OPTIONS.map((option) => ({ value: option.value, label: t(option.labelKey) })));

const sizes = computed(() => [
    ...STATS_ROW_COUNT_OPTIONS.map((size) => ({ value: size, label: String(size) })),
    { value: 0, label: t('stats.filter_options.size_all') },
]);

const groupOptions = computed(() => STATS_GROUP_BY_OPTIONS.map((option) => ({ value: option.value, label: t(option.labelKey) })));

const visitorTypeOptions = computed(() => [
    { value: 'all', label: t('stats.visitor_types.all') },
    { value: 'bots', label: t('stats.visitor_types.bots') },
    { value: 'anonymous', label: t('stats.visitor_types.anonymous') },
    { value: 'markdown', label: t('stats.visitor_types.markdown') },
]);

const translatedSortOptions = computed(() =>
    props.config.sortOptions.map((opt) => ({
        ...opt,
        label: t(`stats.sort_options.${opt.value}`, opt.label),
    })),
);

const translatedBloggers = computed(() => props.config.bloggers?.map((blogger) => ({ value: blogger.id, label: blogger.name })) ?? []);

const translatedBlogOptions = computed(() => [
    { value: 'all', label: props.config.blogFilterLabel || t('stats.filters.all') },
    ...props.config.blogOptions.map((blog) => ({ value: blog.id, label: blog.name })),
]);
</script>

<template>
    <div class="flex flex-wrap items-end gap-3 rounded-xl border border-sidebar-border/70 p-4">
        <FilterSelect
            v-if="config.showRangeFilter !== false"
            :model-value="model.range"
            :options="ranges"
            :label="t('stats.filters.range')"
            @update:model-value="updateFilter('range', $event as FilterState['range'])"
        />

        <FilterSelect
            :model-value="model.sort"
            :options="translatedSortOptions"
            :label="t('stats.filters.sort')"
            @update:model-value="updateFilter('sort', $event as FilterState['sort'])"
        />

        <FilterSelect
            :model-value="model.size"
            :options="sizes"
            :label="t('stats.filters.size')"
            @update:model-value="updateFilter('size', $event as FilterState['size'])"
        />

        <FilterSelect
            v-if="config.showBloggerFilter"
            :model-value="model.blogger_id"
            :options="translatedBloggers"
            @update:model-value="updateFilter('blogger_id', $event as FilterState['blogger_id'])"
            :label="t('stats.filters.blogger')"
            min-width="min-w-48"
            :placeholder="t('stats.filters.all')"
        />

        <FilterSelect
            v-if="config.showBlogFilter !== false"
            :model-value="model.blog_id"
            :options="translatedBlogOptions"
            @update:model-value="updateFilter('blog_id', $event as FilterState['blog_id'])"
            :placeholder="config.blogFilterLabel"
            :label="t('stats.filters.blog')"
            min-width="min-w-48"
        />

        <FilterSelect
            v-if="config.showVisitorTypeFilter"
            :model-value="model.visitor_type"
            :options="visitorTypeOptions"
            :label="t('stats.filters.visitor_type')"
            @update:model-value="updateFilter('visitor_type', $event as FilterState['visitor_type'])"
        />

        <FilterSelect
            v-if="config.showGroupByFilter"
            :model-value="model.group_by"
            :options="groupOptions"
            :label="t('stats.filters.identify_by')"
            @update:model-value="updateFilter('group_by', $event as FilterState['group_by'])"
        />
    </div>
</template>
