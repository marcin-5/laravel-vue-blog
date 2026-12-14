<script lang="ts">
const excerptStyle = {
    fontFamily: 'var(--blog-excerpt-font)',
    fontSize: 'calc(1rem * var(--blog-excerpt-scale))',
    fontWeight: 'var(--blog-excerpt-weight, 400)',
};
</script>

<script lang="ts" setup>
import { Button } from '@/components/ui/button';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import type { PostItem, Tag } from '@/types/blog.types';
import { formatDate } from '@/utils/dateUtils';
import { Link } from '@inertiajs/vue3';
import { Info } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    post: PostItem;
    showExcerpts: boolean;
    postHref: string;
    getTagHref: (tag: Tag) => string;
    isTagActive: (tag: Tag) => boolean;
}>();

const { t } = useI18n();

const formattedPublishedDate = computed(() => formatDate(props.post.published_at));

const renderedTags = computed(() =>
    (props.post.tags ?? []).map((tag) => {
        const isActive = props.isTagActive(tag);

        return {
            id: tag.id,
            name: tag.name,
            href: props.getTagHref(tag),
            classes: ['text-xs font-medium transition-colors hover:text-link', isActive ? 'text-link-hover' : 'text-muted-foreground'],
        };
    }),
);
</script>

<template>
    <div class="flex flex-col">
        <div class="inline">
            <Link :href="postHref" class="font-semibold text-link hover:text-link-hover hover:underline">
                {{ post.title }}
            </Link>

            <small v-if="showExcerpts && post.published_at" class="text-muted-foreground">
                <span class="font-black"> · </span>{{ formattedPublishedDate }}
            </small>
        </div>

        <div v-if="renderedTags.length > 0" class="mb-1 flex flex-wrap gap-x-2 gap-y-1">
            <Link v-for="tag in renderedTags" :key="tag.id" :class="tag.classes" :href="tag.href" preserve-scroll> #{{ tag.name }} </Link>
        </div>

        <div v-if="!showExcerpts" class="flex items-center gap-2">
            <small v-if="post.published_at" class="text-muted-foreground">
                {{ formattedPublishedDate }}
            </small>

            <TooltipProvider v-if="post.excerpt">
                <Tooltip>
                    <TooltipTrigger as-child>
                        <Button
                            :aria-label="t('blog.posts_list.view_excerpt')"
                            class="text-muted-foreground transition-colors hover:text-primary"
                            type="button"
                            variant="ghost"
                        >
                            <Info class="size-4" />
                        </Button>
                    </TooltipTrigger>

                    <TooltipContent class="max-w-md bg-secondary p-3">
                        <div class="prose prose-sm prose-invert -my-5" v-html="post.excerpt" />
                    </TooltipContent>
                </Tooltip>
            </TooltipProvider>
        </div>

        <div
            v-if="showExcerpts && post.excerpt"
            :style="excerptStyle"
            class="my-1 max-w-none text-secondary-foreground opacity-90"
            v-html="post.excerpt"
        />
    </div>
</template>
