<script lang="ts" setup>
import AppContent from '@/components/app/layout/AppContent.vue';
import AppHeader from '@/components/app/layout/AppHeader.vue';
import AppShell from '@/components/app/layout/AppShell.vue';
import type { BreadcrumbItemType } from '@/types';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell class="flex-col">
        <AppHeader :breadcrumbs="breadcrumbs" />
        <AppContent>
            <slot />
        </AppContent>
    </AppShell>
</template>
