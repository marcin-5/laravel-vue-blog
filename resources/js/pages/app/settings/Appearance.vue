<script lang="ts" setup>
import AppearanceTabs from '@/components/app/settings/AppearanceTabs.vue';
import HeadingSmall from '@/components/app/settings/HeadingSmall.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { setLocale as setI18nLocale } from '@/i18n';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type AppPageProps, type BreadcrumbItem } from '@/types';
import { appearance } from '@/routes';
import { update as updateLocaleRoute } from '@/routes/locale';
import FONT_OPTIONS_DATA from '../../../../data/font-options.json';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { computed } from 'vue';

interface LocaleOption {
    value: string;
    labelKey: string;
}

const DEFAULT_NAV_FONT = 'var(--font-recursive)';
const DEFAULT_BODY_FONT = 'var(--font-figtree)';

interface FontOption {
    label: string;
    value: string;
}

const FONT_OPTIONS = FONT_OPTIONS_DATA as FontOption[];

const AVAILABLE_LOCALES: LocaleOption[] = [
    { value: 'en', labelKey: 'appearance.en' },
    { value: 'pl', labelKey: 'appearance.pl' },
];

const { t } = useI18n();
const page = usePage<AppPageProps>();
const fontNav = computed(() => page.props.auth.user?.font_nav ?? DEFAULT_NAV_FONT);
const fontBody = computed(() => page.props.auth.user?.font_body ?? DEFAULT_BODY_FONT);

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: t('settings.appearance.title'),
        href: appearance.url(),
    },
];

function updateLocale(newLocale: unknown) {
    if (typeof newLocale !== 'string') {
        return;
    }

    router.post(
        updateLocaleRoute.url(),
        { locale: newLocale },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: async () => {
                await setI18nLocale(newLocale);
            },
        },
    );
}

function updateFont(field: 'font_nav' | 'font_body', newFont: unknown) {
    if (typeof newFont !== 'string') {
        return;
    }

    router.patch(
        appearance.url(),
        { [field]: newFont },
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head :title="t('settings.appearance.title')" />
        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall :description="t('settings.appearance.description')" :title="t('settings.appearance.title')" />
                <AppearanceTabs />
                <div class="mt-6">
                    <label class="block text-sm font-medium text-neutral-700 dark:text-neutral-300" for="locale">
                        {{ t('appearance.language') }}
                    </label>
                    <Select :model-value="$page.props.locale as string" @update:model-value="updateLocale">
                        <SelectTrigger id="locale" class="mt-1 h-10 w-48">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="locale in AVAILABLE_LOCALES" :key="locale.value" :value="locale.value">
                                {{ t(locale.labelKey) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-neutral-700 dark:text-neutral-300" for="font-nav">
                            {{ t('appearance.navigation_font') }}
                        </label>
                        <Select :model-value="fontNav" @update:model-value="updateFont('font_nav', $event)">
                            <SelectTrigger id="font-nav" class="mt-1 h-10 w-full">
                                <SelectValue :style="{ fontFamily: fontNav }" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="font in FONT_OPTIONS" :key="font.value" :style="{ fontFamily: font.value }" :value="font.value">
                                    {{ font.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-neutral-700 dark:text-neutral-300" for="font-body">
                            {{ t('appearance.body_font') }}
                        </label>
                        <Select :model-value="fontBody" @update:model-value="updateFont('font_body', $event)">
                            <SelectTrigger id="font-body" class="mt-1 h-10 w-full">
                                <SelectValue :style="{ fontFamily: fontBody }" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="font in FONT_OPTIONS" :key="font.value" :style="{ fontFamily: font.value }" :value="font.value">
                                    {{ font.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
