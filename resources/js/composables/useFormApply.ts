import type { InertiaForm } from '@inertiajs/vue3';
import type { FormDataType } from '@inertiajs/core';
import { update as updateBlog } from '@/actions/App/Http/Controllers/Blogger/BlogsController';
import { update as updatePost } from '@/actions/App/Http/Controllers/Blogger/PostsController';

/**
 * Returns a handler that patches the given route with the form data,
 * preserving scroll and state — the standard "Apply" action pattern.
 */
export function createApplyHandler<T extends FormDataType<T>>(form: InertiaForm<T>, routeName: string, id: number): () => void {
    return () => {
        const url = routeName === 'blogs.update' ? updateBlog.patch(id).url : updatePost.patch(id).url;

        form.patch(url, {
            preserveScroll: true,
            preserveState: true,
        });
    };
}
