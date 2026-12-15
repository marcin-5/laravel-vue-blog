<script lang="ts" setup>
import { index as logsIndex } from '@/routes/admin/logs';
import AppLayout from '@/layouts/AppLayout.vue';
import ApplicationErrorView from '@/components/app/admin/logs/ApplicationErrorView.vue';
import FailedJobsView from '@/components/app/admin/logs/FailedJobsView.vue';
import IndexNowLogs from '@/components/app/admin/logs/IndexNowLogs.vue';
import NewsletterMailView from '@/components/app/admin/logs/NewsletterMailView.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';
import type {
    ApplicationErrorFilters,
    ApplicationErrorsPage,
    FailedJobsPage,
    FailedMailJobsSource,
    LogType,
    MailLogFilters,
    NewsletterMailSource,
    PaginatedSubmissions,
} from '@/types/admin.types';
import { Head, router } from '@inertiajs/vue3';
import type { AcceptableValue } from 'reka-ui';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    logs: PaginatedSubmissions;
    type: string;
    perPage: number;
    perPageOptions: number[];
    logTypes: LogType[];
    indexNowFailureCount: number;
    appErrors?: ApplicationErrorsPage;
    failedJobs?: FailedJobsPage;
    newsletter?: NewsletterMailSource;
    failedMailJobs?: FailedMailJobsSource;
    filters?: MailLogFilters;
}>();

const { t } = useI18n();
const breadcrumbs: BreadcrumbItem[] = [{ title: t('admin.logs.title'), href: logsIndex.url() }];

function updateFilters(filters: Record<string, string | number>): void {
    router.get(logsIndex.url(), filters, { preserveState: true, preserveScroll: true, replace: true });
}

function updateTypeFilter(value: AcceptableValue): void {
    if (typeof value === 'string') {
        updateFilters({ type: value, per_page: props.perPage });
    }
}

function updatePerPageFilter(value: AcceptableValue): void {
    if (typeof value === 'string') {
        if (props.type === 'failed-jobs' && props.failedJobs) {
            const filters: Record<string, string | number> = {
                type: 'failed-jobs',
                per_page: Number(value),
            };

            if (props.failedJobs.filters.queue !== null) {
                filters.queue = props.failedJobs.filters.queue;
            }

            updateFilters(filters);

            return;
        }

        if (props.type === 'mail' && props.filters) {
            updateFilters(mailFilterQuery(Number(value)));

            return;
        }

        if (props.type === 'app-errors' && props.appErrors) {
            updateFilters({
                type: 'app-errors',
                per_page: Number(value),
                date_mode: props.appErrors.filters.date_mode,
                days: props.appErrors.filters.days,
                from: props.appErrors.filters.date_mode === 'custom' ? (props.appErrors.filters.from ?? '') : '',
                to: props.appErrors.filters.date_mode === 'custom' ? (props.appErrors.filters.to ?? '') : '',
                level: props.appErrors.filters.level,
            });

            return;
        }

        updateFilters({ type: props.type, per_page: Number(value) });
    }
}

function updateApplicationErrorFilters(filters: ApplicationErrorFilters): void {
    updateFilters({
        type: 'app-errors',
        per_page: props.perPage,
        date_mode: filters.date_mode,
        days: filters.days,
        from: filters.date_mode === 'custom' ? (filters.from ?? '') : '',
        to: filters.date_mode === 'custom' ? (filters.to ?? '') : '',
        level: filters.level,
    });
}

function updateFailedJobFilters(queue: string | null): void {
    const filters: Record<string, string | number> = {
        type: 'failed-jobs',
        per_page: props.perPage,
    };

    if (queue !== null) {
        filters.queue = queue;
    }

    updateFilters(filters);
}

function updateMailFilters(filters: MailLogFilters): void {
    const query: Record<string, string | number> = {
        type: 'mail',
        per_page: props.perPage,
    };

    if (filters.jobType !== null) {
        query.jobType = filters.jobType;
    }

    if (filters.from !== null) {
        query.from = filters.from;
    }

    if (filters.to !== null) {
        query.to = filters.to;
    }

    updateFilters(query);
}

function mailFilterQuery(perPage: number): Record<string, string | number> {
    const query: Record<string, string | number> = {
        type: 'mail',
        per_page: perPage,
    };

    if (props.filters?.jobType !== null && props.filters?.jobType !== undefined) {
        query.jobType = props.filters.jobType;
    }

    if (props.filters?.from !== null && props.filters?.from !== undefined) {
        query.from = props.filters.from;
    }

    if (props.filters?.to !== null && props.filters?.to !== undefined) {
        query.to = props.filters.to;
    }

    return query;
}
</script>

<template>
    <Head :title="t('admin.logs.title')" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex flex-wrap items-end gap-4">
                <label class="flex flex-col gap-2 text-sm font-medium">
                    {{ t('admin.logs.type') }}
                    <Select :model-value="props.type" @update:model-value="updateTypeFilter">
                        <SelectTrigger class="h-auto rounded-md border bg-background px-3 py-2">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="logType in props.logTypes" :key="logType.value" :value="logType.value">
                                {{ t(`admin.logs.${logType.value}`) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </label>
                <label class="flex flex-col gap-2 text-sm font-medium">
                    {{ t('list.per_page') }}
                    <Select :model-value="props.perPage.toString()" @update:model-value="updatePerPageFilter">
                        <SelectTrigger class="h-auto rounded-md border bg-background px-3 py-2">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="pageSize in props.perPageOptions" :key="pageSize" :value="pageSize.toString()">
                                {{ pageSize }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </label>
            </div>

            <ApplicationErrorView
                v-if="props.type === 'app-errors' && props.appErrors"
                :filters="props.appErrors.filters"
                :logs="props.appErrors.logs"
                :source="props.appErrors.source"
                @filters-changed="updateApplicationErrorFilters"
            />

            <FailedJobsView
                v-if="props.type === 'failed-jobs' && props.failedJobs"
                :page="props.failedJobs"
                @filters-changed="updateFailedJobFilters"
            />

            <NewsletterMailView
                v-if="props.type === 'mail' && props.newsletter && props.failedMailJobs && props.filters"
                :failed-mail-jobs="props.failedMailJobs"
                :filters="props.filters"
                :newsletter="props.newsletter"
                @filters-changed="updateMailFilters"
            />

            <IndexNowLogs v-if="props.type === 'indexnow'" :logs="props.logs" :failure-count="props.indexNowFailureCount" />
        </div>
    </AppLayout>
</template>
