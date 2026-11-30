<script lang="ts" setup>
import { create as createContentGroup } from '@/routes/blogger/groups/content';
import { Button } from '@/components/ui/button';
import GroupList from '@/pages/app/blogger/components/GroupList.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { dashboard } from '@/routes';
import { index as groupsIndex } from '@/routes/blogger/groups/content';
import type { AdminGroup as Group } from '@/types/blog.types';
import { Head, Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const props = defineProps<{ groups: Group[]; canCreate: boolean }>();

const { t } = useI18n();

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('blogger.breadcrumb.dashboard'), href: dashboard.url() },
    { title: t('blogger.breadcrumb.groups'), href: groupsIndex.url() },
];
const createUrl = createContentGroup.url();

function navigateToCreate(): void {
    router.visit(createContentGroup.url());
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="t('blogger.groups.title')" />
        <main class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6">
            <header class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-2xl font-semibold tracking-tight">{{ t('blogger.groups.title') }}</h1>
                <Button v-if="props.canCreate" as-child variant="constructive">
                    <Link :href="createUrl">{{ t('blogger.groups.create_button') }}</Link>
                </Button>
            </header>
            <GroupList :can-create="props.canCreate" :groups="props.groups" @create="navigateToCreate" />
        </main>
    </AppLayout>
</template>
