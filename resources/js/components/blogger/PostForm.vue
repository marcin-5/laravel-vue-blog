<script lang="ts" setup>
import FormCheckboxField from '@/components/blogger/FormCheckboxField.vue';
import FormNumberField from '@/components/blogger/FormNumberField.vue';
import FormSubmitActions from '@/components/blogger/FormSubmitActions.vue';
import MarkdownPreviewSection from '@/components/blogger/MarkdownPreviewSection.vue';
import PostExternalLinksSection from '@/components/blogger/PostExternalLinksSection.vue';
import PostFormField from '@/components/blogger/PostFormField.vue';
import PostRelatedPostsSection from '@/components/blogger/PostRelatedPostsSection.vue';
import PostTagsSelector from '@/components/blogger/PostTagsSelector.vue';
import { useMarkdownPreviewSection } from '@/composables/useMarkdownPreviewSection';
import { usePostFormLogic } from '@/composables/usePostFormLogic';
import { useSeoLengthClasses } from '@/composables/useSeoLengthClasses';
import { useBloggerFormTranslations } from '@/composables/useBloggerFormTranslations';
import type { AdminPostItem as PostItem, PostFormData, PostVisibility } from '@/types/blog.types';
import { update as updatePostRoute } from '@/routes/posts';
import type { InertiaForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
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

// Visibility computed properties
const createVisibilityComputed = (value: PostVisibility) =>
    computed({
        get: () => form.visibility === value,
        set: (v: boolean) => {
            form.visibility = v ? value : 'public';
        },
    });

const isUnlisted = createVisibilityComputed('unlisted');
const isExtension = createVisibilityComputed('extension');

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

const externalLinksErrors = computed(() => {
    if (!form.errors) return {};

    const errors: Record<string, string> = {};
    Object.keys(form.errors).forEach((key) => {
        if (key.startsWith('external_links.')) {
            const error = form.errors[key as keyof PostFormData];

            if (typeof error === 'string') {
                errors[key] = error;
            }
        }
    });
    return errors;
});

const addRelatedPost = (item: { blog_id: number; related_post_id: number; reason: string }) => {
    form.related_posts.push({
        blog_id: item.blog_id,
        related_post_id: item.related_post_id,
        reason: item.reason,
        display_order: form.related_posts.length,
    });
};

const removeRelatedPost = (index: number) => {
    form.related_posts.splice(index, 1);
};

const addExternalLink = (item: { title: string; url: string; description: string; reason: string }) => {
    form.external_links.push({
        title: item.title,
        url: item.url,
        description: item.description,
        reason: item.reason,
        display_order: form.external_links.length,
    });
};

const removeExternalLink = (index: number) => {
    form.external_links.splice(index, 1);
};

const updateExternalLink = (index: number, item: { title: string; url: string; description: string; reason: string }) => {
    form.external_links[index] = {
        ...form.external_links[index],
        ...item,
    };
};

// Watcher for isExtension to clear fields when true
watch(isExtension, (newValue) => {
    if (newValue) {
        form.seo_title = '';
        form.excerpt = '';
        form.summary = '';
        form.related_posts = [];
        form.external_links = [];
        form.tags = [];
    }
});

// Event handlers
const handleSubmit = () => emit('submit', form);
const handleApply = () => {
    form.patch(updatePostRoute.patch(props.post?.id ?? 0).url, {
        preserveScroll: true,
        preserveState: true,
    });
};
const handleCancel = () => emit('cancel');

const handleToggleContentPreview = () => contentPreview.togglePreview(form.content);

const handleToggleContentFullPreview = () => contentPreview.toggleFullPreview(form.content);

const handleContentInput = (value: string) => contentPreview.handleInput(value, contentPreview.isPreviewVisible.value);

const handleToggleSummaryPreview = () => summaryPreview.togglePreview(form.summary);

const handleToggleSummaryFullPreview = () => summaryPreview.toggleFullPreview(form.summary);

const handleSummaryInput = (value: string) => summaryPreview.handleInput(value, summaryPreview.isPreviewVisible.value);

// helpers for SEO data length validation
const { getRangeClass, getThresholdClass } = useSeoLengthClasses();
</script>

<template>
    <div class="mt-4 border-t pt-4">
        <form class="space-y-4" @submit.prevent="handleSubmit">
            <div class="flex flex-wrap items-center gap-4">
                <FormCheckboxField :id="`${fieldIdPrefix}-published`" v-model="form.is_published" :label="translationKeys.published" />

                <FormCheckboxField :id="`${fieldIdPrefix}-unlisted`" v-model="isUnlisted" :label="translationKeys.unlisted" />

                <FormCheckboxField :id="`${fieldIdPrefix}-extension`" v-model="isExtension" :label="translationKeys.extension" />

                <FormCheckboxField
                    v-if="!isExtension"
                    :id="`${fieldIdPrefix}-allow-comments`"
                    v-model="form.allow_comments"
                    :label="translationKeys.allowComments"
                />
            </div>

            <div v-if="!isExtension && form.allow_comments" class="max-w-xs">
                <FormNumberField
                    :id="`${fieldIdPrefix}-comments-max-depth`"
                    v-model="form.comments_max_depth"
                    :error="form.errors?.comments_max_depth"
                    :hint="translationKeys.commentsMaxDepthHint"
                    :label="translationKeys.commentsMaxDepth"
                    :max="100"
                    :min="0"
                />
            </div>

            <PostFormField
                :id="`${fieldIdPrefix}-title`"
                v-model="form.title"
                :error="form.errors?.title"
                :hint="`${form.title?.length || 0} ${translationKeys.characters}`"
                :input-class="getRangeClass(form.title, 50, 60)"
                :label="translationKeys.title"
                :placeholder="translationKeys.titlePlaceholder"
                required
                type="input"
            />

            <template v-if="!isExtension">
                <PostFormField
                    v-if="!props.groupId && !form.group_id"
                    :id="`${fieldIdPrefix}-seo-title`"
                    v-model="form.seo_title"
                    :error="form.errors?.seo_title"
                    :hint="`${form.seo_title?.length || 0} ${translationKeys.characters}`"
                    :input-class="getRangeClass(form.seo_title, 50, 60)"
                    :label="translationKeys.seoTitle"
                    :placeholder="translationKeys.seoTitlePlaceholder"
                    type="input"
                />

                <PostFormField
                    :id="`${fieldIdPrefix}-excerpt`"
                    v-model="form.excerpt"
                    :error="form.errors?.excerpt"
                    :hint="`${form.excerpt?.length || 0} ${translationKeys.characters}`"
                    :input-class="getThresholdClass(form.excerpt, 120, 160)"
                    :label="translationKeys.excerpt"
                    :placeholder="translationKeys.excerptPlaceholder"
                    :rows="2"
                    type="textarea"
                />
            </template>

            <MarkdownPreviewSection
                :id="`${fieldIdPrefix}-content`"
                storage-key="post.content"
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
                storage-key="post.summary"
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
                @cancel="handleCancel"
                @input="handleSummaryInput"
                @submit="handleSubmit"
                @set-layout="summaryPreview.setLayout"
                @toggle-full-preview="handleToggleSummaryFullPreview"
                @toggle-preview="handleToggleSummaryPreview"
            />

            <template v-if="!isExtension">
                <PostRelatedPostsSection
                    v-if="!props.groupId && !form.group_id"
                    :current-post-id="props.post?.id"
                    :id-prefix="fieldIdPrefix"
                    :items="form.related_posts"
                    :translations="relatedPostsTranslations"
                    @remove="removeRelatedPost"
                    @add-item="addRelatedPost"
                />

                <PostExternalLinksSection
                    :errors="externalLinksErrors"
                    :id-prefix="fieldIdPrefix"
                    :items="form.external_links"
                    :translations="externalLinksTranslations"
                    @remove="removeExternalLink"
                    @add-item="addExternalLink"
                    @update-item="updateExternalLink"
                />

                <PostTagsSelector
                    v-if="!props.groupId && !form.group_id && (props.post?.blog_id || form.blog_id)"
                    v-model="form.tags"
                    :blog-id="props.post?.blog_id ?? form.blog_id ?? 0"
                    :id-prefix="fieldIdPrefix"
                />
            </template>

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
