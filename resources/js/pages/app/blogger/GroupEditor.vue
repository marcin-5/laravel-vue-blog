<script lang="ts" setup>
import GroupForm from '@/components/app/blogger/GroupForm.vue';
import { Button } from '@/components/ui/button';
import { populateFormFromGroup } from '@/utils/blogFormUtils';
import { useToast } from '@/composables/shared/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { AdminGroup as Group, GroupFormData } from '@/types/blog.types';
import { create, edit, index, store, update } from '@/routes/blogger/groups/content';
import { dashboard } from '@/routes';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

type EditableGroup = Pick<Group, 'id' | 'name' | 'content' | 'footer' | 'is_published' | 'allow_registration' | 'locale' | 'sidebar' | 'page_size'>;

const props = defineProps<{
    group: EditableGroup | null;
    isEdit: boolean;
}>();

const { t, locale } = useI18n();
const { toast } = useToast();
const groupsUrl = index.url();
const pageTitle = computed(() =>
    props.isEdit ? t('blogger.groups.edit_heading', { group: props.group?.name }) : t('blogger.groups.create_heading'),
);
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: t('blogger.breadcrumb.dashboard'), href: dashboard.url() },
    { title: t('blogger.breadcrumb.groups'), href: groupsUrl },
    { title: pageTitle.value, href: props.isEdit && props.group ? edit.url(props.group.id) : create.url() },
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

function showSuccessToast(message: unknown): void {
    if (typeof message === 'string') {
        toast({ title: message, variant: 'success' });
    }
}

function submitForm(): void {
    if (form.processing) {
        return;
    }

    if (props.isEdit && props.group) {
        form.patch(update.url(props.group.id), {
            preserveScroll: true,
            onSuccess: (page) => {
                const message = page.flash.success;
                router.visit(groupsUrl, {
                    onSuccess: () => showSuccessToast(message),
                });
            },
        });
        return;
    }

    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: (page) => showSuccessToast(page.flash.success),
    });
}

function applyForm(): void {
    if (form.processing || !props.isEdit || !props.group) {
        return;
    }

    form.patch(update.url(props.group.id), {
        preserveScroll: true,
        onSuccess: (page) => {
            const updatedGroup = page.props.group as Group | undefined;

            if (updatedGroup) {
                populateFormFromGroup(form, updatedGroup, locale.value);
            }

            showSuccessToast(page.flash.success);
        },
    });
}

function returnToGroups(): void {
    router.visit(groupsUrl);
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="pageTitle" />
        <main class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6">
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
                <GroupForm
                    :form="form"
                    :group="props.group ?? undefined"
                    :is-edit="props.isEdit"
                    @apply="applyForm"
                    @cancel="returnToGroups"
                    @submit="submitForm"
                />
            </section>
        </main>
    </AppLayout>
</template>
