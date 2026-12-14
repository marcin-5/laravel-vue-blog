<script lang="ts">
const retentionPeriods = ['day', 'week', 'month', 'three_months', 'year'] as const;
type RetentionPeriod = (typeof retentionPeriods)[number];
</script>

<script lang="ts" setup>
import { clear } from '@/routes/admin/logs';
import IndexNowFailures from '@/components/app/admin/logs/IndexNowFailures.vue';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { ClearSubmissionsResponse, PaginatedSubmissions } from '@/types/admin.types';
import { Link, router, useHttp } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { computed, shallowRef } from 'vue';

const props = defineProps<{
    logs: PaginatedSubmissions;
    failureCount: number;
}>();

const { t } = useI18n();
const http = useHttp({ period: 'month' as RetentionPeriod });
const periodLabel = computed(() => t(`admin.logs.retention_periods.${http.period}`));
const isClearing = shallowRef(false);
const clearFailed = shallowRef(false);
const clearedSubmissionCount = shallowRef<number | null>(null);

async function clearOldSubmissions(): Promise<void> {
    if (isClearing.value || !window.confirm(t('admin.logs.clear_confirm', { period: periodLabel.value }))) {
        return;
    }

    isClearing.value = true;
    clearFailed.value = false;
    clearedSubmissionCount.value = null;

    try {
        const response = (await http.post(clear.url())) as unknown as ClearSubmissionsResponse;
        clearedSubmissionCount.value = response.cleared;
        router.reload();
    } catch {
        clearFailed.value = true;
    } finally {
        isClearing.value = false;
    }
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <section class="flex flex-wrap items-end gap-3 rounded-lg border border-destructive/30 bg-destructive/5 p-4">
            <div class="mr-auto min-w-48">
                <h2 class="text-sm font-semibold">{{ t('admin.logs.clear_title') }}</h2>
                <p class="text-sm text-muted-foreground">{{ t('admin.logs.clear_description') }}</p>
            </div>
            <label class="flex flex-col gap-2 text-sm font-medium">
                {{ t('admin.logs.retention_period') }}
                <Select v-model="http.period" :disabled="isClearing">
                    <SelectTrigger class="h-auto rounded-md border bg-background px-3 py-2" data-testid="logs-retention-period">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="period in retentionPeriods" :key="period" :value="period">
                            {{ t(`admin.logs.retention_periods.${period}`) }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </label>
            <Button :disabled="isClearing" data-testid="logs-clear-submissions" type="button" variant="destructive" @click="clearOldSubmissions">
                <LoaderCircle v-if="isClearing" aria-hidden="true" class="size-4 animate-spin" />
                {{ isClearing ? t('admin.logs.clearing') : t('admin.logs.clear_button') }}
            </Button>
            <p v-if="clearFailed" class="w-full text-sm text-red-700 dark:text-red-300" role="alert">{{ t('admin.logs.clear_failed') }}</p>
            <p v-else-if="clearedSubmissionCount !== null" class="w-full text-sm text-muted-foreground" role="status">
                {{ t('admin.logs.clear_success', { count: clearedSubmissionCount, period: periodLabel }) }}
            </p>
        </section>

        <IndexNowFailures :failure-count="props.failureCount" />

        <div class="overflow-x-auto rounded-lg border">
            <table class="w-full min-w-225 text-left text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="p-3">{{ t('admin.logs.submitted_at') }}</th>
                        <th class="p-3">{{ t('admin.logs.result') }}</th>
                        <th class="p-3">{{ t('admin.logs.blog') }}</th>
                        <th class="p-3">{{ t('admin.logs.post') }}</th>
                        <th class="p-3">{{ t('admin.logs.url') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="submission in props.logs.data" :key="submission.id" class="border-t align-top">
                        <td class="p-3 whitespace-nowrap">{{ new Date(submission.submitted_at).toLocaleString() }}</td>
                        <td class="p-3">
                            <span :class="submission.succeeded ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400'">
                                {{ submission.succeeded ? t('admin.logs.success') : t('admin.logs.failure') }}
                            </span>
                            <span v-if="submission.http_status" class="block text-xs text-muted-foreground">HTTP {{ submission.http_status }}</span>
                        </td>
                        <td class="p-3">
                            {{ submission.blog?.name ?? (submission.blog_id ? t('admin.logs.deleted_blog', { id: submission.blog_id }) : '—') }}
                        </td>
                        <td class="p-3">
                            {{ submission.post?.title ?? (submission.post_id ? t('admin.logs.deleted_post', { id: submission.post_id }) : '—') }}
                        </td>
                        <td class="max-w-xl p-3 font-mono text-xs break-all">{{ submission.url }}</td>
                    </tr>
                    <tr v-if="props.logs.data.length === 0">
                        <td class="p-8 text-center text-muted-foreground" colspan="5">{{ t('admin.logs.no_data') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between gap-4 text-sm">
            <span>{{ props.logs.total }} · {{ props.logs.current_page }} / {{ props.logs.last_page }}</span>
            <div class="flex gap-2">
                <Link v-if="props.logs.prev_page_url" :href="props.logs.prev_page_url" class="rounded-md border px-3 py-2">{{
                    t('pagination.previous')
                }}</Link>
                <Link v-if="props.logs.next_page_url" :href="props.logs.next_page_url" class="rounded-md border px-3 py-2">{{
                    t('pagination.next')
                }}</Link>
            </div>
        </div>
    </div>
</template>
