<script lang="ts" setup>
import ApplicationErrorFilters from '@/components/app/admin/logs/ApplicationErrorFilters.vue';
import ApplicationErrorTable from '@/components/app/admin/logs/ApplicationErrorTable.vue';
import { Link } from '@inertiajs/vue3';
import type { ApplicationErrorFilters as ErrorFilters, ApplicationErrorLogSource, PaginatedApplicationErrors } from '@/types/admin.types';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    filters: ErrorFilters;
    logs: PaginatedApplicationErrors;
    source: ApplicationErrorLogSource;
}>();

const emit = defineEmits<{
    filtersChanged: [filters: ErrorFilters];
}>();

const { t } = useI18n();
</script>

<template>
    <section class="flex flex-col gap-4" data-testid="application-error-view">
        <ApplicationErrorFilters :filters="props.filters" @filters-changed="emit('filtersChanged', $event)" />

        <p v-if="props.source.available" class="rounded-md border-l-4 border-amber-500 bg-amber-500/5 p-4 text-sm" role="note">
            {{ t('admin.logs.limited_scope') }}
        </p>
        <p v-else class="rounded-md border-l-4 border-destructive bg-destructive/5 p-4 text-sm" role="status">
            {{ t('admin.logs.source_unavailable', { channel: props.source.channel }) }}
        </p>

        <template v-if="props.source.available">
            <ApplicationErrorTable :logs="props.logs" />

            <div class="flex items-center justify-between gap-4 text-sm">
                <span>{{ props.logs.total }} · {{ props.logs.current_page }} / {{ props.logs.last_page }}</span>
                <nav :aria-label="t('admin.logs.pagination_label')" class="flex gap-2">
                    <Link v-if="props.logs.prev_page_url" :href="props.logs.prev_page_url" class="rounded-md border px-3 py-2">
                        {{ t('pagination.previous') }}
                    </Link>
                    <Link v-if="props.logs.next_page_url" :href="props.logs.next_page_url" class="rounded-md border px-3 py-2">
                        {{ t('pagination.next') }}
                    </Link>
                </nav>
            </div>
        </template>
    </section>
</template>