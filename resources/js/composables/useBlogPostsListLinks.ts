import type { PostItem, Tag } from '@/types/blog.types';
import { landing as groupLanding, post as groupPost } from '@/routes/group';
import { landing as blogLanding, post as blogPost, tag as blogTag } from '@/routes/blog/public';
import { index as newsletterIndex } from '@/routes/newsletter';
import { computed } from 'vue';

export type ActiveTag = Pick<Tag, 'id' | 'name' | 'slug'>;
export type TagOperator = 'AND' | 'OR';

export type RouteParams = {
    blog?: string;
    group?: string;
    mainDomain?: string;
    postSlug: string;
    tag?: string;
    tags?: string[];
    operator?: TagOperator;
};

export type BlogPostsListLinkProps = {
    blogSlug: string;
    mainDomain?: string;
    blogId: number;
    isGroup?: boolean;
    activeTag?: ActiveTag | null;
    activeTags?: ActiveTag[];
    operator?: TagOperator;
    allowMultipleTagFiltering?: boolean;
};

export function useBlogPostsListLinks(props: BlogPostsListLinkProps) {
    const anchorId = computed(() => (props.isGroup ? '#group-posts-list' : '#posts-list'));
    const isMultiTagMode = computed(() => !props.isGroup && props.allowMultipleTagFiltering);
    const selectedTags = computed(() => props.activeTags ?? (props.activeTag ? [props.activeTag] : []));
    const activeOperator = computed(() => props.operator ?? 'AND');

    function getPostRouteParams(post: PostItem): RouteParams {
        const params: RouteParams = props.isGroup
            ? { group: props.blogSlug, postSlug: post.slug }
            : { blog: props.blogSlug, mainDomain: props.mainDomain, postSlug: post.slug };

        if (isMultiTagMode.value && selectedTags.value.length > 0) {
            params.tags = selectedTags.value.map((tag) => tag.slug);
            params.operator = activeOperator.value;
        } else if (props.activeTag) {
            params.tag = props.activeTag.slug;
        }

        return params;
    }

    function getPostHref(post: PostItem): string {
        const params = getPostRouteParams(post);
        const query = {
            ...(params.tag ? { tag: params.tag } : {}),
            ...(params.tags ? { tags: params.tags } : {}),
            ...(params.operator ? { operator: params.operator } : {}),
        };
        const queryOptions = Object.keys(query).length > 0 ? { query } : undefined;

        return props.isGroup
            ? groupPost.url({ group: props.blogSlug, postSlug: post.slug }, queryOptions)
            : blogPost.url(
                  { blog: props.blogSlug, mainDomain: props.mainDomain ?? '', postSlug: post.slug },
                  queryOptions,
              );
    }

    function getBlogLandingHref(): string {
        if (!isMultiTagMode.value) {
            const href = props.isGroup
                ? groupLanding.url({ group: props.blogSlug })
                : blogLanding.url({ blog: props.blogSlug, mainDomain: props.mainDomain ?? '' });

            return `${href}${anchorId.value}`;
        }

        return getMultiTagFilterHref([], activeOperator.value, anchorId.value);
    }

    function getTagHref(tag: Tag): string {
        if (isMultiTagMode.value) {
            const selectedSlugs = new Set(selectedTags.value.map((activeTag) => activeTag.slug));
            if (selectedSlugs.has(tag.slug)) {
                selectedSlugs.delete(tag.slug);
            } else {
                selectedSlugs.add(tag.slug);
            }

            return getMultiTagFilterHref([...selectedSlugs], activeOperator.value, anchorId.value);
        }

        const href = blogTag.url(
            { blog: props.blogSlug, mainDomain: props.mainDomain ?? '', tag: tag.slug },
        );

        return `${href}${anchorId.value}`;
    }

    function getMultiTagFilterHref(slugs: string[], operator: TagOperator, anchor: string): string {
        const query = new URLSearchParams();

        if (typeof window !== 'undefined') {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.forEach((value, key) => {
                if (!key.startsWith('tags[') && !['tags', 'tag', 'operator', 'page'].includes(key)) {
                    query.append(key, value);
                }
            });
        }

        slugs.forEach((slug) => query.append('tags[]', slug));
        query.set('operator', operator);

        const landingRoute = props.isGroup
            ? groupLanding.url({ group: props.blogSlug })
            : blogLanding.url({ blog: props.blogSlug, mainDomain: props.mainDomain ?? '' });

        return `${landingRoute}${landingRoute.includes('?') ? '&' : '?'}${query.toString()}${anchor}`;
    }

    function getNewsletterHref(): string {
        return newsletterIndex.url({ query: { blog_id: props.blogId } });
    }

    return {
        anchorId,
        isMultiTagMode,
        selectedTags,
        activeOperator,
        getPostHref,
        getBlogLandingHref,
        getTagHref,
        getMultiTagFilterHref,
        getNewsletterHref,
    };
}
