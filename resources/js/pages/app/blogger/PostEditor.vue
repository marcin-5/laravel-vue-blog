<script lang="ts" setup>
import PostForm from '@/components/app/blogger/PostForm.vue';
import { Button } from '@/components/ui/button';
import { createFormDataFromPost, populateFormFromPost } from '@/utils/blogFormUtils';
import AppLayout from '@/layouts/AppLayout.vue';
import { useToast } from '@/composables/shared/useToast';
import type { BreadcrumbItem } from '@/types';
import type { AdminPostItem as PostItem, PostEditorSourceContext, PostFormData } from '@/types/blog.types';
import { dashboard } from '@/routes';
import { index as blogsIndex } from '@/routes/blogs';
import { index as groupsIndex } from '@/routes/blogger/groups/content';
import {
    create as createPostRoute,
    edit as editPostRoute,
    store as storePostRoute,
    update as updatePostRoute,
} from '@/actions/App/Http/Controllers/Blogger/PostsController';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import type { InertiaForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    post: PostItem | null;
    isEdit: boolean;
    sourceContext: PostEditorSourceContext;
}>();

const { t } = useI18n();
const { toast } = useToast();
const sourceQuery = {
    source_type: props.sourceContext.type,
    source_id: props.sourceContext.id,
};
const blogId = props.sourceContext.type === 'blog' ? props.sourceContext.id : undefined;
const groupId = props.sourceContext.type === 'group' ? props.sourceContext.id : undefined;
const form = useForm<PostFormData>(createFormDataFromPost(props.post ?? undefined, blogId));

if (!props.isEdit && groupId) {
    form.group_id = groupId;
}

const pageTitle = computed(() => (props.isEdit ? (props.post?.title ?? t('blogger.post_form.title_label')) : t('blogger.actions.add_post')));
const sourceListUrl = computed(() => {
    const listUrl = props.sourceContext.type === 'blog' ? blogsIndex.url() : groupsIndex.url();
    const anchor = props.sourceContext.type === 'blog' ? `blog-${props.sourceContext.id}` : `group-${props.sourceContext.id}`;

    return `${listUrl}#${anchor}`;
});
const sourceListLabel = computed(() => (props.sourceContext.type === 'blog' ? t('blogger.breadcrumb.index') : t('blogger.breadcrumb.groups')));
const returnToListLabel = computed(() =>
    props.sourceContext.type === 'blog' ? t('blogger.create_section.back_to_list') : t('blogger.groups.back_to_list'),
);
const editorUrl = computed(() =>
    props.isEdit && props.post ? editPostRoute.url({ post: props.post.id }, { query: sourceQuery }) : createPostRoute.url({ query: sourceQuery }),
);
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: t('blogger.breadcrumb.dashboard'), href: dashboard.url() },
    { title: sourceListLabel.value, href: sourceListUrl.value },
    { title: pageTitle.value, href: editorUrl.value },
]);

function showSuccessToast(message: unknown): void {
    if (typeof message === 'string') {
        toast({ title: message, variant: 'success' });
    }
}

function submitForm(submittedForm: InertiaForm<PostFormData>): void {
    if (submittedForm.processing) {
        return;
    }

    if (props.isEdit) {
        if (!props.post) {
            return;
        }

        submittedForm.patch(updatePostRoute.url(props.post.id), {
            preserveScroll: true,
            onSuccess: (page) => {
                const message = page.flash.success;
                router.visit(sourceListUrl.value, {
                    onSuccess: () => showSuccessToast(message),
                });
            },
        });
        return;
    }

    submittedForm.post(storePostRoute.url(), {
        preserveScroll: true,
        onSuccess: (page) => {
            const message = page.flash.success;
            router.visit(sourceListUrl.value, {
                onSuccess: () => showSuccessToast(message),
            });
        },
    });
}

function applyForm(submittedForm: InertiaForm<PostFormData>): void {
    if (submittedForm.processing || !props.isEdit || !props.post) {
        return;
    }

    submittedForm.patch(updatePostRoute.url(props.post.id), {
        preserveScroll: true,
        onSuccess: (page) => {
            const updatedPost = page.props.post as PostItem | undefined;

            if (updatedPost) {
                populateFormFromPost(submittedForm, updatedPost);
            }

            showSuccessToast(page.flash.success);
        },
    });
}

function returnToSource(): void {
    router.visit(sourceListUrl.value);
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="pageTitle" />
        <main class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6">
            <header class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm">
                <h1 class="text-2xl font-semibold tracking-tight">{{ pageTitle }}</h1>
                <Button as-child variant="outline">
                    <Link :href="sourceListUrl">
                        <ArrowLeft class="mr-2 size-4" />
                        {{ returnToListLabel }}
                    </Link>
                </Button>
            </header>
            <section class="rounded-xl border border-sidebar-border/70 bg-card p-5 shadow-sm">
                <PostForm
                    :blog-id="blogId"
                    :form="form"
                    :group-id="groupId"
                    :id-prefix="props.isEdit ? `edit-post-${props.post?.id ?? 'new'}` : `create-post-${props.sourceContext.id}`"
                    :is-edit="props.isEdit"
                    :post="props.post ?? undefined"
                    @apply="applyForm"
                    @cancel="returnToSource"
                    @submit="submitForm"
                />
            </section>
        </main>
    </AppLayout>
</template>
