<script lang="ts" setup>
import { Badge } from '@/components/ui/badge';
import { TooltipButton } from '@/components/ui/tooltip';
import { useToast } from '@/composables/shared/useToast';
import type { AdminBlog as Blog, AdminPostItem as PostItem } from '@/types/blog.types';
import { index as postExtensionsIndex } from '@/routes/blogger/posts/extensions';
import { post as publicPostRoute } from '@/routes/blog/public';
import { edit as editPostRoute } from '@/actions/App/Http/Controllers/Blogger/PostsController';
import { router, usePage } from '@inertiajs/vue3';
import { Copy, Link as LinkIcon, Pencil } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const { toast } = useToast();
const page = usePage();

interface Props {
    post: PostItem;
    sourceContext: 'blog' | 'group';
}

const props = defineProps<Props>();

const extensionsUrl = computed(() => {
    const options = props.sourceContext === 'group' ? { query: { context: 'group' } } : undefined;

    return postExtensionsIndex.url({ post: props.post.id }, options);
});

const postUrl = computed(() => {
    const blogs = page.props.blogs as Array<Pick<Blog, 'id' | 'slug' | 'main_domain'>> | undefined;
    const blog = blogs?.find((candidate) => candidate.id === props.post.blog_id);
    const blogSlug = blog?.slug;
    const mainDomain = blog?.main_domain;

    if (!blogSlug || !mainDomain) {
        return '';
    }

    return `${window.location.protocol}${publicPostRoute.url({
        blog: blogSlug,
        mainDomain,
        postSlug: props.post.slug,
    })}`;
});

function copyUrl() {
    if (!postUrl.value) {
        return;
    }

    navigator.clipboard.writeText(postUrl.value).then(() => {
        toast({
            title: t('blogger.post_item.url_copied'),
            variant: 'success',
        });
    });
}

function editPost(): void {
    const sourceId = props.sourceContext === 'blog' ? props.post.blog_id : props.post.group_id;

    if (sourceId === null || sourceId === undefined) {
        return;
    }

    router.visit(
        editPostRoute.url(
            { post: props.post.id },
            {
                query: {
                    source_type: props.sourceContext,
                    source_id: sourceId,
                },
            },
        ),
    );
}
</script>

<template>
    <div class="rounded-md border p-3">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <div class="text-sm font-medium">{{ post.title }}</div>
                    <Badge :variant="post.is_published ? 'success' : 'accent'">
                        {{ post.is_published ? t('blogger.badges.published') : t('blogger.badges.draft') }}
                    </Badge>
                    <Badge v-if="post.visibility === 'unlisted'" variant="warning">
                        {{ t('blogger.badges.unlisted') }}
                    </Badge>
                    <Badge v-if="post.visibility === 'extension'" variant="outline">
                        {{ t('blogger.badges.extension') }}
                    </Badge>
                </div>
                <div class="text-xs text-muted-foreground">{{ post.excerpt }}</div>
            </div>
            <div class="flex items-center gap-2">
                <TooltipButton
                    v-if="post.visibility === 'unlisted'"
                    :tooltip-content="t('blogger.post_item.copy_url_button')"
                    size="icon"
                    variant="ghost"
                    @click="copyUrl"
                >
                    <Copy />
                </TooltipButton>

                <TooltipButton
                    :tooltip-content="t('blogger.post_item.edit_button')"
                    data-testid="edit-post"
                    size="icon"
                    variant="toggle"
                    @click="editPost"
                >
                    <Pencil />
                </TooltipButton>

                <TooltipButton
                    v-if="post.visibility !== 'extension'"
                    :tooltip-content="t('blogger.post_item.manage_extensions')"
                    data-testid="manage-extensions"
                    size="icon"
                    variant="ghost"
                    @click="router.visit(extensionsUrl)"
                >
                    <LinkIcon />
                </TooltipButton>
            </div>
        </div>
    </div>
</template>
