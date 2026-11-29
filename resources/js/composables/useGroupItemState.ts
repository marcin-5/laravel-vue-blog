import type { AdminGroup as Group } from '@/types/blog.types';
import type { MaybeRefOrGetter } from 'vue';
import { toValue } from 'vue';
import { useBloggerItemState } from './useBloggerItemState';

export function useGroupItemState(item: MaybeRefOrGetter<Group>) {
    return useBloggerItemState({
        item,
        startCreatePost: (postState) => postState.startCreatePostInGroup(toValue(item)),
    });
}
