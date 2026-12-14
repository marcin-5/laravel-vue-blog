<script lang="ts" setup>
import CookieConsent from '@/components/shared/consent/CookieConsent.vue';
import FontSizeAdjuster from '@/components/public/navigation/FontSizeAdjuster.vue';
import FontSetToggle from '@/components/public/navigation/FontSetToggle.vue';
import HomeButton from '@/components/public/navigation/HomeButton.vue';
import ThemeToggle from '@/components/shared/appearance/ThemeToggle.vue';
import { Button } from '@/components/ui/button';
import { about, contact, dashboard, home, login, logout, register } from '@/routes';
import type { Blog } from '@/types/blog.types';
import type { AppPageProps } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = withDefaults(
    defineProps<{
        maxWidth?: string;
        hasAlternativeFonts?: boolean;
        fontSetActive?: boolean;
    }>(),
    {
        maxWidth: 'max-w-screen-xl',
        hasAlternativeFonts: false,
        fontSetActive: false,
    },
);

const emit = defineEmits<{
    (event: 'toggle-font-set'): void;
}>();

// Use translations already injected via props (hydrated in app.ts/ssr.ts)
const { t } = useI18n();
const page = usePage<AppPageProps<{ blog?: Blog | { data: Blog } }>>();
const isHomePage = computed(() => page.url === home().url);

const user = computed(() => page.props.auth?.user ?? null);
const blog = computed(() => {
    const blogProp = page.props.blog;

    if (!blogProp) {
        return null;
    }

    return 'data' in blogProp ? blogProp.data : blogProp;
});

interface NavLink {
    href: string;
    label: string;
    method?: 'post';
    as?: 'button';
    emphasized?: boolean;
    prefetch?: boolean;
}

const commonLinks = computed<NavLink[]>(() => {
    const aboutLabel = blog.value ? t('common.nav.about') : t('common.nav.about_home');

    return [
        { href: about.url(), label: aboutLabel },
        { href: contact.url(), label: t('common.nav.contact') },
    ];
});

const authLinks = computed<NavLink[]>(() => [
    { href: dashboard.url(), label: t('common.nav.dashboard'), emphasized: true, prefetch: true },
    { href: logout.url(), label: t('common.nav.logout'), method: 'post', as: 'button' },
]);

const guestLinks = computed<NavLink[]>(() => [
    { href: login.url(), label: t('common.nav.login') },
    { href: register.url(), label: t('common.nav.register'), emphasized: true },
]);

const navLinks = computed<NavLink[]>(() => [...commonLinks.value, ...(user.value ? authLinks.value : guestLinks.value)]);

// Mobile menu state
const mobileOpen = ref(false);
// Close mobile menu on navigation
watch(
    () => page.url,
    () => {
        mobileOpen.value = false;
    },
);
</script>
<template>
    <header class="w-full pt-4 font-nav text-sm">
        <nav :class="['mx-auto flex w-full items-center gap-4 sm:px-12 md:px-16', props.maxWidth, isHomePage ? 'justify-end' : 'justify-between']">
            <HomeButton class="pl-4" />
            <div class="flex items-center gap-3">
                <!-- Desktop navigation -->
                <div class="hidden items-center gap-4 md:flex">
                    <Link
                        v-for="link in navLinks"
                        :key="link.href"
                        :as="link.as"
                        :class="[
                            'inline-block rounded-sm px-5 py-1.5 text-sm leading-normal text-primary-foreground',
                            link.emphasized
                                ? 'border border-border hover:border-primary/20 dark:hover:border-primary/30'
                                : 'border border-transparent hover:border-border',
                        ]"
                        :href="link.href"
                        :method="link.method"
                        :prefetch="link.prefetch"
                    >
                        {{ link.label }}
                    </Link>
                </div>
                <!-- Theme toggle is always visible -->
                <div class="flex items-center gap-4">
                    <FontSetToggle
                        v-if="props.hasAlternativeFonts"
                        :active="props.fontSetActive"
                        :label="t('common.nav.font_set_toggle')"
                        @toggle="emit('toggle-font-set')"
                    />
                    <FontSizeAdjuster />
                    <ThemeToggle />
                </div>
                <!-- Hamburger (mobile only), placed next to ThemeToggle) -->
                <Button
                    :aria-expanded="mobileOpen"
                    aria-controls="mobile-menu"
                    aria-label="Toggle menu"
                    class="inline-flex items-center justify-center rounded-sm border border-transparent p-2 text-primary hover:border-border md:hidden"
                    type="button"
                    variant="ghost"
                    @click="mobileOpen = !mobileOpen"
                >
                    <Menu v-if="!mobileOpen" class="h-6 w-6" />
                    <X v-else class="h-6 w-6" />
                </Button>
            </div>
        </nav>
        <!-- Mobile menu panel -->
        <div v-if="mobileOpen" id="mobile-menu" class="md:hidden">
            <div :class="['mx-auto w-full px-4 pt-3 sm:px-6 lg:px-8', props.maxWidth]">
                <div class="flex flex-col gap-2 border-t border-border pt-3">
                    <Link
                        v-for="link in navLinks"
                        :key="link.href"
                        :as="link.as"
                        :class="[
                            'inline-block rounded-sm px-4 py-2 text-sm leading-normal text-primary-foreground',
                            link.emphasized
                                ? 'border border-border hover:border-primary/20 dark:hover:border-primary/30'
                                : 'border border-transparent hover:border-border',
                        ]"
                        :href="link.href"
                        :method="link.method"
                        :prefetch="link.prefetch"
                    >
                        {{ link.label }}
                    </Link>
                </div>
            </div>
        </div>
        <CookieConsent />
    </header>
</template>
