<script lang="ts" setup>
import { Button } from '@/components/ui/button';
import { HomeIcon } from '@heroicons/vue/24/outline';
import { Link, usePage } from '@inertiajs/vue3';
import { home } from '@/routes';
import { landing as blogLanding } from '@/routes/blog/public';
import type { AppPageProps } from '@/types';
import { computed } from 'vue';

const page = usePage<AppPageProps<{ currentBlogSlug?: string | null; mainDomain?: string }>>();
const isHomePage = computed(() => page.url === '/' && !page.props.currentBlogSlug);

const currentBlogSlug = computed(() => page.props.currentBlogSlug);
const mainDomain = computed(() => page.props.mainDomain);

// Determine the target URL for the home button
const homeUrl = computed(() => {
    if (currentBlogSlug.value) {
        return blogLanding({ blog: currentBlogSlug.value, mainDomain: mainDomain.value ?? '' }).url;
    }
    return home().url;
});

const showButton = computed(() => {
    // Show if not on main home page
    if (!currentBlogSlug.value) {
        return !isHomePage.value;
    }
    // On subdomain, show if not on blog landing
    return page.url !== '/';
});
</script>

<template>
    <Link v-if="showButton" :href="homeUrl">
        <Button class="flex items-center gap-2" type="button" variant="exit">
            <HomeIcon class="h-4 w-4" />
        </Button>
    </Link>
</template>
