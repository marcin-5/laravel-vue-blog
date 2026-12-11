<script lang="ts" setup>
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { ApplicationErrorFilters } from '@/types/admin.types';
import type { AcceptableValue } from 'reka-ui';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    filters: ApplicationErrorFilters;
}>();

const emit = defineEmits<{
    filtersChanged: [filters: ApplicationErrorFilters];
}>();

const { t } = useI18n();

function updateDateFilter(field: 'from' | 'to', value: string | number): void {
    if (typeof value !== 'string') {
        return;
    }

    emit('filtersChanged', { ...props.filters, [field]: value || null });
}

function updateLevelFilter(value: AcceptableValue): void {
    if (value === 'all' || value === 'error' || value === 'critical') {
        emit('filtersChanged', { ...props.filters, level: value });
    }
}
</script>

<template>
    <section aria-labelledby="application-error-filters-heading" class="flex flex-wrap items-end gap-4 rounded-lg border bg-card p-4">
        <h2 id="application-error-filters-heading" class="sr-only">{{ t('admin.logs.filters') }}</h2>
        <label class="flex flex-col gap-2 text-sm font-medium">
            {{ t('admin.logs.from') }}
            <Input
                :model-value="props.filters.from ?? ''"
                class="h-auto rounded-md border bg-background px-3 py-2"
                data-testid="app-errors-from"
                type="date"
                @update:model-value="updateDateFilter('from', $event)"
            />
        </label>
        <label class="flex flex-col gap-2 text-sm font-medium">
            {{ t('admin.logs.to') }}
            <Input
                :model-value="props.filters.to ?? ''"
                class="h-auto rounded-md border bg-background px-3 py-2"
                data-testid="app-errors-to"
                type="date"
                @update:model-value="updateDateFilter('to', $event)"
            />
        </label>
        <label class="flex flex-col gap-2 text-sm font-medium">
            {{ t('admin.logs.level') }}
            <Select :model-value="props.filters.level" @update:model-value="updateLevelFilter">
                <SelectTrigger class="h-auto rounded-md border bg-background px-3 py-2" data-testid="app-errors-level">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">{{ t('admin.logs.level_all') }}</SelectItem>
                    <SelectItem value="error">{{ t('admin.logs.level_error') }}</SelectItem>
                    <SelectItem value="critical">{{ t('admin.logs.level_critical') }}</SelectItem>
                </SelectContent>
            </Select>
        </label>
    </section>
</template>