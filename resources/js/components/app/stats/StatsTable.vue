<script generic="T extends object" lang="ts" setup>
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import type { StatsTableColumn } from '@/types/stats';
import { formatDateTime } from '@/utils/dateUtils';
import { Info } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { locale, t } = useI18n();
const numberFormatter = computed(() => new Intl.NumberFormat(locale.value));

interface Props {
    caption?: string;
    columns: StatsTableColumn<T>[];
    data: T[];
    rowKey: keyof T & string;
    infoKey?: keyof T & string;
}

defineProps<Props>();

function getVisibleColumns(columns: StatsTableColumn<T>[]): StatsTableColumn<T>[] {
    return columns.filter((col) => col.visible !== false);
}

function getRowKey(row: T, key: keyof T & string): string {
    return String(row[key] ?? '');
}

function formatValue(value: unknown): string {
    if (typeof value === 'number') return numberFormatter.value.format(value);
    return String(value ?? '');
}

function getCellValue(row: T, col: StatsTableColumn<T>): string | null {
    if (col.format) return col.format(row);
    if (col.isDate) return formatDateTime(row[col.key] as string | null | undefined);

    const value = row[col.key];

    return value === null || value === undefined ? null : formatValue(value);
}

function getSecondaryCellValue(row: T, col: StatsTableColumn<T>): string {
    if (!col.secondaryKey) return '';

    return formatValue(row[col.secondaryKey]);
}
</script>

<template>
    <div class="rounded-xl border border-sidebar-border/70 p-4">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <caption v-if="caption" class="sr-only">
                    {{
                        caption
                    }}
                </caption>
                <thead class="border-b border-sidebar-border/70 text-xs text-muted-foreground uppercase">
                    <tr>
                        <th v-for="col in getVisibleColumns(columns)" :key="col.key" class="py-2 pr-4" scope="col">
                            {{ col.label }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in data" :key="getRowKey(row, rowKey)" class="border-b border-sidebar-border/70 last:border-b-0">
                        <td v-for="col in getVisibleColumns(columns)" :key="col.key" class="py-2 pr-4">
                            <div class="flex flex-col items-start">
                                <div class="flex items-center gap-2">
                                    <span v-if="col.secondaryKey" class="sr-only">{{ t('stats.period') }}: </span>
                                    <span>{{ getCellValue(row, col) ?? t('stats.no_period_data') }}</span>
                                    <TooltipProvider v-if="col.hasInfo && infoKey && row[infoKey]">
                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <Info class="h-4 w-4 text-muted-foreground" />
                                            </TooltipTrigger>
                                            <TooltipContent>
                                                <p class="max-w-xs text-xs">{{ row[infoKey] }}</p>
                                            </TooltipContent>
                                        </Tooltip>
                                    </TooltipProvider>
                                </div>
                                <span v-if="col.secondaryKey" class="text-xs text-muted-foreground">
                                    {{ t('stats.total') }}: {{ getSecondaryCellValue(row, col) }}
                                </span>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!data.length">
                        <td :colspan="getVisibleColumns(columns).length" class="py-4 text-center text-muted-foreground">{{ t('stats.no_data') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
