<script lang="ts" setup>
import GroupForm from '@/components/blogger/GroupForm.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { AdminGroup as Group, GroupFormData } from '@/types/blog.types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

type EditableGroup = Pick<Group, 'id' | 'name' | 'content' | 'footer' | 'is_published' | 'allow_registration' | 'locale' | 'sidebar' | 'page_size' | 'theme'>;

const props = defineProps<{
    group: EditableGroup | null;
    isEdit: boolean;
}>();

const { t, locale } = useI18n();
const groupsUrl = route('blogger.groups.content.index');
const pageTitle = computed(() =>
    props.isEdit ? t('blogger.groups.edit_heading', { group: props.group?.name }) : t('blogger.groups.create_heading'),
);
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: t('blogger.breadcrumb.dashboard'), href: '/dashboard' },
    { title: t('blogger.breadcrumb.groups'), href: groupsUrl },
    { title: pageTitle.value, href: props.isEdit && props.group ? route('blogger.groups.content.edit', props.group.id) : route('blogger.groups.content.create') },
]);

const form = useForm<GroupFormData>({
    name: props.group?.name ?? '',
    content: props.group?.content ?? null,
    footer: props.group?.footer ?? null,
    is_published: props.group?.is_published ?? false,
    allow_registration: props.group?.allow_registration ?? false,
    locale: props.group?.locale || locale.value,
    sidebar: props.group?.sidebar ?? 0,
    page_size: props.group?.page_size ?? 10,
});

function submitForm(): void {
    if (props.isEdit && props.group) {
        form.patch(route('blogger.groups.content.update', props.group.id), { preserveScroll: true });
        return;
    }

    form.post(route('blogger.groups.content.store'), { preserveScroll: true });
}

function returnToGroups(): void {
    router.visit(groupsUrl);
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="pageTitle" />
        <main class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 sm:p-6">
            <header class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm">
                <h1 class="text-2xl font-semibold tracking-tight">{{ pageTitle }}</h1>
                <Button as-child variant="outline">
                    <Link :href="groupsUrl">
                        <ArrowLeft class="mr-2 size-4" />
                        {{ t('blogger.groups.back_to_list') }}
                    </Link>
                </Button>
            </header>
            <section class="rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm">
                <GroupForm :form="form" :group="props.group ?? undefined" :is-edit="props.isEdit" @cancel="returnToGroups" @submit="submitForm" />
            </section>
        </main>
    </AppLayout>
</template>