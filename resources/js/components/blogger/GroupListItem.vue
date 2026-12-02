<script lang="ts" setup>
import BloggerListItem from '@/components/blogger/BloggerListItem.vue';
import ItemActionGroup from '@/components/blogger/ItemActionGroup.vue';
import PostForm from '@/components/blogger/PostForm.vue';
import { Badge } from '@/components/ui/badge';
import { TooltipButton } from '@/components/ui/tooltip';
import { useGroupItemState } from '@/composables/useGroupItemState';
import type { AdminGroup as Group, AdminPostItem as PostItem, BloggerItemContext, GroupFormData } from '@/types/blog.types';
import { edit as editGroupRoute } from '@/routes/blogger/groups/content';
import { landing as groupLandingRoute } from '@/routes/group';
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps<{ item: Group }>();

const canEdit = computed(() => props.item.can_edit ?? false);
const state = useGroupItemState(() => props.item);
const {
    editingPostId,
    isCreatingPost,
    isEditing,
    isPostsExpanded,
    postForm: rawPostForm,
    postEditForm,
    cancelCreateExtension,
    cancelCreatePost,
    cancelEdit,
    cancelEditExtension,
    cancelEditPost,
    createPost,
    edit,
    editPost,
    startCreateExtension,
    startEditExtension,
    submitCreateExtension,
    submitCreatePost,
    submitEdit,
    submitEditExtension,
    submitEditPost,
    togglePosts,
} = state;
const postForm = rawPostForm;
function editGroup(): void {
    edit();
    router.visit(editGroupRoute.url(props.item.id));
}

const context = computed<BloggerItemContext<Group, PostItem, GroupFormData>>(() => ({
    item: props.item,
    sourceContext: 'group',
    subtitle: props.item.slug,
    isEditing: isEditing.value,
    isCreatingPost: isCreatingPost.value,
    isPostsExpanded: isPostsExpanded.value,
    editingPostId: editingPostId.value,
    postEditForm,
    actions: {
        edit: editGroup,
        createPost,
        togglePosts,
        editPost,
        cancelEdit,
        cancelCreatePost,
        submitEdit,
        submitCreatePost,
        cancelEditPost,
        submitEditPost,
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
    <BloggerListItem :context="context">
        <template #actions="{ handleEdit, handleCreatePost, handleTogglePosts, isCreatingPost, isEditing, isPostsExpanded }">
            <ItemActionGroup
                :can-edit="canEdit"
                :is-creating-post="isCreatingPost"
                :is-editing="isEditing"
                :is-posts-expanded="isPostsExpanded"
                @edit="handleEdit"
                @create-post="handleCreatePost"
                @toggle-posts="handleTogglePosts"
            >
                <template #prefix>
                    <TooltipButton
                        :tooltip-content="item.is_published ? t('blogger.actions.view_group') : t('blogger.actions.preview_group')"
                        size="icon"
                        variant="ghost"
                        @click="() => router.visit(groupLandingRoute.url(item.slug))"
                    >
                        <Badge class="flex h-8 w-8 items-center justify-center p-0" variant="outline">
                            <span class="text-xs">URL</span>
                        </Badge>
                    </TooltipButton>
                </template>
            </ItemActionGroup>
        </template>

        <template #create-post-form="">
            <div class="mt-4 border-t pt-4">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-sm font-medium">{{ t('blogger.actions.add_post_to') }} {{ item.name }}</h3>
                </div>
                <PostForm :form="postForm" :group-id="item.id" @cancel="cancelCreatePost" @submit="submitCreatePost" />
            </div>
        </template>
    </BloggerListItem>
</template>
