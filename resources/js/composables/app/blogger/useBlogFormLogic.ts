import type { UseBlogFormLogicOptions } from '@/types/blog.types';
import { createFormDataFromBlog, populateFormFromBlog } from '@/utils/blogFormUtils';
import { useEntityFormLogic } from './useEntityFormLogic';

export function useBlogFormLogic(options: UseBlogFormLogicOptions = {}) {
    const defaultLocale = options.defaultLocale ?? 'en';

    const { form, fieldIdPrefix } = useEntityFormLogic({
        entity: () => options.blog,
        entityType: 'blog',
        isEdit: options.isEdit,
        externalForm: options.externalForm,
        createFormData: (entity) => createFormDataFromBlog(entity, defaultLocale),
        populateForm: (form, entity) => populateFormFromBlog(form, entity, defaultLocale),
    });

    const updateCategories = (categoryIds: number[]) => {
        form.categories = categoryIds;
    };

    return {
        form,
        fieldIdPrefix,
        updateCategories,
    };
}
