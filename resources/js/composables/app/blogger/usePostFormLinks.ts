import type { PostFormData } from '@/types/blog.types';
import type { InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';

interface RelatedPostItem {
    blog_id: number;
    related_post_id: number;
    reason: string;
}

interface ExternalLinkItem {
    title: string;
    url: string;
    description: string;
    reason: string;
}

export function usePostFormLinks(form: InertiaForm<PostFormData>) {
    const externalLinksErrors = computed(() => {
        if (!form.errors) return {};

        const errors: Record<string, string> = {};
        Object.keys(form.errors).forEach((key) => {
            if (key.startsWith('external_links.')) {
                const error = form.errors[key as keyof PostFormData];

                if (typeof error === 'string') {
                    errors[key] = error;
                }
            }
        });
        return errors;
    });

    const addRelatedPost = (item: RelatedPostItem) => {
        form.related_posts.push({
            blog_id: item.blog_id,
            related_post_id: item.related_post_id,
            reason: item.reason,
            display_order: form.related_posts.length,
        });
    };

    const removeRelatedPost = (index: number) => {
        form.related_posts.splice(index, 1);
    };

    const addExternalLink = (item: ExternalLinkItem) => {
        form.external_links.push({
            title: item.title,
            url: item.url,
            description: item.description,
            reason: item.reason,
            display_order: form.external_links.length,
        });
    };

    const removeExternalLink = (index: number) => {
        form.external_links.splice(index, 1);
    };

    const updateExternalLink = (index: number, item: ExternalLinkItem) => {
        form.external_links[index] = {
            ...form.external_links[index],
            ...item,
        };
    };

    return {
        externalLinksErrors,
        addRelatedPost,
        removeRelatedPost,
        addExternalLink,
        removeExternalLink,
        updateExternalLink,
    };
}
