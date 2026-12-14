<script lang="ts" setup>
import DashboardViewSwitcher from '@/components/app/DashboardViewSwitcher.vue';
import Breadcrumbs from '@/components/app/layout/Breadcrumbs.vue';
import ThemeToggle from '@/components/shared/appearance/ThemeToggle.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { BreadcrumbItemType } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItemType[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();
const isDashboard = computed(() => page.url === dashboard().url);
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>
        <div class="flex flex-1 items-center justify-center">
            <slot name="header-actions" />
            <DashboardViewSwitcher v-if="isDashboard" />
        </div>
        <div class="ml-auto">
            <ThemeToggle />
        </div>
    </header>
</template>
