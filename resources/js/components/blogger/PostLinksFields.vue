<script lang="ts" setup>
import PostExternalLinksSection from '@/components/blogger/PostExternalLinksSection.vue';
import PostRelatedPostsSection from '@/components/blogger/PostRelatedPostsSection.vue';
import PostTagsSelector from '@/components/blogger/PostTagsSelector.vue';
import type { PostFormData } from '@/types/blog.types';
import type { InertiaForm } from '@inertiajs/vue3';

interface Props {
    idPrefix: string;
    groupId?: number;
    currentPostId?: number;
    tagsBlogId: number;
    externalLinksErrors: Record<string, string>;
    relatedPostsTranslations: {
        label: string;
        addItem: string;
        blogId: string;
        postId: string;
        reason: string;
    };
    externalLinksTranslations: {
        label: string;
        addItem: string;
        updateItem: string;
        title: string;
        url: string;
        description: string;
        reason: string;
    };
}

interface RelatedPostPayload {
    blog_id: number;
    related_post_id: number;
    reason: string;
}

interface ExternalLinkPayload {
    title: string;
    url: string;
    description: string;
    reason: string;
}

interface Emits {
    (e: 'add-related-post', item: RelatedPostPayload): void;
    (e: 'remove-related-post', index: number): void;
    (e: 'add-external-link', item: ExternalLinkPayload): void;
    (e: 'remove-external-link', index: number): void;
    (e: 'update-external-link', index: number, item: ExternalLinkPayload): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();
const form = defineModel<InertiaForm<PostFormData>>('form', { required: true });
</script>

<template>
    <div class="space-y-4">
        <PostRelatedPostsSection
            v-if="!props.groupId && !form.group_id"
            :current-post-id="props.currentPostId"
            :id-prefix="props.idPrefix"
            :items="form.related_posts"
            :translations="props.relatedPostsTranslations"
            @remove="emit('remove-related-post', $event)"
            @add-item="emit('add-related-post', $event)"
        />

        <PostExternalLinksSection
            :errors="props.externalLinksErrors"
            :id-prefix="props.idPrefix"
            :items="form.external_links"
            :translations="props.externalLinksTranslations"
            @remove="emit('remove-external-link', $event)"
            @add-item="emit('add-external-link', $event)"
            @update-item="(index, item) => emit('update-external-link', index, item)"
        />

        <PostTagsSelector
            v-if="form.tags?.length > 0 && !props.groupId && !form.group_id && props.tagsBlogId"
            v-model="form.tags"
            :blog-id="props.tagsBlogId"
            :id-prefix="props.idPrefix"
        />
    </div>
</template>
