<script lang="ts">
import { Link } from '@inertiajs/vue3';

const BASE_CLASSES = 'hover:font-semibold hover:brightness-50 dark:hover:brightness-123';
const ACTIVE_CLASSES = 'font-semibold text-breadcrumb-link-active hover:font-normal';
const INACTIVE_CLASSES = 'text-breadcrumb-link';

type BreadcrumbTag = 'span' | 'a' | typeof Link;

interface RenderedBreadcrumb {
    key: string;
    label: string;
    isLast: boolean;
    tag: BreadcrumbTag;
    href?: string;
    classes: string;
}
</script>

<script lang="ts" setup>
import type { BreadcrumbItem } from '@/types/blog.types';
import clsx from 'clsx';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps<{
    breadcrumbs: BreadcrumbItem[];
}>();

const resolveTag = (crumb: BreadcrumbItem, isLink: boolean): BreadcrumbTag => {
    if (!isLink) {
        return 'span';
    }

    return crumb.is_external ? 'a' : Link;
};

const renderedBreadcrumbs = computed<RenderedBreadcrumb[]>(() => {
    const lastIndex = props.breadcrumbs.length - 1;

    return props.breadcrumbs.map((crumb, index) => {
        const isLast = index === lastIndex;
        const isLink = !isLast && !!crumb.url;

        return {
            key: JSON.stringify([crumb.url, crumb.label]),
            label: crumb.label,
            isLast,
            tag: resolveTag(crumb, isLink),
            href: isLink ? (crumb.url ?? undefined) : undefined,
            classes: clsx(BASE_CLASSES, isLast ? ACTIVE_CLASSES : INACTIVE_CLASSES),
        };
    });
});
</script>

<template>
    <nav v-if="renderedBreadcrumbs.length" :aria-label="t('public.blog.breadcrumb.aria')">
        <ol
            :style="{
                fontFamily: 'var(--blog-footer-font)',
                fontWeight: 'var(--blog-footer-weight, 400)',
                fontSize: 'calc(1rem * var(--blog-footer-scale))',
            }"
            class="flex flex-wrap items-center gap-1 text-xs md:text-sm"
        >
            <li v-for="crumb in renderedBreadcrumbs" :key="crumb.key" class="flex items-center">
                <component :is="crumb.tag" :aria-current="crumb.isLast ? 'page' : undefined" :class="crumb.classes" :href="crumb.href">
                    {{ crumb.label }}
                </component>

                <span v-if="!crumb.isLast" aria-hidden="true" class="mx-2 text-breadcrumb-link opacity-60">/</span>
            </li>
        </ol>
    </nav>
</template>
