import type { PostFormData, PostVisibility } from '@/types/blog.types';
import type { InertiaForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

export function usePostFormVisibility(form: InertiaForm<PostFormData>) {
    const createVisibilityComputed = (value: PostVisibility) =>
        computed({
            get: () => form.visibility === value,
            set: (checked: boolean) => {
                form.visibility = checked ? value : 'public';
            },
        });

    const isUnlisted = createVisibilityComputed('unlisted');
    const isExtension = createVisibilityComputed('extension');

    watch(isExtension, (newValue) => {
        if (newValue) {
            form.seo_title = '';
            form.excerpt = '';
            form.summary = '';
            form.related_posts = [];
            form.external_links = [];
            form.tags = [];
        }
    });

    return { isUnlisted, isExtension };
}
