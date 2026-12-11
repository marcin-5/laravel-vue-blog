<script lang="ts" setup>
import type { ApplicationErrorLevel, PaginatedApplicationErrors } from '@/types/admin.types';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    logs: PaginatedApplicationErrors;
}>();

const { t } = useI18n();
const levelClasses: Record<ApplicationErrorLevel, string> = {
    error: 'bg-amber-500/10 text-amber-800 dark:text-amber-300',
    critical: 'bg-destructive/10 text-destructive',
};

const rows = computed(() =>
    props.logs.data.map((entry, index) => ({
        ...entry,
        key: `${entry.timestamp}-${entry.level}-${index}`,
        levelLabel: t(`admin.logs.level_${entry.level}`),
        levelClass: levelClasses[entry.level],
        request: [entry.method, entry.path].filter((value): value is string => value !== null).join(' ') || '—',
    })),
);
const hasCorrelationIds = computed(() => rows.value.some((entry) => entry.correlation_id !== null));
</script>

<template>
    <div class="overflow-x-auto rounded-lg border">
        <table class="w-full min-w-[56rem] text-left text-sm">
            <thead class="bg-muted/50">
                <tr>
                    <th class="p-3">{{ t('admin.logs.timestamp') }}</th>
                    <th class="p-3">{{ t('admin.logs.level') }}</th>
                    <th class="p-3">{{ t('admin.logs.message') }}</th>
                    <th class="p-3">{{ t('admin.logs.request') }}</th>
                    <th v-if="hasCorrelationIds" class="p-3">{{ t('admin.logs.correlation_id') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="entry in rows" :key="entry.key" class="border-t align-top">
                    <td class="p-3 font-mono text-xs whitespace-nowrap">{{ entry.timestamp }}</td>
                    <td class="p-3">
                        <span :class="entry.levelClass" class="inline-flex rounded-full px-2 py-1 text-xs font-semibold">
                            {{ entry.levelLabel }}
                        </span>
                    </td>
                    <td class="max-w-2xl p-3 break-words">{{ entry.message || '—' }}</td>
                    <td class="max-w-sm p-3 font-mono text-xs break-all">{{ entry.request }}</td>
                    <td v-if="hasCorrelationIds" class="p-3 font-mono text-xs break-all">{{ entry.correlation_id ?? '—' }}</td>
                </tr>
                <tr v-if="rows.length === 0">
                    <td class="p-8 text-center text-muted-foreground" :colspan="hasCorrelationIds ? 5 : 4">
                        {{ t('admin.logs.no_app_errors') }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>