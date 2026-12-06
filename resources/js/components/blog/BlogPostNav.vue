<script lang="ts">
type PostNavDirection = 'previous' | 'next';

interface PostNavConfig {
    labelKey: string;
    labelClass: string;
    arrow: string;
    contentAlignmentClass: string;
    orderClass: string;
}

const POST_NAV_DIRECTIONS = ['previous', 'next'] as const satisfies readonly PostNavDirection[];

const NAV_LINK_CLASSES = {
    base: 'inline-flex items-center rounded-sm px-3 py-2 text-xs md:text-sm transition-colors bg-card',
    active: 'border border-border text-primary hover:bg-secondary',
    inactive: 'border border-border text-primary opacity-50 cursor-default',
} as const;

const POST_NAV_ITEM_CONFIG = {
    previous: {
        labelKey: 'blog.post_nav.previous',
        labelClass: 'text-xs opacity-75',
        arrow: '←',
        contentAlignmentClass: 'items-start',
        orderClass: 'order-1',
    },
    next: {
        labelKey: 'blog.post_nav.next',
        labelClass: 'text-xs opacity-90',
        arrow: '→',
        contentAlignmentClass: 'items-end',
        orderClass: 'order-3',
    },
} as const satisfies Record<PostNavDirection, PostNavConfig>;

const getPostNavLabelKey = (direction: PostNavDirection, isLandingPage: boolean): string =>
    direction === 'next' && isLandingPage ? 'blog.post_nav.latest_post' : POST_NAV_ITEM_CONFIG[direction].labelKey;
</script>

<script lang="ts" setup>
import BorderDivider from '@/components/blog/BorderDivider.vue';
import type { Navigation, NavPost } from '@/types/blog.types';
import { HomeIcon } from '@heroicons/vue/24/outline';
import { Link } from '@inertiajs/vue3';
import clsx from 'clsx';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

interface PostNavRenderItem {
    direction: PostNavDirection;
    post?: NavPost | null;
    tag: 'span' | typeof Link;
    href?: string;
    linkClasses: string;
    label: string;
    labelClass: string;
    arrow: string;
    contentAlignmentClass: string;
    orderClass: string;
    mobileLabel: string;
}

type LinkedPostNavItem = PostNavRenderItem & {
    post: NavPost;
};

const props = defineProps<{
    navigation?: Navigation | null;
    activeTag?: {
        id: number;
        name: string;
        slug: string;
    } | null;
}>();

const { t } = useI18n();

const shouldShowNavigation = computed(
    () =>
        !!props.navigation &&
        (!!props.navigation.nextPost || !!props.navigation.prevPost || !!props.navigation.recommendedLinksUrl || !props.navigation.isLandingPage),
);

const getLinkStateClasses = (isClickable: boolean, ...extraClasses: string[]) =>
    clsx(NAV_LINK_CLASSES.base, ...extraClasses, isClickable ? NAV_LINK_CLASSES.active : NAV_LINK_CLASSES.inactive);

const landingRecommendedLinkClasses = getLinkStateClasses(true, 'max-w-[45%] min-w-0 gap-2');

const homeNavLink = computed(() => {
    const isClickable = !props.navigation?.isLandingPage;

    return {
        tag: isClickable ? Link : 'span',
        href: isClickable ? props.navigation?.landingUrl : undefined,
        classes: getLinkStateClasses(isClickable, 'font-medium'),
    };
});

const createPostNavItem = (direction: PostNavDirection, post: NavPost | null | undefined, isLandingPage: boolean): PostNavRenderItem => {
    const config = POST_NAV_ITEM_CONFIG[direction];
    const label = t(getPostNavLabelKey(direction, isLandingPage));

    return {
        direction,
        post,
        tag: post ? Link : 'span',
        href: post?.url,
        linkClasses: getLinkStateClasses(!!post, 'min-w-0 max-w-[45%] gap-2'),
        label,
        labelClass: config.labelClass,
        arrow: config.arrow,
        contentAlignmentClass: config.contentAlignmentClass,
        orderClass: config.orderClass,
        mobileLabel: direction === 'previous' ? `${config.arrow} ${label}` : `${label} ${config.arrow}`,
    };
};

const getPostNavPost = (direction: PostNavDirection) => (direction === 'previous' ? props.navigation?.prevPost : props.navigation?.nextPost);

const postNavItems = computed(() =>
    POST_NAV_DIRECTIONS.map((direction) => createPostNavItem(direction, getPostNavPost(direction), !!props.navigation?.isLandingPage)),
);

const latestPostNavItem = computed(() => createPostNavItem('next', props.navigation?.nextPost, true));

const linkedPostNavItems = computed<LinkedPostNavItem[]>(() => postNavItems.value.filter((item): item is LinkedPostNavItem => !!item.post));
</script>

<template>
    <nav v-if="shouldShowNavigation && navigation" :aria-label="t('blog.post_nav.aria')" :style="{ fontFamily: 'var(--blog-nav-font)' }">
        <!-- Desktop Navigation -->
        <div v-if="navigation.isLandingPage" class="desktop-navigation hidden items-stretch justify-between gap-4 lg:flex">
            <Link v-if="navigation.recommendedLinksUrl" :class="landingRecommendedLinkClasses" :href="navigation.recommendedLinksUrl">
                {{ t('blog.recommended_links.heading') }}
            </Link>
            <component
                :is="latestPostNavItem.tag"
                :class="[latestPostNavItem.linkClasses, 'ml-auto']"
                :href="latestPostNavItem.href"
            >
                <div v-if="latestPostNavItem.post" class="flex min-w-0 flex-col items-end">
                    <span :class="latestPostNavItem.labelClass">{{ latestPostNavItem.label }}</span>
                    <span :title="latestPostNavItem.post.title" class="block w-full truncate font-medium">{{ latestPostNavItem.post.title }}</span>
                </div>
                <span v-else>{{ latestPostNavItem.label }}</span>
                <span class="text-lg">{{ latestPostNavItem.arrow }}</span>
            </component>
        </div>

        <div v-else class="desktop-navigation hidden items-stretch justify-between gap-4 lg:flex">
            <component
                :is="item.tag"
                v-for="item in postNavItems"
                :key="item.direction"
                :class="[item.linkClasses, item.orderClass]"
                :href="item.href"
            >
                <span v-if="item.direction === 'previous'" class="text-lg">{{ item.arrow }}</span>

                <div v-if="item.post" :class="item.contentAlignmentClass" class="flex min-w-0 flex-col">
                    <span :class="item.labelClass">{{ item.label }}</span>
                    <span :title="item.post.title" class="block w-full truncate font-medium">{{ item.post.title }}</span>
                </div>
                <span v-else>{{ item.label }}</span>

                <span v-if="item.direction === 'next'" class="text-lg">{{ item.arrow }}</span>
            </component>

            <component :is="homeNavLink.tag" :class="homeNavLink.classes" :href="homeNavLink.href" class="order-2">
                {{ t('blog.post_nav.home_page') }}
            </component>
            <Link
                v-if="navigation.recommendedLinksUrl && navigation.isLandingPage"
                :href="navigation.recommendedLinksUrl"
                class="order-4 inline-flex items-center rounded-sm border border-border bg-card px-3 py-2 text-xs text-primary transition-colors hover:bg-secondary md:text-sm"
            >
                {{ t('blog.recommended_links.heading') }}
            </Link>
        </div>

        <!-- Mobile Navigation -->
        <div class="mobile-navigation lg:hidden">
            <div class="flex flex-col gap-4 text-sm">
                <div v-for="item in linkedPostNavItems" :key="item.direction" class="flex flex-col">
                    <span class="mb-1 text-xs opacity-70">{{ item.mobileLabel }}</span>
                    <Link :href="item.post.url" class="font-medium text-primary hover:underline">
                        {{ item.post.title }}
                    </Link>
                </div>

                <div v-if="!navigation.isLandingPage">
                    <Link
                        :href="navigation.landingUrl"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold tracking-wider uppercase opacity-60 transition-opacity hover:opacity-100"
                    >
                        <HomeIcon class="h-4 w-4 shrink-0" />
                        <span>{{ t('blog.post_nav.home_page') }}</span>
                    </Link>
                </div>

                <Link
                    v-if="navigation.recommendedLinksUrl && navigation.isLandingPage"
                    :href="navigation.recommendedLinksUrl"
                    class="font-medium text-primary hover:underline"
                >
                    {{ t('blog.recommended_links.heading') }}
                </Link>
            </div>
        </div>

        <BorderDivider class="my-4" />
    </nav>
</template>
