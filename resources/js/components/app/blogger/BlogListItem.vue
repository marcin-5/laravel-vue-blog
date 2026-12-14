<script lang="ts" setup>
import BloggerListItem from '@/components/app/blogger/BloggerListItem.vue';
import ItemActionGroup from '@/components/app/blogger/ItemActionGroup.vue';
import { useBlogItemState } from '@/composables/app/blogger/useBlogItemState';
import type { AdminBlog as Blog, AdminPostItem as PostItem, BlogFormData, BloggerItemContext } from '@/types/blog.types';
import { index as recommendedLinksIndex } from '@/routes/blogger/recommended-links';
import { index as tagsIndex } from '@/routes/blogger/tags';
import { edit as editBlogRoute } from '@/routes/blogs';
import { create as createPostRoute } from '@/actions/App/Http/Controllers/Blogger/PostsController';
import { localizedName } from '@/utils/localization';
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

interface Props {
    item: Blog;
}

const props = defineProps<Props>();
const { t } = useI18n();
const state = useBlogItemState(() => props.item);
const {
    isEditing,
    isPostsExpanded,
    cancelCreateExtension,
    cancelEdit,
    cancelEditExtension,
    edit,
    startCreateExtension,
    startEditExtension,
    submitCreateExtension,
    submitEdit,
    submitEditExtension,
    togglePosts,
} = state;

function editBlog(): void {
    edit();
    router.visit(editBlogRoute.url(props.item.id));
}

function createPost(): void {
    router.visit(
        createPostRoute.url({
            query: {
                source_type: 'blog',
                source_id: props.item.id,
            },
        }),
    );
}

const context = computed<BloggerItemContext<Blog, PostItem, BlogFormData>>(() => ({
    item: props.item,
    sourceContext: 'blog',
    subtitle: `/${props.item.slug} · ${props.item.creation_date ?? ''}`,
    isEditing: isEditing.value,
    isPostsExpanded: isPostsExpanded.value,
    actions: {
        edit: editBlog,
        createPost,
        togglePosts,
        cancelEdit,
        submitEdit,
        createExtension: startCreateExtension,
        submitCreateExtension,
        cancelCreateExtension,
        editExtension: startEditExtension,
        submitEditExtension,
        cancelEditExtension,
    },
}));
</script>

<template>
    <div :id="`blog-${item.id}`">
        <BloggerListItem :context="context">
            <template #badges>
                <div v-if="item.categories && item.categories.length" class="mt-1 flex flex-wrap gap-2">
                    <span
                        v-for="cat in item.categories"
                        :key="`badge-${item.id}-${cat.id}`"
                        class="rounded bg-muted px-2 py-0.5 text-xs text-muted-foreground"
                    >
                        {{ localizedName(cat.name) }}
                    </span>
                </div>
            </template>

            <template #actions="{ handleEdit, handleCreatePost, handleTogglePosts, isEditing, isPostsExpanded }">
                <ItemActionGroup
                    :is-editing="isEditing"
                    :is-posts-expanded="isPostsExpanded"
                    :recommended-links-url="recommendedLinksIndex.url(item.id)"
                    :tags-url="tagsIndex.url(item.id)"
                    @edit="handleEdit"
                    @manage-recommended-links="router.visit(recommendedLinksIndex.url(item.id))"
                    @manage-tags="router.visit(tagsIndex.url(item.id))"
                    @create-post="handleCreatePost"
                    @toggle-posts="handleTogglePosts"
                />
            </template>

            <template #no-posts>
                {{ t('blogger.posts.empty') }}
            </template>
        </BloggerListItem>
    </div>
</template>
