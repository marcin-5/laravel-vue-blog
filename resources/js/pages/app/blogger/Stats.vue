<script lang="ts" setup>
import StatsPage from '@/components/app/stats/StatsPage.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { mapStatsPageProps, type StatsPageConfig, type StatsPageInertiaProps } from '@/types/stats';

import { computed } from 'vue';
import { index as bloggerStatsIndex } from '@/routes/blogger/stats';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps<StatsPageInertiaProps>();

const statsPageConfig: StatsPageConfig = {
    route: bloggerStatsIndex,
    storageKeyPrefix: 'blogger.stats.index',
    showBloggerFilter: false,
};

const statsPageProps = computed(() => mapStatsPageProps(props, statsPageConfig));

const breadcrumbs: BreadcrumbItem[] = [{ title: t('blogger.stats_title'), href: bloggerStatsIndex.url() }];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <StatsPage
            :config="statsPageProps.config"
            :data="statsPageProps.data"
            :filters="statsPageProps.filters"
            :initial-screen="statsPageProps.initialScreen"
            :loaded-screens="statsPageProps.loadedScreens"
            :options="statsPageProps.options"
        />
    </AppLayout>
</template>
