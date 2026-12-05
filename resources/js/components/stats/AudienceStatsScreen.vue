<script lang="ts" setup>
import type { FilterState, StatsFilterConfig, VisitorRow } from '@/types/stats';
import AudienceStats from './AudienceStats.vue';
import SpecialAudienceStats from './SpecialAudienceStats.vue';

interface Props {
    visitorsFromPage: VisitorRow[];
    visitorsFromSpecial: VisitorRow[];
    visitorFilterConfig: StatsFilterConfig;
    specialVisitorFilterConfig: StatsFilterConfig;
}

defineProps<Props>();

const visitorState = defineModel<FilterState>('visitor', { required: true });
const specialVisitorState = defineModel<FilterState>('specialVisitor', { required: true });
</script>

<template>
    <div class="flex flex-col gap-6">
        <AudienceStats v-model="visitorState" :data="visitorsFromPage" :filter-config="visitorFilterConfig" />
        <SpecialAudienceStats v-model="specialVisitorState" :data="visitorsFromSpecial" :filter-config="specialVisitorFilterConfig" />
    </div>
</template>
