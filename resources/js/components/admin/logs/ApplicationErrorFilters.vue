<script lang="ts">
const dateModes = ['preset', 'custom'] as const;
const presetDayCounts = [1, 2, 3, 4, 5, 6, 7] as const;
</script>

<script lang="ts" setup>
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { ApplicationErrorFilters } from '@/types/admin.types';
import type { AcceptableValue } from 'reka-ui';
import { useI18n } from 'vue-i18n';
import { computed } from 'vue';

const props = defineProps<{
    filters: ApplicationErrorFilters;
}>();

const emit = defineEmits<{
    filtersChanged: [filters: ApplicationErrorFilters];
}>();

const { t } = useI18n();
const presetDayOptions = computed(() =>
    presetDayCounts.map((days) => ({
        value: days.toString(),
        label: days === 1 ? t('admin.logs.last_day') : t('admin.logs.last_days', { days }),
    })),
);

function updateDateMode(value: AcceptableValue): void {
    if (value !== 'preset' && value !== 'custom') {
        return;
    }

    emit('filtersChanged', {
        ...props.filters,
        date_mode: value,
        ...(value === 'preset' ? { from: null, to: null } : {}),
    });
}

function updatePresetDays(value: AcceptableValue): void {
    if (typeof value !== 'string' || !presetDayCounts.includes(Number(value) as (typeof presetDayCounts)[number])) {
        return;
    }

    emit('filtersChanged', {
        ...props.filters,
        date_mode: 'preset',
        days: Number(value),
        from: null,
        to: null,
    });
}

function updateDateFilter(field: 'from' | 'to', value: string | number): void {
    if (typeof value !== 'string') {
        return;
    }

    emit('filtersChanged', { ...props.filters, date_mode: 'custom', [field]: value || null });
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
            {{ t('admin.logs.date_mode') }}
            <Select :model-value="props.filters.date_mode" @update:model-value="updateDateMode">
                <SelectTrigger class="h-auto rounded-md border bg-background px-3 py-2" data-testid="app-errors-date-mode">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem v-for="mode in dateModes" :key="mode" :value="mode">
                        {{ t(`admin.logs.date_mode_${mode}`) }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </label>

        <label v-if="props.filters.date_mode === 'preset'" class="flex flex-col gap-2 text-sm font-medium">
            {{ t('admin.logs.preset_days') }}
            <Select :model-value="props.filters.days.toString()" @update:model-value="updatePresetDays">
                <SelectTrigger class="h-auto rounded-md border bg-background px-3 py-2" data-testid="app-errors-preset-days">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem v-for="option in presetDayOptions" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </label>

        <template v-if="props.filters.date_mode === 'custom'">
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
        </template>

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
