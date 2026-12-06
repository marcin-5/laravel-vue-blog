import type { AdminBlog as Blog, BlogFormData } from '@/types/blog.types';
import type { Ref } from 'vue';
import { createDefaultFormData, populateFormFromBlog } from '@/utils/blogFormUtils';
import { useEntityForm } from './useEntityForm';
import { store, update } from '@/actions/App/Http/Controllers/Blogger/BlogsController';

interface UseBlogFormOptions {
    showCreate?: Ref<boolean>;
}

export function useBlogForm(options: UseBlogFormOptions = {}) {
    return useEntityForm<Blog, BlogFormData>({
        createDefaultData: (locale) => createDefaultFormData(locale),
        populateFromEntity: populateFormFromBlog,
        storeRoute: store.url(),
        updateRoute: (id) => update.url(id),
        showCreate: options.showCreate,
    });
}
