<script lang="ts" setup>
import PublicNavbar from '@/components/public/navigation/PublicNavbar.vue';
import FontPreloadHints from '@/components/public/seo/FontPreloadHints.vue';
import HeadSEO from '@/components/shared/seo/HeadSEO.vue';
import { PUBLIC_HOME_CRITICAL_FONT_FAMILIES, PUBLIC_HOME_SLOGAN_FONT_FAMILY } from '@/constants/fontPreloadAssets';
import { Toaster } from '@/components/ui/toast';
import type { AppPageProps } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage<AppPageProps<{ displayedSlogan?: string | null; locale?: string }>>();

const criticalFontFamilies = computed(() => [
    ...PUBLIC_HOME_CRITICAL_FONT_FAMILIES,
    ...(page.props.displayedSlogan ? [PUBLIC_HOME_SLOGAN_FONT_FAMILY] : []),
]);

const locale = computed(() => page.props.locale ?? 'en');

defineProps<{
    maxWidth?: string;
}>();
</script>

<template>
    <FontPreloadHints :font-families="criticalFontFamilies" :locale="locale" />
    <HeadSEO />
    <div class="flex min-h-screen flex-col">
        <PublicNavbar />
        <main :class="['mx-auto flex w-full flex-1 flex-col p-6 lg:p-8', maxWidth || 'max-w-7xl']">
            <slot />
        </main>
    </div>
    <Toaster />
</template>
