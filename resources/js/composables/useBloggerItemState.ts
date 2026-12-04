import type { BlogFormData, GroupFormData, InertiaForm, ManageableItem } from '@/types/blog.types';
import type { MaybeRefOrGetter, Ref } from 'vue';
import { computed, toValue } from 'vue';
import { usePostForm } from './usePostForm';
import { useUIState } from './useUIState';

export interface BloggerEntityState<TEntity extends ManageableItem, TFormData extends BlogFormData | GroupFormData = GroupFormData> {
    editingId: Ref<number | null>;
    editForm: Pick<InertiaForm<TFormData>, 'reset'>;
    startEdit(entity: TEntity): void;
    cancelEdit(): void;
    submitEdit(entity: TEntity): void;
}

export interface UseBloggerItemStateOptions<TEntity extends ManageableItem, TFormData extends BlogFormData | GroupFormData = GroupFormData> {
    item: MaybeRefOrGetter<TEntity>;
    entityState?: BloggerEntityState<TEntity, TFormData>;
}

export function useBloggerItemState<TEntity extends ManageableItem, TFormData extends BlogFormData | GroupFormData = GroupFormData>({
    item,
    entityState,
}: UseBloggerItemStateOptions<TEntity, TFormData>) {
    const postState = usePostForm();
    const uiState = useUIState();
    const getItem = () => toValue(item);

    const isEditing = computed(() => entityState?.editingId.value === getItem().id);
    const isPostsExpanded = computed(() => uiState.expandedPostsForId.value === getItem().id);

    function resetEntityEdit() {
        if (entityState) {
            entityState.editingId.value = null;
            entityState.editForm.reset();
        }
    }

    function resetExtensionFormState() {
        postState.creatingExtensionForId.value = null;
        postState.editingExtensionId.value = null;
    }

    function edit() {
        resetExtensionFormState();
        uiState.expandedPostsForId.value = null;
        entityState?.startEdit(getItem());
    }

    function togglePosts() {
        resetEntityEdit();
        resetExtensionFormState();
        uiState.togglePosts(getItem());
    }

    return {
        ...postState,
        ...uiState,
        isEditing,
        isPostsExpanded,
        edit,
        togglePosts,
        cancelEdit: () => entityState?.cancelEdit(),
        submitEdit: () => entityState?.submitEdit(getItem()),
    };
}
