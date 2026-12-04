import type { AdminBlog as Blog } from '@/types/blog.types';
import { useBloggerItemState } from './useBloggerItemState';
import type { MaybeRefOrGetter } from 'vue';
import { toValue } from 'vue';

export function useBlogItemState(item: MaybeRefOrGetter<Blog>) {
    return useBloggerItemState({
        item,
        startCreatePost: (postState) => postState.startCreatePost(toValue(item)),
    });
}
