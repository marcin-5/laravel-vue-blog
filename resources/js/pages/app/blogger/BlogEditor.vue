<script lang="ts" setup>
import BlogForm from '@/components/app/blogger/BlogForm.vue';
import { Button } from '@/components/ui/button';
import { useBlogFormLogic } from '@/composables/app/blogger/useBlogFormLogic';
import { useToast } from '@/composables/shared/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { Category, EditableBlog } from '@/types/blog.types';
import { dashboard } from '@/routes';
import { create, edit, index as blogsIndex, store, update } from '@/routes/blogs';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { populateFormFromBlog } from '@/utils/blogFormUtils';

const props = defineProps<{
    blog: EditableBlog | null;
    categories: Category[];
    isEdit: boolean;
}>();

const { t, locale } = useI18n();
const { toast } = useToast();
const blogsUrl = blogsIndex.url();
const pageTitle = computed(() =>
    props.isEdit ? t('blogger.create_section.edit_heading', { blog: props.blog?.name }) : t('blogger.create_section.create_heading'),
);
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: t('blogger.breadcrumb.dashboard'), href: dashboard.url() },
    { title: t('blogger.breadcrumb.index'), href: blogsUrl },
    { title: pageTitle.value, href: props.isEdit && props.blog ? edit.url(props.blog.id) : create.url() },
]);

const { form } = useBlogFormLogic({
    blog: props.blog ?? undefined,
    isEdit: props.isEdit,
    defaultLocale: locale.value,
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
    if (props.isEdit && props.blog) {
        form.patch(update.url(props.blog.id), {
            preserveScroll: true,
            onSuccess: (page) => {
                const message = page.flash.success;
                router.visit(blogsUrl, {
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
    if (form.processing || !props.isEdit || !props.blog) {
        return;
    }

    form.patch(update.url(props.blog.id), {
        preserveScroll: true,
        onSuccess: (page) => {
            const updatedBlog = page.props.blog as EditableBlog | undefined;

            if (updatedBlog) {
                populateFormFromBlog(form, updatedBlog, locale.value);
            }

            showSuccessToast(page.flash.success);
        },
    });
}

function returnToBlogs(): void {
    router.visit(blogsUrl);
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="pageTitle" />
        <main class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6">
            <header class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm">
                <h1 class="text-2xl font-semibold tracking-tight">{{ pageTitle }}</h1>
                <Button as-child variant="outline">
                    <Link :href="blogsUrl">
                        <ArrowLeft class="mr-2 size-4" />
                        {{ t('blogger.create_section.back_to_list') }}
                    </Link>
                </Button>
            </header>
            <section class="rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm">
                <BlogForm
                    :blog="props.blog ?? undefined"
                    :categories="props.categories"
                    :form="form"
                    :is-edit="props.isEdit"
                    @apply="applyForm"
                    @cancel="returnToBlogs"
                    @submit="submitForm"
                />
            </section>
        </main>
    </AppLayout>
</template>