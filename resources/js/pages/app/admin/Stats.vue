<script lang="ts" setup>
import StatsPage from '@/components/app/stats/StatsPage.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { mapStatsPageProps, type StatsPageConfig, type StatsPageInertiaProps } from '@/types/stats';
import { Head } from '@inertiajs/vue3';

import { computed } from 'vue';
import { index as statsIndex } from '@/routes/admin/stats';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps<StatsPageInertiaProps>();

const statsPageConfig: StatsPageConfig = {
    route: statsIndex,
    storageKeyPrefix: 'admin.stats.index',
    showBloggerFilter: true,
    showBloggerColumn: true,
    showRecentReferrers: true,
};

const statsPageProps = computed(() => mapStatsPageProps(props, statsPageConfig));

const breadcrumbs: BreadcrumbItem[] = [{ title: t('admin.stats.title'), href: statsIndex.url() }];
</script>

<template>
    <Head :title="t('admin.stats.title')">
        <!-- Prevent indexing for non-public pages -->
        <template>
            <meta content="noindex, nofollow" name="robots" />
        </template>
    </Head>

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
