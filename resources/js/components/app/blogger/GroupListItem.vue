<script lang="ts" setup>
import BloggerListItem from '@/components/app/blogger/BloggerListItem.vue';
import ItemActionGroup from '@/components/app/blogger/ItemActionGroup.vue';
import { Badge } from '@/components/ui/badge';
import { TooltipButton } from '@/components/ui/tooltip';
import { useGroupItemState } from '@/composables/app/blogger/useGroupItemState';
import type { AdminGroup as Group, AdminPostItem as PostItem, BloggerItemContext, GroupFormData } from '@/types/blog.types';
import { edit as editGroupRoute } from '@/routes/blogger/groups/content';
import { create as createPostRoute } from '@/actions/App/Http/Controllers/Blogger/PostsController';
import { landing as groupLandingRoute } from '@/routes/group';
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps<{ item: Group }>();

const canEdit = computed(() => props.item.can_edit ?? false);
const state = useGroupItemState(() => props.item);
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

function editGroup(): void {
    edit();
    router.visit(editGroupRoute.url(props.item.id));
}

function createPost(): void {
    router.visit(
        createPostRoute.url({
            query: {
                source_type: 'group',
                source_id: props.item.id,
            },
        }),
    );
}

const context = computed<BloggerItemContext<Group, PostItem, GroupFormData>>(() => ({
    item: props.item,
    sourceContext: 'group',
    subtitle: props.item.slug,
    isEditing: isEditing.value,
    isPostsExpanded: isPostsExpanded.value,
    actions: {
        edit: editGroup,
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
    <div :id="`group-${item.id}`">
        <BloggerListItem :context="context">
            <template #actions="{ handleEdit, handleCreatePost, handleTogglePosts, isEditing, isPostsExpanded }">
                <ItemActionGroup
                    :can-edit="canEdit"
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
        </BloggerListItem>
    </div>
</template>
