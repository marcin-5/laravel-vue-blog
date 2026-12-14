<script lang="ts" setup>
import type { AppPageProps } from '@/types';
import { isCrossHostNavigation } from '@/utils/crossHostNavigation';
import { LoaderCircle } from '@lucide/vue';
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const page = usePage<AppPageProps<{ locale?: string; mainDomain?: string }>>();
const { t } = useI18n();
const isVisible = ref(false);
const loadingLabel = computed(() => t('common.nav.loading'));

function handleDocumentClick(event: MouseEvent): void {
    if (!(event.target instanceof Element)) {
        return;
    }

    const anchor = event.target.closest('a[href]');

    if (!(anchor instanceof HTMLAnchorElement)) {
        return;
    }

    const shouldShowIndicator = isCrossHostNavigation({
        href: anchor.href,
        currentUrl: window.location.href,
        mainDomain: page.props.mainDomain ?? '',
        linkTarget: anchor.target,
        hasDownload: anchor.hasAttribute('download'),
        button: event.button,
        altKey: event.altKey,
        ctrlKey: event.ctrlKey,
        metaKey: event.metaKey,
        shiftKey: event.shiftKey,
        defaultPrevented: event.defaultPrevented,
    });

    if (shouldShowIndicator) {
        isVisible.value = true;
    }
}

function handlePageShow(): void {
    isVisible.value = false;
}

onMounted(() => {
    document.addEventListener('click', handleDocumentClick, true);
    window.addEventListener('pageshow', handlePageShow);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick, true);
    window.removeEventListener('pageshow', handlePageShow);
});
</script>

<template>
    <div
        v-if="isVisible"
        aria-atomic="true"
        aria-live="polite"
        class="pointer-events-none fixed top-4 right-4 z-50 flex size-8 items-center justify-center text-muted-foreground"
        role="status"
    >
        <span class="sr-only">{{ loadingLabel }}</span>
        <LoaderCircle aria-hidden="true" class="size-5 motion-safe:animate-spin" />
    </div>
</template>
