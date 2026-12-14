<script lang="ts" setup>
import BloggerManagementPanel from '@/components/app/blogger/BloggerManagementPanel.vue';
import CreateSection from '@/components/app/blogger/CreateSection.vue';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import BlogList from '@/components/app/blogger/BlogList.vue';
import BlogVerificationList from '@/components/app/admin/BlogVerificationList.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BlogVerificationRow } from '@/types/admin.types';
import type { BreadcrumbItem } from '@/types';
import { dashboard } from '@/routes';
import { create as createBlogRoute, index as blogsIndex } from '@/routes/blogs';
import type { AdminBlog as Blog } from '@/types/blog.types';
import { router } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { shallowRef } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    blogs: Blog[];
    canCreate: boolean;
    adminBlogs?: BlogVerificationRow[];
}>();
const { t } = useI18n();
const selectedView = shallowRef<'blogger' | 'admin'>('blogger');

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('blogger.breadcrumb.dashboard'), href: dashboard.url() },
    { title: t('blogger.breadcrumb.index'), href: blogsIndex.url() },
];

function navigateToCreate(): void {
    router.visit(createBlogRoute.url());
}

function handleCreateStateChange(showCreate: boolean): void {
    if (showCreate) {
        navigateToCreate();
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <template #header-actions>
            <DropdownMenu v-if="props.adminBlogs">
                <DropdownMenuTrigger as-child>
                    <Button class="h-8 gap-1 px-2 font-normal" size="sm" variant="ghost">
                        <span class="text-muted-foreground">
                            {{ selectedView === 'admin' ? t('dashboard.view_switcher.admin') : t('dashboard.view_switcher.blogger') }}
                        </span>
                        <ChevronDown class="h-4 w-4 text-muted-foreground" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-48">
                    <DropdownMenuItem :class="{ 'bg-accent': selectedView === 'blogger' }" @click="selectedView = 'blogger'">
                        {{ t('dashboard.view_switcher.blogger') }}
                    </DropdownMenuItem>
                    <DropdownMenuItem :class="{ 'bg-accent': selectedView === 'admin' }" @click="selectedView = 'admin'">
                        {{ t('dashboard.view_switcher.admin') }}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </template>
        <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
            <template v-if="selectedView === 'blogger'">
                <BloggerManagementPanel :can-create="props.canCreate" :items="props.blogs">
                    <template #create>
                        <CreateSection
                            :can-create="props.canCreate"
                            :show-create="false"
                            :title="t('blogger.create_section.title')"
                            :tooltip-close="t('blogger.create_section.close_button')"
                            :tooltip-create="t('blogger.create_section.create_button')"
                            :tooltip-limit="t('blogger.create_section.quota_reached_tooltip')"
                            @update:show-create="handleCreateStateChange"
                        />
                    </template>
                    <template #list="{ items, canCreate }">
                        <BlogList :blogs="items" :can-create="canCreate" @create="navigateToCreate" />
                    </template>
                </BloggerManagementPanel>
            </template>
            <BlogVerificationList v-else-if="props.adminBlogs" :blogs="props.adminBlogs" />
        </div>
    </AppLayout>
</template>
