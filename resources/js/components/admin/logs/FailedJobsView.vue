<script setup lang="ts">
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { FailedJobsPage } from '@/types/admin.types';
import { Link } from '@inertiajs/vue3';
import type { AcceptableValue } from 'reka-ui';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    page: FailedJobsPage;
}>();

const emit = defineEmits<{
    filtersChanged: [queue: string | null];
}>();

const { t } = useI18n();
const selectedQueue = computed(() => (props.page.filters.queue === null ? 'all' : `queue:${props.page.filters.queue}`));
const rows = computed(() =>
    props.page.logs.data.map((job) => ({
        ...job,
        formattedFailedAt: new Date(job.failed_at).toLocaleString(),
    })),
);

function updateQueueFilter(value: AcceptableValue): void {
    if (typeof value !== 'string') {
        return;
    }

    if (value === 'all') {
        emit('filtersChanged', null);
        return;
    }

    if (value.startsWith('queue:')) {
        emit('filtersChanged', value.slice('queue:'.length));
    }
}
</script>

<template>
    <section class="flex flex-col gap-4" data-testid="failed-jobs-view">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <h2 class="text-lg font-semibold">{{ t('admin.logs.failed_title') }}</h2>
            <label v-if="props.page.available && props.page.queues.length > 0" class="flex flex-col gap-2 text-sm font-medium">
                {{ t('admin.logs.failed_filter_queue') }}
                <Select :model-value="selectedQueue" @update:model-value="updateQueueFilter">
                    <SelectTrigger class="h-auto rounded-md border bg-background px-3 py-2" data-testid="failed-jobs-queue-filter">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{{ t('admin.logs.failed_all_queues') }}</SelectItem>
                        <SelectItem v-for="queue in props.page.queues" :key="queue" :value="`queue:${queue}`">
                            {{ queue }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </label>
        </div>

        <p v-if="!props.page.available" class="rounded-md border-l-4 border-destructive bg-destructive/5 p-4 text-sm" role="status">
            {{ t('admin.logs.failed_unavailable') }}
        </p>

        <template v-else>
            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full min-w-[72rem] text-left text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="p-3">{{ t('admin.logs.failed_uuid') }}</th>
                            <th class="p-3">{{ t('admin.logs.failed_job') }}</th>
                            <th class="p-3">{{ t('admin.logs.failed_queue') }}</th>
                            <th class="p-3">{{ t('admin.logs.failed_connection') }}</th>
                            <th class="p-3">{{ t('admin.logs.failed_at') }}</th>
                            <th class="p-3">{{ t('admin.logs.failed_exception') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="job in rows" :key="job.uuid" class="border-t align-top">
                            <td class="p-3 font-mono text-xs break-all">{{ job.uuid }}</td>
                            <td class="max-w-sm p-3 font-mono text-xs break-all">{{ job.displayName }}</td>
                            <td class="p-3">{{ job.queue }}</td>
                            <td class="p-3">{{ job.connection }}</td>
                            <td class="p-3 text-xs whitespace-nowrap">
                                <time :datetime="job.failed_at">{{ job.formattedFailedAt }}</time>
                            </td>
                            <td class="max-w-2xl p-3 font-mono text-xs break-words">{{ job.exceptionPreview || '—' }}</td>
                        </tr>
                        <tr v-if="props.page.logs.data.length === 0">
                            <td class="p-8 text-center text-muted-foreground" colspan="6">{{ t('admin.logs.failed_no_jobs') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between gap-4 text-sm">
                <span>{{ props.page.logs.total }} · {{ props.page.logs.current_page }} / {{ props.page.logs.last_page }}</span>
                <nav :aria-label="t('admin.logs.failed_pagination_label')" class="flex gap-2">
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