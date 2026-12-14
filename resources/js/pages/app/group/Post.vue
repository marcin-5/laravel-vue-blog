<script lang="ts" setup>
import BlogBreadcrumbs from '@/components/shared/blog/BlogBreadcrumbs.vue';
import BlogLayout from '@/components/shared/blog/BlogLayout.vue';
import BlogPostNav from '@/components/shared/blog/BlogPostNav.vue';
import BlogPostsList from '@/components/shared/blog/BlogPostsList.vue';
import BorderDivider from '@/components/shared/blog/BorderDivider.vue';
import PostComments from '@/components/shared/comments/PostComments.vue';
import PostContent from '@/components/shared/blog/PostContent.vue';
import PostExtensions from '@/components/shared/blog/PostExtensions.vue';
import PostHeader from '@/components/shared/blog/PostHeader.vue';
import type { BlogTheme, Navigation, PostDetails, PostItem } from '@/types/blog.types';
import { Head } from '@inertiajs/vue3';
import { Pagination } from '@/types';

defineProps<{
    group: {
        id: number;
        name: string;
        slug: string;
    };
    post: PostDetails;
    posts: PostItem[];
    sidebar?: number; // numeric sidebar value (-50..50). Sign indicates side: negative -> left, positive -> right, 0 -> no sidebar
    pagination?: Pagination | null;
    navigation?: Navigation;
    theme?: BlogTheme | null;
}>();
</script>

<template>
    <Head :title="post.title + ' - ' + group.name" />

    <BlogLayout :isPublic="false" :owner-id="group.id" owner-type="group" :sidebar="sidebar" :theme="theme">
        <template #top-divider>
            <BorderDivider class="mb-4" />
        </template>

        <template #header>
            <PostHeader :post="post" />
            <BorderDivider v-if="!sidebar" class="mb-8" />
        </template>

        <template #content>
            <PostContent :author="post.author" :content="post.contentHtml" />
            <PostExtensions :extensions="post.extensions || []" />
            <PostContent v-if="post.summaryHtml" :author="post.author" :content="post.summaryHtml" class="mt-8" />
            <PostComments
                :allow-comments="post.allow_comments !== false"
                :comments-max-depth="post.comments_max_depth ?? 5"
                :is-group="true"
                :post-id="post.id"
                :threads="post.threads || []"
            />
        </template>

        <template #middle-divider>
            <BorderDivider class="mt-12 mb-4" />
        </template>

        <template #breadcrumbs>
            <BorderDivider class="my-2" />
            <BlogBreadcrumbs :breadcrumbs="navigation?.breadcrumbs ?? []" />
        </template>

        <template #sidebar-content>
            <BlogPostsList :blogId="group.id" :blogSlug="group.slug" :class="{ 'mt-6': !sidebar }" :pagination="pagination" :posts="posts" is-group />
        </template>

        <template #post-navigation>
            <BlogPostNav :navigation="navigation" />
        </template>
    </BlogLayout>
</template>
