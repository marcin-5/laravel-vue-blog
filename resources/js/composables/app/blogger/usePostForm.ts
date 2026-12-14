import { store as storeExtension } from '@/actions/App/Http/Controllers/Blogger/PostExtensionsController';
import { update as updatePost } from '@/actions/App/Http/Controllers/Blogger/PostsController';
import type { ExtensionFormData, PostExtension, AdminPostItem as PostItem } from '@/types/blog.types';
import { useForm } from '@inertiajs/vue3';
import { readonly, ref } from 'vue';

export function usePostForm() {
    const creatingExtensionForId = ref<number | null>(null);
    const editingExtensionId = ref<number | null>(null);

    const extensionForm = useForm<ExtensionFormData>({
        title: '' as string,
        content: '' as string,
        is_published: false as boolean,
    });

    const extensionEditForm = useForm<ExtensionFormData>({
        title: '' as string,
        content: '' as string,
        is_published: false as boolean,
    });

    function startCreateExtension(post: PostItem) {
        if (creatingExtensionForId.value === post.id) {
            cancelCreateExtension();
            return;
        }

        creatingExtensionForId.value = post.id;
        extensionForm.reset();
    }

    function cancelCreateExtension() {
        creatingExtensionForId.value = null;
        extensionForm.reset();
    }

    function submitCreateExtension(post: PostItem) {
        extensionForm.post(storeExtension.url(post.id), {
            preserveScroll: true,
            onSuccess: () => {
                creatingExtensionForId.value = null;
                extensionForm.reset();
            },
        });
    }

    function startEditExtension(extension: PostExtension) {
        if (editingExtensionId.value === extension.id) {
            cancelEditExtension();
            return;
        }

        editingExtensionId.value = extension.id;
        extensionEditForm.reset();
        extensionEditForm.title = extension.title;
        extensionEditForm.content = extension.content;
        extensionEditForm.is_published = extension.is_published ?? false;
    }

    function cancelEditExtension() {
        editingExtensionId.value = null;
        extensionEditForm.reset();
    }

    function submitEditExtension(extension: PostExtension, closeOnSuccess: boolean = true) {
        extensionEditForm.patch(updatePost.url(extension.id), {
            preserveScroll: true,
            onSuccess: () => {
                if (closeOnSuccess) {
                    editingExtensionId.value = null;
                }
            },
        });
    }

    function resetExtensionForms() {
        creatingExtensionForId.value = null;
        editingExtensionId.value = null;
    }

    return {
        // State
        creatingExtensionForId: readonly(creatingExtensionForId),
        editingExtensionId: readonly(editingExtensionId),
        extensionForm,
        extensionEditForm,

        // Actions
        startCreateExtension,
        cancelCreateExtension,
        submitCreateExtension,
        startEditExtension,
        cancelEditExtension,
        submitEditExtension,
        resetExtensionForms,
    };
}
