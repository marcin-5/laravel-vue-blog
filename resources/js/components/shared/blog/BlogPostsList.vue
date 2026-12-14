<script lang="ts">
const TAG_OPERATORS = ['AND', 'OR'] as const;
</script>

<script lang="ts" setup>
import BlogPostListItem from '@/components/shared/blog/BlogPostListItem.vue';
import BlogPostsPagination from '@/components/shared/blog/BlogPostsPagination.vue';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { useBlogExcerpts } from '@/composables/shared/blog/useBlogExcerpts';
import { type ActiveTag, type TagOperator, useBlogPostsListLinks } from '@/composables/shared/blog/useBlogPostsListLinks';
import type { PostItem, Tag } from '@/types/blog.types';
import type { Pagination } from '@/types';
import {
    blogBodyTextStyle,
    blogHeaderStyle,
    clearTagFilterClasses,
    getTagChipClasses,
    tagChipBaseClasses,
    tagChipSizeClasses,
} from '@/utils/blogStyles';
import { Link, router } from '@inertiajs/vue3';
import { Mail } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    posts: PostItem[];
    blogSlug: string;
    mainDomain?: string;
    blogId: number;
    pagination?: Pagination | null;
    isGroup?: boolean;
    activeTag?: ActiveTag | null;
    activeTags?: ActiveTag[];
    operator?: TagOperator;
    allowMultipleTagFiltering?: boolean;
    allTags?: Tag[];
}>();

const { t } = useI18n();
const { showExcerpts } = useBlogExcerpts(() => props.blogSlug);

const paginationLinks = computed(() => props.pagination?.links ?? []);
const hasPosts = computed(() => props.posts.length > 0);
const hasPagination = computed(() => Boolean(props.pagination?.prevUrl || props.pagination?.nextUrl));
const hasTags = computed(() => Boolean(props.allTags?.length));

const {
    anchorId,
    selectedTags,
    activeOperator,
    isMultiTagMode,
    getPostHref,
    getTagHref,
    getBlogLandingHref,
    getMultiTagFilterHref,
    getNewsletterHref,
} = useBlogPostsListLinks(props);
const postsListTitle = computed(() => {
    if (props.isGroup) {
        return props.activeTag ? t('group.posts_list.active_tag') : t('group.posts_list.title');
    }

    if (selectedTags.value.length === 1) {
        return t('blog.posts_list.active_tag');
    }

    return selectedTags.value.length > 1 ? t('blog.posts_list.active_tags') : t('blog.posts_list.title');
});
const selectedTagNames = computed(() => {
    const names = selectedTags.value.map((tag) => tag.name);
    const conjunction = activeOperator.value === 'AND' ? t('blog.posts_list.tag_conjunction_and') : t('blog.posts_list.tag_conjunction_or');

    if (names.length < 2) {
        return names.join('');
    }

    return `${names.slice(0, -1).join(', ')}${conjunction}${names[names.length - 1]}`;
});

function setTagOperator(operator: TagOperator): void {
    const href = getMultiTagFilterHref(
        selectedTags.value.map((tag) => tag.slug),
        operator,
        anchorId.value,
    );

    router.visit(href, { preserveScroll: true });
}

function isTagActive(tag: Tag): boolean {
    return selectedTags.value.some((activeTag) => activeTag.id === tag.id);
}
</script>

<template>
    <section :id="anchorId.slice(1)" :aria-label="t('blog.posts_list.aria')" :style="blogBodyTextStyle">
        <div class="mb-4 flex items-center justify-between gap-4">
            <h2 :style="blogHeaderStyle" class="leading-7 font-semibold text-primary opacity-90">
                {{ postsListTitle }}:
                <span v-if="selectedTags.length > 0" class="font-semibold text-primary-foreground">
                    {{ selectedTagNames }}
                </span>
            </h2>

            <div class="flex items-center gap-2">
                <span class="text-sm text-muted-foreground">{{ t('blog.posts_list.show_excerpts') }}</span>
                <Switch v-model="showExcerpts" />
            </div>
        </div>

        <div v-if="hasTags" class="mb-4">
            <div class="flex flex-wrap gap-2">
                <Link
                    v-for="tag in allTags"
                    :key="tag.id"
                    :class="getTagChipClasses(isTagActive(tag))"
                    :href="getTagHref(tag)"
                    preserve-scroll
                    preserve-state
                >
                    #{{ tag.name }}
                </Link>
                <Link
                    v-if="selectedTags.length > 0"
                    :class="[tagChipBaseClasses, tagChipSizeClasses.sm, clearTagFilterClasses]"
                    :href="getBlogLandingHref()"
                    preserve-scroll
                >
                    {{ t('blog.posts_list.clear_filter') }}
                </Link>
                <div
                    v-if="isMultiTagMode && selectedTags.length >= 2"
                    :aria-label="t('blog.posts_list.operator_label')"
                    class="ml-auto flex shrink-0 flex-nowrap items-center gap-2"
                    role="group"
                >
                    <Button
                        v-for="tagOperator in TAG_OPERATORS"
                        :key="tagOperator"
                        :aria-pressed="activeOperator === tagOperator"
                        :class="getTagChipClasses(activeOperator === tagOperator, 'xs')"
                        type="button"
                        variant="ghost"
                        @click="setTagOperator(tagOperator)"
                    >
                        {{ t(`blog.posts_list.operator_${tagOperator.toLowerCase()}`) }}
                    </Button>
                </div>
            </div>
        </div>

        <p v-if="!hasPosts">
            {{ t('blog.posts_list.empty') }}
        </p>

        <ul v-else class="space-y-3">
            <li v-for="post in posts" :key="post.id">
                <BlogPostListItem
                    :get-tag-href="getTagHref"
                    :is-tag-active="isTagActive"
                    :post="post"
                    :post-href="getPostHref(post)"
                    :show-excerpts="showExcerpts"
                />
            </li>
        </ul>

        <div class="center-stretch my-2 flex justify-between">
            <BlogPostsPagination v-if="hasPagination" :links="paginationLinks" />

            <div v-if="!isGroup" class="mt-4">
                <Link :href="getNewsletterHref()" class="inline-flex items-center gap-1.5 text-sm font-medium text-link-hover hover:text-primary">
                    <Mail class="h-4 w-4 shrink-0" />
                    <span>{{ t('blog.posts_list.newsletter_subscribe') }}</span>
                </Link>
            </div>
        </div>
    </section>
</template>
