<script lang="ts">
const PAGINATION_LABEL_TRANSLATIONS: Record<string, string> = {
    previous: 'blog.pagination.previous',
    next: 'blog.pagination.next',
};

const PAGINATION_DECORATION_PATTERN = /[«»]|&[lr]aquo;/g;

const navigationStyle = {
    fontFamily: 'var(--blog-nav-font)',
};

const paginationBaseClasses = 'rounded border px-2 py-1 text-sm text-primary transition-colors';
const activePaginationClasses = 'border-foreground bg-background';
const inactivePaginationClasses = 'border-border bg-card';
const enabledPaginationClasses = 'hover:bg-secondary';
const disabledPaginationClasses = 'pointer-events-none opacity-50';

type PaginationLink = {
    active: boolean;
    url: string | null;
    label: string | number;
};

interface RenderedPaginationLink {
    key: string;
    url: string | null;
    label: string;
    isActive: boolean;
    classes: string[];
}

function cleanPaginationLabel(rawLabel: string): string {
    return rawLabel.replace(PAGINATION_DECORATION_PATTERN, '').trim();
}
</script>

<script lang="ts" setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    links: PaginationLink[];
}>();

const { t } = useI18n();

const translatePaginationLabel = (cleanedLabel: string): string => {
    const translationKey = PAGINATION_LABEL_TRANSLATIONS[cleanedLabel.toLowerCase()];

    return translationKey ? t(translationKey) : cleanedLabel;
};

const getPaginationLinkClasses = (link: PaginationLink): string[] => [
    paginationBaseClasses,
    link.active ? activePaginationClasses : inactivePaginationClasses,
    link.url ? enabledPaginationClasses : disabledPaginationClasses,
];

const renderedLinks = computed<RenderedPaginationLink[]>(() => {
    const occurrences = new Map<string, number>();

    return props.links.map((link) => {
        const label = cleanPaginationLabel(String(link.label));
        const baseKey = JSON.stringify([link.url, label]);
        const occurrence = (occurrences.get(baseKey) ?? 0) + 1;
        occurrences.set(baseKey, occurrence);

        return {
            key: `${baseKey}#${occurrence}`,
            url: link.url,
            label: translatePaginationLabel(label),
            isActive: link.active,
            classes: getPaginationLinkClasses(link),
        };
    });
});
</script>

<template>
    <nav :aria-label="t('blog.pagination.aria')" :style="navigationStyle" class="flex items-center gap-1">
        <template v-for="link in renderedLinks" :key="link.key">
            <Link v-if="link.url" :class="link.classes" :href="link.url" preserve-scroll>
                {{ link.label }}
            </Link>
            <span v-else :class="link.classes">
                {{ link.label }}
            </span>
        </template>
    </nav>
</template>
