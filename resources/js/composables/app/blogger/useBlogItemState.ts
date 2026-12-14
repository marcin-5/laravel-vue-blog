import type { AdminBlog as Blog } from '@/types/blog.types';
import type { MaybeRefOrGetter } from 'vue';
import { useBloggerItemState } from './useBloggerItemState';

export function useBlogItemState(item: MaybeRefOrGetter<Blog>) {
    return useBloggerItemState({ item });
}
