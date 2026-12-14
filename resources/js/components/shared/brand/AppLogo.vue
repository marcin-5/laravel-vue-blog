<script lang="ts" setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

withDefaults(
    defineProps<{
        size?: 'sm' | 'md' | 'lg';
    }>(),
    {
        size: 'lg',
    },
);

const { t } = useI18n();
const appName = computed(() => t('common.appName'));
const words = computed(() => {
    const occurrences = new Map<string, number>();

    return appName.value.split(' ').map((text) => {
        const occurrence = (occurrences.get(text) ?? 0) + 1;
        occurrences.set(text, occurrence);

        return { key: `${text}-${occurrence}`, text };
    });
});
</script>

<template>
    <h1
        :class="[
            'inline-block p-2 font-cinzel leading-none font-black tracking-tight text-taupe-600 dark:text-mist-300',
            size === 'sm' && 'text-xl sm:text-2xl',
            size === 'md' && 'text-3xl sm:text-4xl',
            size === 'lg' && 'text-4xl sm:text-5xl md:text-6xl lg:text-7xl xl:text-8xl',
        ]"
    >
        <template v-for="(word, index) in words" :key="word.key">
            <span :class="['font-cinzel-decorative font-black', size !== 'lg' ? 'text-[1.0em]' : 'text-[1.1em]']">{{ word.text[0] }}</span
            >{{ word.text.slice(1) }}
            <template v-if="index < words.length - 1">&nbsp;</template>
        </template>
    </h1>
</template>
