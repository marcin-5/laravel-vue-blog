<script lang="ts" setup>
import FilterSelect from '@/components/stats/FilterSelect.vue';
import StatsSection from '@/components/stats/StatsSection.vue';
import { formatDateTime } from '@/utils/dateUtils';
import type { RecentReferrerRow } from '@/types/stats';
import { computed, shallowRef } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{ data: RecentReferrerRow[] }>();

const { t } = useI18n();
const rowCount = shallowRef(5);
const rowCountOptions = [5, 10, 20].map((value) => ({ value, label: String(value) }));
const visibleReferrers = computed(() => props.data.slice(0, rowCount.value));
</script>

<template>
    <StatsSection :title="t('stats.sections.recent_referrers')">
        <div class="rounded-xl border border-sidebar-border/70 p-4">
            <div class="mb-4 flex flex-wrap items-end justify-end gap-3">
                <FilterSelect v-model="rowCount" :label="t('stats.filters.size')" :options="rowCountOptions" />
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">
                        {{
                            t('stats.sections.recent_referrers')
                        }}
                    </caption>
                    <thead class="border-b border-sidebar-border/70 text-xs text-muted-foreground uppercase">
                        <tr>
                            <th class="py-2 pr-4" scope="col">{{ t('stats.columns.referrer') }}</th>
                            <th class="w-[1%] py-2 pr-4 whitespace-nowrap" scope="col">{{ t('stats.columns.visited_at') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(referrer, index) in visibleReferrers"
                            :key="`${referrer.visited_at}-${index}`"
                            class="border-b border-sidebar-border/70 last:border-b-0"
                        >
                            <td class="py-2 pr-4 break-all">{{ referrer.origin ?? t('stats.no_referrer') }}</td>
                            <td class="py-2 pr-4 whitespace-nowrap">{{ formatDateTime(referrer.visited_at) }}</td>
                        </tr>
                        <tr v-if="!visibleReferrers.length">
                            <td class="py-4 text-center text-muted-foreground" colspan="2">{{ t('stats.no_data') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </StatsSection>
</template>
