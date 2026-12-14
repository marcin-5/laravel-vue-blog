<script lang="ts" setup>
import ThemeManagementForm from '@/components/app/blogger/ThemeManagementForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import type { BreadcrumbItem } from '@/types';
import { dashboard } from '@/routes';
import { index as blogThemeIndex } from '@/routes/blogger/blogs/theme';
import { index as groupThemeIndex } from '@/routes/blogger/groups/theme';
import { index as blogsIndex } from '@/routes/blogs';
import { index as groupsIndex } from '@/routes/blogger/groups/content';
import type { ThemeManagementEntity } from '@/types/blog.types';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    entityType: 'blog' | 'group';
    entities: ThemeManagementEntity[];
    selectedEntity: ThemeManagementEntity | null;
}>();

const { t } = useI18n();
const title = computed(() => t(props.entityType === 'blog' ? 'blogger.theme_management.blog_title' : 'blogger.theme_management.group_title'));
const sectionTitle = computed(() => t(props.entityType === 'blog' ? 'blogger.breadcrumb.index' : 'blogger.breadcrumb.groups'));
const sectionHref = computed(() => (props.entityType === 'blog' ? blogsIndex.url() : groupsIndex.url()));
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: t('blogger.breadcrumb.dashboard'), href: dashboard.url() },
    { title: sectionTitle.value, href: sectionHref.value },
    { title: title.value, href: props.entityType === 'blog' ? blogThemeIndex.url() : groupThemeIndex.url() },
]);
</script>

<template>
    <Head :title="title" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <ThemeManagementForm :entities="props.entities" :entity-type="props.entityType" :selected-entity="props.selectedEntity" :title="title" />
    </AppLayout>
</template>