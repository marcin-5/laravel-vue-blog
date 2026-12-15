<script lang="ts" setup>
import type { NewsletterMailSource } from '@/types/admin.types';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    page: NewsletterMailSource;
}>();

const { t } = useI18n();
const rows = computed(() =>
    props.page.logs.data.map((log) => ({
        ...log,
        formattedSentAt: formatDate(log.sent_at),
    })),
);

function formatDate(value: string): string {
    const date = new Date(value.replace(' ', 'T'));

    return Number.isNaN(date.getTime()) ? value : date.toLocaleString();
}
</script>

<template>
    <section class="flex flex-col gap-4" data-testid="newsletter-send-history">
        <div>
            <h2 class="text-lg font-semibold">{{ t('admin.logs.newsletter_title') }}</h2>
            <p class="mt-1 text-sm text-amber-800 dark:text-amber-300" role="note">
                {{ t('admin.logs.newsletter_call_completed') }}
            </p>
        </div>

        <p v-if="!props.page.available" class="rounded-md border-l-4 border-destructive bg-destructive/5 p-4 text-sm" role="status">
            {{ t('admin.logs.newsletter_unavailable') }}
        </p>

        <template v-else>
            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full min-w-2xl text-left text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="p-3">{{ t('admin.logs.newsletter_sent_at') }}</th>
                            <th class="p-3">{{ t('admin.logs.newsletter_blog') }}</th>
                            <th class="p-3">{{ t('admin.logs.newsletter_post') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(log, index) in rows" :key="`${log.sent_at}-${log.postTitle}-${index}`" class="border-t align-top">
                            <td class="p-3 text-xs whitespace-nowrap">
                                <time :datetime="log.sent_at">{{ log.formattedSentAt }}</time>
                            </td>
                            <td class="p-3">{{ log.blogName ?? '—' }}</td>
                            <td class="p-3">{{ log.postTitle ?? '—' }}</td>
                        </tr>
                        <tr v-if="props.page.logs.data.length === 0">
                            <td class="p-8 text-center text-muted-foreground" colspan="3">{{ t('admin.logs.newsletter_empty') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between gap-4 text-sm">
                <span>{{ props.page.logs.total }} · {{ props.page.logs.current_page }} / {{ props.page.logs.last_page }}</span>
                <nav :aria-label="t('admin.logs.mail_pagination_label')" class="flex gap-2">
                    <Link v-if="props.page.logs.prev_page_url" :href="props.page.logs.prev_page_url" class="rounded-md border px-3 py-2">
                        {{ t('pagination.previous') }}
                    </Link>
                    <Link v-if="props.page.logs.next_page_url" :href="props.page.logs.next_page_url" class="rounded-md border px-3 py-2">
                        {{ t('pagination.next') }}
                    </Link>
                </nav>
            </div>
        </template>
    </section>
</template>
