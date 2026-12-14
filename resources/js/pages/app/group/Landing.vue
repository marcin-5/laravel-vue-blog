<script lang="ts" setup>
import BlogBreadcrumbs from '@/components/shared/blog/BlogBreadcrumbs.vue';
import BlogFooter from '@/components/shared/blog/BlogFooter.vue';
import BlogLayout from '@/components/shared/blog/BlogLayout.vue';
import BlogPostNav from '@/components/shared/blog/BlogPostNav.vue';
import BlogPostsList from '@/components/shared/blog/BlogPostsList.vue';
import BorderDivider from '@/components/shared/blog/BorderDivider.vue';
import PostHeader from '@/components/shared/blog/PostHeader.vue';
import type { BlogTheme, Navigation, PostHeaderData, PostItem } from '@/types/blog.types';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Pagination } from '@/types';

const props = defineProps<{
    group: {
        id: number;
        name: string;
        slug: string;
        content: string | null;
        footer: string | null;
        created_at: string | null;
        updated_at: string | null;
        private_message_url?: string | null;
    };
    authorName: string | null;
    authorEmail: string | null;
    posts: PostItem[];
    pagination: Pagination;
    theme: BlogTheme | null;
    sidebar: number;
    navigation: Navigation;
    translations: {
        locale: string;
    };
}>();

const groupAsPost = computed<PostHeaderData>(() => ({
    id: props.group.id,
    title: props.group.name,
    slug: props.group.slug,
    author: props.authorName || '',
    author_email: props.authorEmail,
    contentHtml: props.group.content || '',
    published_at: props.group.created_at,
    private_message_url: props.group.private_message_url,
}));

const { t } = useI18n();

// Content availability checks
const hasLandingContent = computed(() => !!props.group.content);
const hasFooterContent = computed(() => !!props.group.footer);

const postsListTitle = computed(() => t('group.posts_list.title'));
</script>

<template>
    <Head :title="group.name" />

    <BlogLayout :isPublic="false" :owner-id="group.id" owner-type="group" :sidebar="sidebar" :theme="theme">
        <template #top-divider>
            <BorderDivider class="mb-4" />
        </template>

        <template #header>
            <PostHeader
                :locale="translations.locale"
                :post="groupAsPost"
                :private-message-group-id="group.id"
                :seo="{ publishedTime: group.created_at, modifiedTime: group.updated_at }"
            />
            <BorderDivider v-if="!sidebar" class="mb-8" />
        </template>

        <template #content>
            <div v-if="hasLandingContent" class="prose max-w-none" v-html="group.content" />
        </template>

        <template #middle-divider>
            <BorderDivider class="my-4" />
        </template>

        <template #breadcrumbs>
            <BorderDivider class="my-2" />
            <BlogBreadcrumbs :breadcrumbs="navigation?.breadcrumbs ?? []" />
        </template>

        <template #sidebar-content>
            <BlogPostsList
                :blogId="group.id"
                :blogSlug="group.slug"
                :class="{ 'mt-6': hasLandingContent && !sidebar }"
                :pagination="pagination"
                :posts="posts"
                :title="postsListTitle"
                is-group
            />
        </template>

        <template #post-navigation>
            <BlogPostNav :navigation="navigation" />
        </template>

        <template #footer>
            <template v-if="hasFooterContent">
                <BorderDivider class="my-2" />
                <BlogFooter :html="group.footer || ''" />
            </template>
        </template>
    </BlogLayout>
</template>
