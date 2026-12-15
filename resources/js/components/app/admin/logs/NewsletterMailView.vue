<script setup lang="ts">
import FailedMailHistory from '@/components/app/admin/logs/FailedMailHistory.vue';
import NewsletterSendHistory from '@/components/app/admin/logs/NewsletterSendHistory.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { FailedMailJobsSource, MailJobType, MailLogFilters, NewsletterMailSource } from '@/types/admin.types';
import type { AcceptableValue } from 'reka-ui';
import { shallowRef, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    newsletter: NewsletterMailSource;
    failedMailJobs: FailedMailJobsSource;
    filters: MailLogFilters;
}>();

const emit = defineEmits<{
    filtersChanged: [filters: MailLogFilters];
}>();

const { t } = useI18n();
const jobTypes: { key: 'newsletter' | 'private_message'; value: MailJobType }[] = [
    { key: 'newsletter', value: 'App\\Jobs\\SendNewsletterNotification' },
    { key: 'private_message', value: 'App\\Jobs\\SendPrivateMessageNotification' },
];
const fromDate = shallowRef(props.filters.from ?? '');
const toDate = shallowRef(props.filters.to ?? '');
const selectedJobType = shallowRef<MailJobType | 'all'>(props.filters.jobType ?? 'all');

watch(
    () => props.filters.from,
    (value) => {
        fromDate.value = value ?? '';
    },
);

watch(
    () => props.filters.to,
    (value) => {
        toDate.value = value ?? '';
    },
);

watch(
    () => props.filters.jobType,
    (value) => {
        selectedJobType.value = value ?? 'all';
    },
);

function updateJobType(value: AcceptableValue): void {
    if (value === 'all') {
        selectedJobType.value = 'all';

        return;
    }

    if (typeof value === 'string' && jobTypes.some((jobType) => jobType.value === value)) {
        selectedJobType.value = value as MailJobType;
    }
}

function applyFilters(): void {
    emit('filtersChanged', {
        jobType: selectedJobType.value === 'all' ? null : selectedJobType.value,
        from: fromDate.value || null,
        to: toDate.value || null,
    });
}

function clearFilters(): void {
    fromDate.value = '';
    toDate.value = '';
    selectedJobType.value = 'all';
    emit('filtersChanged', { jobType: null, from: null, to: null });
}
</script>

<template>
    <section class="flex flex-col gap-5" data-testid="newsletter-mail-view">
        <div class="rounded-xl border bg-card p-4">
            <h1 class="text-lg font-semibold">{{ t('admin.logs.mail_title') }}</h1>
            <p class="mt-2 text-sm text-muted-foreground" role="note">{{ t('admin.logs.mail_scope') }}</p>
        </div>

        <form class="flex flex-wrap items-end gap-3 rounded-xl border bg-muted/20 p-4" data-testid="mail-filter-form" @submit.prevent="applyFilters">
            <label class="flex min-w-40 flex-col gap-2 text-sm font-medium">
                {{ t('admin.logs.mail_from') }}
                <input
                    v-model="fromDate"
                    class="h-10 rounded-md border bg-background px-3 text-sm font-normal"
                    data-testid="mail-from-filter"
                    type="date"
                />
            </label>
            <label class="flex min-w-40 flex-col gap-2 text-sm font-medium">
                {{ t('admin.logs.mail_to') }}
                <input
                    v-model="toDate"
                    class="h-10 rounded-md border bg-background px-3 text-sm font-normal"
                    data-testid="mail-to-filter"
                    type="date"
                />
            </label>
            <label class="flex min-w-56 flex-col gap-2 text-sm font-medium">
                {{ t('admin.logs.mail_job_type') }}
                <Select :model-value="selectedJobType" @update:model-value="updateJobType">
                    <SelectTrigger class="h-10 rounded-md border bg-background px-3 py-2" data-testid="mail-job-type-filter">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{{ t('admin.logs.mail_job_type_all') }}</SelectItem>
                        <SelectItem v-for="jobType in jobTypes" :key="jobType.value" :value="jobType.value">
                            {{ t(`admin.logs.mail_job_types.${jobType.key}`) }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </label>
            <button
                class="h-10 rounded-md bg-primary px-4 text-sm font-semibold text-primary-foreground"
                data-testid="mail-apply-filters"
                type="submit"
            >
                {{ t('admin.logs.mail_apply_filters') }}
            </button>
            <button
                class="h-10 rounded-md border bg-background px-4 text-sm font-medium"
                data-testid="mail-clear-filters"
                type="button"
                @click="clearFilters"
            >
                {{ t('admin.logs.mail_clear_filters') }}
            </button>
        </form>

        <NewsletterSendHistory :page="props.newsletter" />

        <aside class="rounded-xl border-l-4 border-amber-500 bg-amber-500/5 p-4 text-sm" role="note">
            {{ t('admin.logs.mail_private_gap') }}
        </aside>

        <FailedMailHistory :page="props.failedMailJobs" />
    </section>
</template>
