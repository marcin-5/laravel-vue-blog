<script lang="ts" setup>
import AppLogo from '@/components/shared/brand/AppLogo.vue';
import NavFooter from '@/components/app/layout/NavFooter.vue';
import NavMain from '@/components/app/layout/NavMain.vue';
import NavUser from '@/components/app/layout/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { dashboard, home } from '@/routes';
import { index as adminCategoriesIndex } from '@/routes/admin/categories';
import { index as adminLogsIndex } from '@/routes/admin/logs';
import { index as adminStatsIndex } from '@/routes/admin/stats';
import { index as adminUsersIndex } from '@/routes/admin/users';
import { index as bloggerBlogsIndex } from '@/routes/blogs';
import { index as bloggerStatsIndex } from '@/routes/blogger/stats';
import { index as bloggerBlogsThemeIndex } from '@/routes/blogger/blogs/theme';
import { index as bloggerGroupsThemeIndex } from '@/routes/blogger/groups/theme';
import { index as bloggerGroupsContentIndex } from '@/routes/blogger/groups/content';
import { index as bloggerGroupsMembersIndex } from '@/routes/blogger/groups/members';
import { index as blogPrivateConversationsIndex } from '@/routes/blog-private-conversations';
import { index as groupPrivateConversationsIndex } from '@/routes/group-private-conversations';
import { getStatsScreenEntryHref } from '@/composables/app/stats/useStatsPage';
import { Link } from '@inertiajs/vue3';
import { BarChart3, BookOpen, Folder, LayoutGrid, Logs, Mail, Palette, Users } from '@lucide/vue';
import { computed, onMounted, shallowRef } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const hasMounted = shallowRef(false);

onMounted(() => {
    hasMounted.value = true;
});

function getStatsHref(href: string, storageKeyPrefix: string): string {
    return hasMounted.value ? getStatsScreenEntryHref(href, storageKeyPrefix) : href;
}

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: t('common.nav.dashboard'),
        href: dashboard.url(),
        icon: LayoutGrid,
    },
    {
        title: t('common.nav.users'),
        href: adminUsersIndex.url(),
        icon: Users,
        roles: ['view_admin_users'],
    },
    {
        title: t('common.nav.categories'),
        href: adminCategoriesIndex.url(),
        icon: Folder,
        roles: ['view_admin_categories'],
    },
    {
        title: t('common.nav.statistics'),
        href: getStatsHref(adminStatsIndex.url(), 'admin.stats.index'),
        icon: BarChart3,
        defaultVariant: 'admin',
        variants: [
            {
                value: 'admin',
                title: t('admin.users.roles.admin'),
                href: getStatsHref(adminStatsIndex.url(), 'admin.stats.index'),
                roles: ['view_admin_stats'],
            },
            {
                value: 'blogger',
                title: t('admin.users.roles.blogger'),
                href: getStatsHref(bloggerStatsIndex.url(), 'blogger.stats.index'),
                roles: ['view_blogger_stats'],
            },
        ],
    },
    {
        title: t('common.nav.logs'),
        href: adminLogsIndex.url(),
        icon: Logs,
        roles: ['view_admin_stats'],
    },
    {
        title: t('common.nav.blogs'),
        href: bloggerBlogsIndex.url(),
        icon: BookOpen,
        roles: ['view_blogs'],
    },
    {
        title: t('common.nav.blog_theme'),
        href: bloggerBlogsThemeIndex.url(),
        icon: Palette,
        roles: ['view_blogs'],
    },
    {
        title: t('common.nav.messages'),
        href: blogPrivateConversationsIndex.url(),
        icon: Mail,
        roles: ['view_blogs'],
    },
]);

const footerNavItems = computed<NavItem[]>(() => [
    {
        title: t('blogger.groups.title'),
        href: bloggerGroupsContentIndex.url(),
        icon: BookOpen,
        roles: ['contribute_groups'],
    },
    {
        title: t('common.nav.group_theme'),
        href: bloggerGroupsThemeIndex.url(),
        icon: Palette,
        roles: ['contribute_groups'],
    },
    {
        title: t('blogger.groups.members.title'),
        href: bloggerGroupsMembersIndex.url(),
        icon: Users,
        roles: ['manage_groups'],
    },
    {
        title: t('common.nav.messages'),
        href: groupPrivateConversationsIndex.url(),
        icon: Mail,
        roles: ['contribute_groups'],
    },
]);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <Link :href="home.url()" class="flex justify-center py-4 text-center">
                        <AppLogo class="group-data-[collapsible=icon]:hidden" size="md" />
                    </Link>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="font-nav">
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter class="font-nav">
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
</template>
