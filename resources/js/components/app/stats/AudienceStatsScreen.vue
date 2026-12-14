<script lang="ts" setup>
import type { FilterState, RecentReferrerRow, StatsFilterConfig, VisitorRow } from '@/types/stats';
import AudienceStats from './AudienceStats.vue';
import RecentReferrers from './RecentReferrers.vue';
import SpecialAudienceStats from './SpecialAudienceStats.vue';

interface Props {
    visitorsFromPage: VisitorRow[];
    visitorsFromSpecial: VisitorRow[];
    recentReferrers: RecentReferrerRow[];
    showRecentReferrers?: boolean;
    storageKeyPrefix: string;
    visitorFilterConfig: StatsFilterConfig;
    specialVisitorFilterConfig: StatsFilterConfig;
}

const props = defineProps<Props>();

const visitorState = defineModel<FilterState>('visitor', { required: true });
const specialVisitorState = defineModel<FilterState>('specialVisitor', { required: true });
</script>

<template>
    <div class="flex flex-col gap-6">
        <AudienceStats v-model="visitorState" :data="visitorsFromPage" :filter-config="visitorFilterConfig" />
        <SpecialAudienceStats v-model="specialVisitorState" :data="visitorsFromSpecial" :filter-config="specialVisitorFilterConfig" />
        <RecentReferrers v-if="props.showRecentReferrers" :data="props.recentReferrers" :storage-key-prefix="props.storageKeyPrefix" />
    </div>
</template>
