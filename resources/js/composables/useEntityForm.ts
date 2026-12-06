import type { InertiaForm } from '@/types/blog.types';
import type { FormDataType } from '@inertiajs/core';
import { useForm } from '@inertiajs/vue3';
import { readonly, ref, shallowRef, type Ref } from 'vue';
import { useI18n } from 'vue-i18n';

export interface UseEntityFormOptions<TEntity extends { id: number }, TFormData extends FormDataType<TFormData>> {
    createDefaultData: (locale: string) => TFormData;
    populateFromEntity: (form: InertiaForm<TFormData>, entity: TEntity) => void;
    storeRoute: string;
    updateRoute: (id: number) => string;
    showCreate?: Ref<boolean>;
}

export function useEntityForm<TEntity extends { id: number }, TFormData extends FormDataType<TFormData>>(
    options: UseEntityFormOptions<TEntity, TFormData>,
) {
    const showCreate = options.showCreate ?? shallowRef(false);
    const editingId = ref<number | null>(null);
    const { locale } = useI18n();

    const createForm = useForm<TFormData>(options.createDefaultData(locale.value));
    const editForm = useForm<TFormData>(options.createDefaultData(locale.value));

    function openCreateForm() {
        showCreate.value = true;
    }

    function closeCreateForm() {
        showCreate.value = false;
        createForm.reset();
    }

    function submitCreate() {
        createForm.post(options.storeRoute, {
            onSuccess: () => {
                closeCreateForm();
            },
        });
    }

    function startEdit(entity: TEntity) {
        if (editingId.value === entity.id) {
            cancelEdit();
            return;
        }

        editingId.value = entity.id;
        editForm.reset();
        options.populateFromEntity(editForm, entity);
    }

    function cancelEdit() {
        editingId.value = null;
        editForm.reset();
    }

    function submitEdit(entity: TEntity) {
        editForm.patch(options.updateRoute(entity.id), {
            preserveScroll: true,
            onSuccess: () => {
                editingId.value = null;
            },
        });
    }

    return {
        // State
        showCreate: readonly(showCreate),
        editingId: readonly(editingId),
        createForm,
        editForm,

        // Actions
        openCreateForm,
        closeCreateForm,
        submitCreate,
        startEdit,
        cancelEdit,
        submitEdit,
    };
}
