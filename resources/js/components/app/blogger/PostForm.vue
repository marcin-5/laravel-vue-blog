<script lang="ts" setup>
import FormSubmitActions from '@/components/app/blogger/FormSubmitActions.vue';
import MarkdownPreviewSection from '@/components/app/blogger/MarkdownPreviewSection.vue';
import PostCoreFields from '@/components/app/blogger/PostCoreFields.vue';
import PostLinksFields from '@/components/app/blogger/PostLinksFields.vue';
import { useMarkdownPreviewSection } from '@/composables/app/blogger/useMarkdownPreviewSection';
import { usePostFormLinks } from '@/composables/app/blogger/usePostFormLinks';
import { usePostFormLogic } from '@/composables/app/blogger/usePostFormLogic';
import { usePostFormVisibility } from '@/composables/app/blogger/usePostFormVisibility';
import { useBloggerFormTranslations } from '@/composables/app/blogger/useBloggerFormTranslations';
import type { AdminPostItem as PostItem, PostFormData } from '@/types/blog.types';
import type { InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const { actionTranslations, createMarkdownTranslations } = useBloggerFormTranslations();

interface Props {
    post?: PostItem;
    blogId?: number;
    groupId?: number;
    isEdit?: boolean;
    idPrefix?: string;
    form?: InertiaForm<PostFormData>;
}

interface Emits {
    (e: 'submit', form: InertiaForm<PostFormData>): void;
    (e: 'apply', form: InertiaForm<PostFormData>): void;
    (e: 'cancel'): void;
}

const props = withDefaults(defineProps<Props>(), {
    isEdit: false,
    idPrefix: 'post',
});

const emit = defineEmits<Emits>();

// Preview functionality for content
const contentPreview = useMarkdownPreviewSection();

// Preview functionality for summary
const summaryPreview = useMarkdownPreviewSection();

// Form initialization and post/blogId population logic
const { form } = usePostFormLogic({
    post: props.post,
    blogId: props.blogId,
    isEdit: props.isEdit,
    externalForm: props.form,
});

const { isUnlisted, isExtension } = usePostFormVisibility(form);

// Field ID prefix for consistent ID generation in template
const fieldIdPrefix = computed(() => props.idPrefix);

// Translation keys - form-specific labels
const translationKeys = computed(() => ({
    // Form labels
    title: props.isEdit ? t('blogger.post_form.title_label') : t('blogger.post_form.post_title_label'),
    titlePlaceholder: props.isEdit ? '' : t('blogger.post_form.title_placeholder'),
    seoTitle: t('blogger.post_form.seo_title_label'),
    seoTitlePlaceholder: t('blogger.post_form.seo_title_placeholder'),
    excerpt: t('blogger.post_form.excerpt_label'),
    excerptPlaceholder: props.isEdit ? '' : t('blogger.post_form.excerpt_placeholder'),
    summary: t('blogger.post_form.summary_label'),
    summaryPlaceholder: props.isEdit ? '' : t('blogger.post_form.summary_placeholder'),
    content: t('blogger.post_form.content_label'),
    contentPlaceholder: props.isEdit ? '' : t('blogger.post_form.content_placeholder'),
    published: props.isEdit ? t('blogger.post_form.published_label') : t('blogger.post_form.publish_now_label'),

    // Visibility
    unlisted: t('blogger.post_form.unlisted_label'),
    extension: t('blogger.post_form.extension_label'),

    // Comments
    allowComments: t('blogger.post_form.allow_comments_label'),
    commentsMaxDepth: t('blogger.post_form.comments_max_depth_label'),
    commentsMaxDepthHint: t('blogger.post_form.comments_max_depth_hint'),

    // Characters hint
    characters: t('blogger.post_form.characters'),
}));

const contentTranslations = createMarkdownTranslations();
const summaryTranslations = createMarkdownTranslations();

const relatedPostsTranslations = computed(() => ({
    label: t('blogger.post_form.related_posts_label'),
    addItem: t('blogger.post_form.add_related_post'),
    blogId: t('blogger.post_form.related_post_blog'),
    postId: t('blogger.post_form.related_post_id'),
    reason: t('blogger.post_form.related_post_reason'),
}));

const externalLinksTranslations = computed(() => ({
    label: t('blogger.post_form.external_links_label'),
    addItem: t('blogger.post_form.add_external_link'),
    updateItem: t('blogger.post_form.update_external_link'),
    title: t('blogger.post_form.external_link_title'),
    url: t('blogger.post_form.external_link_url'),
    description: t('blogger.post_form.external_link_description'),
    reason: t('blogger.post_form.external_link_reason'),
}));

const {
    externalLinksErrors,
    addRelatedPost,
    removeRelatedPost,
    addExternalLink,
    removeExternalLink,
    updateExternalLink,
} = usePostFormLinks(form);

// Event handlers
const handleSubmit = () => emit('submit', form);
const handleApply = () => emit('apply', form);
const handleCancel = () => emit('cancel');

const handleToggleContentPreview = () => contentPreview.togglePreview(form.content);

const handleToggleContentFullPreview = () => contentPreview.toggleFullPreview(form.content);

const handleContentInput = (value: string) => contentPreview.handleInput(value, contentPreview.isPreviewVisible.value);

const handleToggleSummaryPreview = () => summaryPreview.togglePreview(form.summary);

const handleToggleSummaryFullPreview = () => summaryPreview.toggleFullPreview(form.summary);

const handleSummaryInput = (value: string) => summaryPreview.handleInput(value, summaryPreview.isPreviewVisible.value);

const tagsBlogId = computed(() => props.post?.blog_id ?? form.blog_id ?? 0);
</script>

<template>
    <div class="mt-4 border-t pt-4">
        <form class="space-y-4" @submit.prevent="handleSubmit">
            <PostCoreFields
                v-model:form="form"
                v-model:unlisted="isUnlisted"
                v-model:extension="isExtension"
                :group-id="props.groupId"
                :id-prefix="fieldIdPrefix"
                :translations="translationKeys"
            />

            <MarkdownPreviewSection
                :id="`${fieldIdPrefix}-content`"
                v-model="form.content"
                :error="form.errors.content"
                :hint="`${form.content?.length || 0} ${translationKeys.characters}`"
                :is-edit="props.isEdit"
                :is-full-preview="contentPreview.isFullPreview.value"
                :is-preview-mode="contentPreview.isPreviewMode.value"
                :is-processing="form.processing"
                :label="translationKeys.content"
                :placeholder="translationKeys.contentPlaceholder"
                :preview-html="contentPreview.previewHtml.value"
                :preview-layout="contentPreview.previewLayout.value"
                :translations="contentTranslations"
                storage-key="post.content"
                @cancel="handleCancel"
                @input="handleContentInput"
                @submit="handleSubmit"
                @set-layout="contentPreview.setLayout"
                @toggle-full-preview="handleToggleContentFullPreview"
                @toggle-preview="handleToggleContentPreview"
            />

            <MarkdownPreviewSection
                v-if="!isExtension"
                :id="`${fieldIdPrefix}-summary`"
                v-model="form.summary"
                :error="form.errors.summary"
                :is-edit="props.isEdit"
                :is-full-preview="summaryPreview.isFullPreview.value"
                :is-preview-mode="summaryPreview.isPreviewMode.value"
                :is-processing="form.processing"
                :label="translationKeys.summary"
                :placeholder="translationKeys.summaryPlaceholder"
                :preview-html="summaryPreview.previewHtml.value"
                :preview-layout="summaryPreview.previewLayout.value"
                :translations="summaryTranslations"
                storage-key="post.summary"
                @cancel="handleCancel"
                @input="handleSummaryInput"
                @submit="handleSubmit"
                @set-layout="summaryPreview.setLayout"
                @toggle-full-preview="handleToggleSummaryFullPreview"
                @toggle-preview="handleToggleSummaryPreview"
            />

            <PostLinksFields
                v-if="!isExtension"
                v-model:form="form"
                :group-id="props.groupId"
                :id-prefix="fieldIdPrefix"
                :current-post-id="props.post?.id"
                :tags-blog-id="tagsBlogId"
                :external-links-errors="externalLinksErrors"
                :related-posts-translations="relatedPostsTranslations"
                :external-links-translations="externalLinksTranslations"
                @add-related-post="addRelatedPost"
                @remove-related-post="removeRelatedPost"
                @add-external-link="addExternalLink"
                @remove-external-link="removeExternalLink"
                @update-external-link="updateExternalLink"
            />

            <FormSubmitActions
                :is-edit="props.isEdit"
                :is-processing="form.processing"
                :translations="actionTranslations"
                @apply="handleApply"
                @cancel="handleCancel"
                @submit="handleSubmit"
            />
        </form>
    </div>
</template>
