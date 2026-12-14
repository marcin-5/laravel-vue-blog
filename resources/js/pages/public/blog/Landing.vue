<script lang="ts" setup>
import BlogHeader from '@/components/public/blog/BlogHeader.vue';
import PublicBlogShell from '@/components/public/blog/PublicBlogShell.vue';
import ScrollToPostsLink from '@/components/public/blog/ScrollToPostsLink.vue';
import type { PublicBlogLandingPageProps } from '@/types/blog.types';
import { handleContentClick } from '@/utils/domUtils';
import { hasContent } from '@/utils/stringUtils';
import { computed } from 'vue';

const props = defineProps<PublicBlogLandingPageProps>();

const hasLandingContent = computed(() => hasContent(props.landingHtml));

const postsListSpacingClass = computed(() => (hasLandingContent.value ? 'mt-6' : ''));
</script>

<template>
    <PublicBlogShell :blog="blog" :chrome="chrome" :contentSpacingClass="postsListSpacingClass" :listing="listing">
        <template #header>
            <BlogHeader :blog="blog" :viewStats="viewStats" />
            <ScrollToPostsLink v-if="landingHtml" :class="{ 'xl:hidden': chrome.sidebar }" />
        </template>

        <template #content>
            <div v-if="hasLandingContent" class="prose max-w-none text-primary" @click="handleContentClick" v-html="landingHtml" />
        </template>
    </PublicBlogShell>
</template>
