<script lang="ts" setup>
import CrossHostNavigationIndicator from '@/components/shared/navigation/CrossHostNavigationIndicator.vue';
import { type AppPageProps } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const DEFAULT_NAV_FONT = 'var(--font-recursive)';
const DEFAULT_BODY_FONT = 'var(--font-figtree)';

const page = usePage<AppPageProps>();
const isAppPage = computed(() => typeof page.component === 'string' && page.component.startsWith('app/'));
const fontNav = computed(() => page.props.auth?.user?.font_nav ?? DEFAULT_NAV_FONT);
const fontBody = computed(() => page.props.auth?.user?.font_body ?? DEFAULT_BODY_FONT);

const fontStyle = computed(() => ({
    '--font-nav': fontNav.value,
    '--font-nav-default': fontNav.value,
    '--font-body': fontBody.value,
    '--blog-nav-font': fontNav.value,
    '--blog-body-font': fontBody.value,
    fontFamily: fontBody.value,
}));
</script>

<template>
    <div class="app-font-scope" :style="isAppPage ? fontStyle : undefined">
        <slot />
        <CrossHostNavigationIndicator />
    </div>
</template>

<style scoped>
.app-font-scope {
    display: contents;
}
</style>
