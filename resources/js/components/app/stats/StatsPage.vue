<script lang="ts" setup>
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useStatsPage } from '@/composables/app/stats/useStatsPage';
import type { StatsPageProps } from '@/types/stats';
import { LoaderCircle, RotateCw } from '@lucide/vue';
import type { AcceptableValue } from 'reka-ui';
import { useI18n } from 'vue-i18n';
import AudienceStatsScreen from './AudienceStatsScreen.vue';
import BlogAndPostStatsScreen from './BlogAndPostStatsScreen.vue';

const props = defineProps<StatsPageProps>();
const { t } = useI18n();
const {
    blogState,
    postState,
    visitorState,
    specialVisitorState,
    blogFilterConfig,
    postFilterConfig,
    visitorFilterConfig,
    specialVisitorFilterConfig,
    activeScreen,
    isLoadingScreen,
    selectStatsScreen,
    refreshStatsScreen,
} = useStatsPage(props);

function updateScreen(value: AcceptableValue | undefined): void {
    if (value === 'blog-posts' || value === 'audience') {
        selectStatsScreen(value);
    }
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
        <div class="flex items-center gap-3">
            <label id="stats-screen-label" class="text-sm font-medium">{{ t('stats.screens.label') }}</label>
            <Select :disabled="isLoadingScreen" :model-value="activeScreen" @update:model-value="updateScreen">
                <SelectTrigger aria-labelledby="stats-screen-label" :aria-busy="isLoadingScreen" class="w-64">
                    <LoaderCircle v-if="isLoadingScreen" aria-hidden="true" class="mr-2 size-4 animate-spin" />
                    <SelectValue :placeholder="t('stats.screens.label')" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="blog-posts">{{ t('stats.screens.blog_posts') }}</SelectItem>
                    <SelectItem value="audience">{{ t('stats.screens.audience') }}</SelectItem>
                </SelectContent>
            </Select>
            <Button data-test="refresh-stats" :disabled="isLoadingScreen" size="sm" type="button" variant="outline" @click="refreshStatsScreen">
                <LoaderCircle v-if="isLoadingScreen" aria-hidden="true" class="size-4 animate-spin" />
                <RotateCw v-else aria-hidden="true" class="size-4" />
                {{ isLoadingScreen ? t('stats.screens.refreshing') : t('stats.screens.refresh') }}
            </Button>
            <span v-if="isLoadingScreen" class="sr-only" role="status">{{ t('stats.screens.loading') }}</span>
        </div>

        <div :aria-busy="isLoadingScreen" :class="{ 'pointer-events-none opacity-60': isLoadingScreen }">
            <BlogAndPostStatsScreen
                v-if="activeScreen === 'blog-posts'"
                v-model:blog="blogState"
                v-model:post="postState"
                :blogs="props.data.blogs"
                :blog-filter-config="blogFilterConfig"
                :posts="props.data.posts"
                :post-filter-config="postFilterConfig"
                :show-blogger-column="props.config.showBloggerColumn"
            />

            <AudienceStatsScreen
                v-else
                v-model:visitor="visitorState"
                v-model:special-visitor="specialVisitorState"
                :visitors-from-page="props.data.visitorsFromPage ?? []"
                :visitors-from-special="props.data.visitorsFromSpecial ?? []"
                :recent-referrers="props.data.recentReferrers ?? []"
                :show-recent-referrers="props.config.showRecentReferrers"
                :storage-key-prefix="props.config.storageKeyPrefix"
                :visitor-filter-config="visitorFilterConfig"
                :special-visitor-filter-config="specialVisitorFilterConfig"
            />
        </div>
    </div>
</template>
