<script lang="ts" setup>
import { dashboard } from '@/routes';
import AdminDashboard from '@/components/app/admin/AdminDashboard.vue';
import UserDashboard from '@/components/app/UserDashboard.vue';
import BloggerDashboard from '@/components/app/blogger/BloggerDashboard.vue';
import { useDashboardView } from '@/composables/app/dashboard/useDashboardView';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { type NewsletterSubscription } from '@/types/admin.types';
import { type BlogStats, type BotStats, type FontUsageStats, type PostsStats, type SeoTitleIssue, type UserAgentStats } from '@/types/stats';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps<{
    newsletterSubscriptions?: NewsletterSubscription[];
    blogStats?: BlogStats[];
    postsStats?: PostsStats;
    seoTitleIssues?: SeoTitleIssue[];
    userAgentStats?: UserAgentStats;
    botStats?: BotStats;
    fontUsageStats?: FontUsageStats | null;
}>();

const { currentView } = useDashboardView();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [{ title: t('dashboard.title'), href: dashboard.url() }]);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <AdminDashboard
            v-if="currentView === 'admin'"
            :bot-stats="botStats"
            :font-usage-stats="props.fontUsageStats"
            :newsletter-subscriptions="newsletterSubscriptions"
            :user-agent-stats="userAgentStats"
        />
        <BloggerDashboard
            v-else-if="currentView === 'blogger'"
            :blog-stats="blogStats || []"
            :posts-stats="postsStats"
            :seo-title-issues="seoTitleIssues"
        />
        <UserDashboard v-else />
    </AppLayout>
</template>
