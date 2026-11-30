<script lang="ts" setup>
import AddGroupMemberForm from '@/pages/app/blogger/components/AddGroupMemberForm.vue';
import GroupMembersFilters from '@/pages/app/blogger/components/GroupMembersFilters.vue';
import GroupMembersPagination from '@/pages/app/blogger/components/GroupMembersPagination.vue';
import GroupMembersTable from '@/pages/app/blogger/components/GroupMembersTable.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { index as groupMembersIndex } from '@/routes/blogger/groups/members';
import type { BreadcrumbItem, Pagination } from '@/types';
import type { GroupMember, GroupMemberFilters, GroupOwner, GroupRole, SimpleGroup } from '@/types/group-members.types';
import { useGroupMembers } from '@/composables/useGroupMembers';
import { shallowRef } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    errors?: Record<string, string>;
    filters: GroupMemberFilters;
    groups: SimpleGroup[];
    isAdmin: boolean;
    members: GroupMember[];
    pagination?: Pagination;
    owners?: GroupOwner[];
}>();

const { t } = useI18n();

const {
    groupId,
    ownerId,
    perPage,
    sortBy,
    sortDir,
    changeGroup,
    changeOwner,
    changePerPage,
    changeRole,
    changeSortBy,
    changeSortDir,
    addMember,
    isAdding,
    isMutating,
    removeMember,
    visitPage,
} = useGroupMembers({ filters: props.filters, isAdmin: props.isAdmin });

const breadcrumbs: BreadcrumbItem[] = [
    { title: t('blogger.breadcrumb.dashboard'), href: dashboard.url() },
    { title: t('blogger.breadcrumb.groups_members'), href: groupMembersIndex.url() },
];

const successMessage = shallowRef<string | null>(null);

function handleAddMember(payload: Parameters<typeof addMember>[0], onSuccess: () => void): void {
    successMessage.value = null;
    addMember(payload, () => {
        onSuccess();
        successMessage.value = t('blogger.group_members.add_success');
    });
}

function handleRoleChange(member: GroupMember, role: GroupRole): void {
    successMessage.value = null;
    changeRole(member, role, () => {
        successMessage.value = t('blogger.group_members.role_updated');
    });
}

function handleMemberRemoval(member: GroupMember): void {
    successMessage.value = null;
    removeMember(member, () => {
        successMessage.value = t('blogger.group_members.member_removed');
    });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <GroupMembersFilters
                :filters="{ groupId, ownerId, perPage, sortBy, sortDir }"
                :groups="props.groups"
                :is-admin="props.isAdmin"
                :owners="props.owners"
                @group-change="changeGroup"
                @owner-change="changeOwner"
                @per-page-change="changePerPage"
                @sort-by-change="changeSortBy"
                @sort-dir-change="changeSortDir"
            />
            <AddGroupMemberForm :errors="props.errors" :group-id="groupId" :processing="isAdding" @submit="handleAddMember" />
            <p v-if="successMessage" class="text-sm text-green-700 dark:text-green-400" role="status" aria-live="polite">
                {{ successMessage }}
            </p>
            <GroupMembersTable
                :is-processing="isMutating"
                :members="props.members"
                :role-error="props.errors?.role"
                @remove="handleMemberRemoval"
                @role-change="handleRoleChange"
            />
            <GroupMembersPagination :pagination="props.pagination" @visit-page="visitPage" />
        </div>
    </AppLayout>
</template>
