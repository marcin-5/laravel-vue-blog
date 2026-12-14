<script lang="ts" setup>
import AppContent from '@/components/app/layout/AppContent.vue';
import AppShell from '@/components/app/layout/AppShell.vue';
import AppSidebar from '@/components/app/layout/AppSidebar.vue';
import AppSidebarHeader from '@/components/app/layout/AppSidebarHeader.vue';
import HeadSEO from '@/components/shared/seo/HeadSEO.vue';
import type { BreadcrumbItemType } from '@/types';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <HeadSEO />
    <AppShell variant="sidebar">
        <AppSidebar class="text-foreground" />
        <AppContent class="overflow-x-hidden text-primary" variant="sidebar">
            <AppSidebarHeader :breadcrumbs="breadcrumbs">
                <template #header-actions>
                    <slot name="header-actions" />
                </template>
            </AppSidebarHeader>
            <slot />
        </AppContent>
    </AppShell>
</template>
