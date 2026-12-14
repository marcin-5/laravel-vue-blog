import { describe, expect, it, vi } from 'vitest';
import { ref } from 'vue';
import { useBloggerItemState } from '../useBloggerItemState';

const mocks = vi.hoisted(() => ({
    postStates: [] as any[],
    uiStates: [] as any[],
}));

vi.mock('../usePostForm', () => ({
    usePostForm: () => mocks.postStates.shift(),
}));

vi.mock('../useUIState', () => ({
    useUIState: () => mocks.uiStates.shift(),
}));

function createPostState() {
    const creatingExtensionForId = ref<number | null>(null);
    const editingExtensionId = ref<number | null>(null);

    return {
        creatingExtensionForId,
        editingExtensionId,
        extensionForm: { reset: vi.fn() },
        extensionEditForm: { reset: vi.fn() },
        startCreateExtension: vi.fn(),
        cancelCreateExtension: vi.fn(),
        submitCreateExtension: vi.fn(),
        startEditExtension: vi.fn(),
        cancelEditExtension: vi.fn(),
        submitEditExtension: vi.fn(),
        resetExtensionForms: vi.fn(() => {
            creatingExtensionForId.value = null;
            editingExtensionId.value = null;
        }),
    };
}

function createUIState() {
    return {
        expandedPostsForId: ref<number | null>(null),
        togglePosts: vi.fn(),
    };
}

function createEntityState() {
    return {
        editingId: ref<number | null>(null),
        editForm: { reset: vi.fn() },
        startEdit: vi.fn(),
        cancelEdit: vi.fn(),
        submitEdit: vi.fn(),
    };
}

function createItem(id: number) {
    return { id, name: `Item ${id}`, slug: `item-${id}`, is_published: true };
}

describe('useBloggerItemState', () => {
    it('uses the latest item when editing or submitting after props change', () => {
        const postState = createPostState();
        const uiState = createUIState();
        const entityState = createEntityState();
        const item = ref(createItem(1));

        mocks.postStates.push(postState);
        mocks.uiStates.push(uiState);

        const state = useBloggerItemState({
            item: () => item.value,
            entityState,
        });
        const updatedItem = { ...createItem(1), name: 'Updated item' };

        item.value = updatedItem;
        state.edit();
        state.submitEdit();

        expect(entityState.startEdit).toHaveBeenCalledWith(updatedItem);
        expect(entityState.submitEdit).toHaveBeenCalledWith(updatedItem);
    });

    it('keeps expanded-post state independent for two list items', () => {
        const firstPostState = createPostState();
        const secondPostState = createPostState();
        const firstUIState = createUIState();
        const secondUIState = createUIState();

        mocks.postStates.push(firstPostState, secondPostState);
        mocks.uiStates.push(firstUIState, secondUIState);

        const first = useBloggerItemState({ item: createItem(1) });
        useBloggerItemState({ item: createItem(2) });

        first.togglePosts();

        expect(firstUIState.togglePosts).toHaveBeenCalledOnce();
        expect(secondUIState.togglePosts).not.toHaveBeenCalled();
    });

    it('resets extension controls before opening an entity editor', () => {
        const postState = createPostState();
        const uiState = createUIState();
        const entityState = createEntityState();

        mocks.postStates.push(postState);
        mocks.uiStates.push(uiState);

        postState.creatingExtensionForId.value = 6;
        postState.editingExtensionId.value = 8;

        const state = useBloggerItemState({
            item: createItem(1),
            entityState,
        });

        state.edit();

        expect(entityState.startEdit).toHaveBeenCalledWith(createItem(1));
        expect(postState.creatingExtensionForId.value).toBeNull();
        expect(postState.editingExtensionId.value).toBeNull();
    });

    it('does not expose inline extension list state', () => {
        const postState = createPostState();
        const uiState = createUIState();
        const entityState = createEntityState();

        mocks.postStates.push(postState);
        mocks.uiStates.push(uiState);

        const state = useBloggerItemState({
            item: createItem(1),
            entityState,
        });

        expect(state).not.toHaveProperty('toggleExtensions');
        expect(uiState).not.toHaveProperty('expandedExtensionsForId');
    });
});
