<script lang="ts" setup>
import BlogBreadcrumbs from '@/components/shared/blog/BlogBreadcrumbs.vue';
import BlogFooter from '@/components/shared/blog/BlogFooter.vue';
import BlogLayout from '@/components/shared/blog/BlogLayout.vue';
import BlogPostNav from '@/components/shared/blog/BlogPostNav.vue';
import BlogPostsList from '@/components/shared/blog/BlogPostsList.vue';
import BorderDivider from '@/components/shared/blog/BorderDivider.vue';
import type { Blog, BlogChrome, PostListing } from '@/types/blog.types';
import { hasContent } from '@/utils/stringUtils';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        blog: Blog;
        chrome: BlogChrome;
        listing?: PostListing | null;
        sidebar?: number;
        contentSpacingClass?: string;
        middleDividerClass?: string;
    }>(),
    {
        listing: null,
        contentSpacingClass: '',
        middleDividerClass: 'my-4',
    },
);

const breadcrumbs = computed(() => props.chrome.navigation?.breadcrumbs ?? []);
const hasFooterContent = computed(() => hasContent(props.chrome.footerHtml));
</script>

<template>
    <BlogLayout v-if="blog" :isPublic="true" :owner-id="blog.id" owner-type="blog" :sidebar="props.sidebar ?? chrome.sidebar" :theme="blog.theme">
        <template #top-divider>
            <BorderDivider class="mb-4" />
        </template>

        <template #header>
            <slot name="header"></slot>
        </template>

        <template #content>
            <slot name="content"></slot>
        </template>

        <template #post-navigation>
            <slot name="post-navigation">
                <BlogPostNav v-if="listing" :activeTag="listing.activeTag" :navigation="chrome.navigation" />
            </slot>
        </template>

        <template #middle-divider>
            <BorderDivider :class="middleDividerClass" />
        </template>

        <template #sidebar-content>
            <slot name="sidebar-content">
                <BlogPostsList
                    v-if="listing"
                    id="posts-list"
                    :activeTag="listing.activeTag"
                    :activeTags="listing.activeTags"
                    :allTags="listing.allTags"
                    :allowMultipleTagFiltering="blog.allowMultipleTagFiltering"
                    :blogId="blog.id"
                    :blogSlug="blog.slug"
                    :class="contentSpacingClass"
                    :mainDomain="blog.main_domain ?? undefined"
                    :operator="listing.operator"
                    :pagination="listing.pagination"
                    :posts="listing.posts"
                />
            </slot>
        </template>

        <template #breadcrumbs>
            <slot name="breadcrumbs">
                <BorderDivider class="my-2" />
                <BlogBreadcrumbs :breadcrumbs="breadcrumbs" />
            </slot>
        </template>

        <template #footer>
            <template v-if="hasFooterContent">
                <BorderDivider class="my-2" />
                <BlogFooter :html="chrome.footerHtml || ''" />
            </template>
        </template>
    </BlogLayout>
</template>
