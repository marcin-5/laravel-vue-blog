<script setup lang="ts">
import type { FailedMailJobLogEntry, FailedMailJobsSource, MailJobType } from '@/types/admin.types';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    page: FailedMailJobsSource;
}>();

const { t } = useI18n();
const rows = computed(() =>
    props.page.logs.data.map((job) => ({
        ...job,
        formattedFailedAt: formatDate(job.failed_at),
    })),
);

function formatDate(value: string): string {
    const date = new Date(value.replace(' ', 'T'));

    return Number.isNaN(date.getTime()) ? value : date.toLocaleString();
}

function jobTypeLabel(jobType: MailJobType): string {
    const translationKey =
        jobType === 'App\\Jobs\\SendNewsletterNotification' ? 'admin.logs.mail_job_types.newsletter' : 'admin.logs.mail_job_types.private_message';

    return t(translationKey);
}

function exceptionClassLabel(job: FailedMailJobLogEntry): string {
    return job.exceptionClass === 'unknown' ? t('admin.logs.mail_unknown_exception') : job.exceptionClass;
}
</script>

<template>
    <section class="flex flex-col gap-4" data-testid="failed-mail-history">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <h2 class="text-lg font-semibold">{{ t('admin.logs.mail_failed_title') }}</h2>
            <p class="text-sm text-muted-foreground" role="note">{{ t('admin.logs.mail_failed_scope') }}</p>
        </div>

        <p v-if="!props.page.available" class="rounded-md border-l-4 border-destructive bg-destructive/5 p-4 text-sm" role="status">
            {{ t('admin.logs.mail_failed_unavailable') }}
        </p>

        <template v-else>
            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full min-w-[72rem] text-left text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="p-3">{{ t('admin.logs.mail_uuid') }}</th>
                            <th class="p-3">{{ t('admin.logs.mail_job') }}</th>
                            <th class="p-3">{{ t('admin.logs.mail_queue') }}</th>
                            <th class="p-3">{{ t('admin.logs.mail_connection') }}</th>
                            <th class="p-3">{{ t('admin.logs.mail_failed_at') }}</th>
                            <th class="p-3">{{ t('admin.logs.mail_exception_class') }}</th>
                            <th class="p-3">{{ t('admin.logs.mail_exception_preview') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="job in rows" :key="job.uuid" class="border-t align-top">
                            <td class="p-3 font-mono text-xs break-all">
                                <span>{{ job.uuid }}</span>
                                <span class="mt-2 block font-sans text-muted-foreground">{{
                                    t('admin.logs.mail_diagnostics', { uuid: job.uuid })
                                }}</span>
                            </td>
                            <td class="p-3">{{ jobTypeLabel(job.jobType) }}</td>
                            <td class="p-3">{{ job.queue }}</td>
                            <td class="p-3">{{ job.connection }}</td>
                            <td class="p-3 text-xs whitespace-nowrap">
                                <time :datetime="job.failed_at">{{ job.formattedFailedAt }}</time>
                            </td>
                            <td class="max-w-xs p-3 font-mono text-xs break-all">{{ exceptionClassLabel(job) }}</td>
                            <td class="max-w-2xl p-3 font-mono text-xs break-words">{{ job.exceptionPreview || '—' }}</td>
                        </tr>
                        <tr v-if="props.page.logs.data.length === 0">
                            <td class="p-8 text-center text-muted-foreground" colspan="7">{{ t('admin.logs.mail_failed_empty') }}</td>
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
