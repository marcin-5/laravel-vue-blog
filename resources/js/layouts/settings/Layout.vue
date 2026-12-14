<script lang="ts" setup>
import Heading from '@/components/app/settings/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { appearance } from '@/routes';
import { edit as editPassword } from '@/routes/password';
import { edit as editProfile } from '@/routes/profile';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const sidebarNavItems: NavItem[] = [
    {
        title: t('settings.profile.title'),
        href: editProfile.url(),
    },
    {
        title: t('settings.password.title'),
        href: editPassword.url(),
    },
    {
        title: t('settings.appearance.title'),
        href: appearance.url(),
    },
];

const page = usePage();

const currentPath = computed(() => page.url);
</script>

<template>
    <div class="px-4 py-6">
        <Heading :description="t('settings.profile.description')" :title="t('common.nav.settings')" />

        <div class="flex flex-col lg:flex-row lg:space-x-12">
            <aside class="w-full max-w-xl lg:w-48">
                <nav class="flex flex-col space-y-1 space-x-0">
                    <Button
                        v-for="item in sidebarNavItems"
                        :key="item.href"
                        :class="['w-full justify-start', { 'bg-muted': currentPath === item.href }]"
                        as-child
                        variant="ghost"
                    >
                        <Link :href="item.href">
                            {{ item.title }}
                        </Link>
                    </Button>
                </nav>
            </aside>

            <Separator class="my-6 lg:hidden" />

            <div class="flex-1 md:max-w-2xl">
                <section class="max-w-xl space-y-12">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
