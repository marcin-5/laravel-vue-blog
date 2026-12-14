<script lang="ts" setup>
import type { BlogRow, FilterState, PostRow, StatsFilterConfig } from '@/types/stats';
import BlogStats from './BlogStats.vue';
import PostStats from './PostStats.vue';

interface Props {
    blogs: BlogRow[];
    posts: PostRow[];
    blogFilterConfig: StatsFilterConfig;
    postFilterConfig: StatsFilterConfig;
    showBloggerColumn?: boolean;
}

defineProps<Props>();

const blogState = defineModel<FilterState>('blog', { required: true });
const postState = defineModel<FilterState>('post', { required: true });
</script>

<template>
    <div class="flex flex-col gap-6">
        <BlogStats v-model="blogState" :data="blogs" :filter-config="blogFilterConfig" :show-blogger-column="showBloggerColumn" />
        <PostStats v-model="postState" :data="posts" :filter-config="postFilterConfig" />
    </div>
</template>
