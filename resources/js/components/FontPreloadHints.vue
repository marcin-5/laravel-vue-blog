<script lang="ts" setup>
import { getFontPreloadUrls } from '@/constants/fontPreloadAssets';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    fontFamilies: readonly string[];
    locale?: string;
}>();

const fontUrls = computed(() => getFontPreloadUrls(props.fontFamilies, props.locale ?? 'en'));
</script>

<template>
    <Head>
        <link v-for="fontUrl in fontUrls" :key="fontUrl" :href="fontUrl" as="font" crossorigin="anonymous" rel="preload" type="font/woff2" />
    </Head>
</template>
