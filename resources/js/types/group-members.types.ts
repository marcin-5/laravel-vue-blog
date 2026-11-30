import type { FormDataConvertible } from '@inertiajs/core';
export const GROUP_MEMBER_ROLES = ['member', 'contributor', 'moderator', 'maintainer'] as const;

export type GroupRole = App.Enums.GroupRole;

export const GROUP_MEMBER_SORT_FIELDS = ['email', 'name', 'joined_at', 'role'] as const;

export type GroupMemberSortField = App.Enums.GroupMemberSortField;

export type GroupMemberSortDirection = App.Enums.GroupMemberSortDirection;

export type GroupMemberPerPage = number | '10' | '25' | 'all';

export type GroupMember = App.DataTransferObjects.Blogger.GroupMemberData;

export type GroupMemberFilters = App.DataTransferObjects.Blogger.GroupMemberFiltersData;

export type GroupMembersQuery = Record<string, FormDataConvertible> & {
    group_id?: string;
    per_page: string;
    sort_by: GroupMemberSortField;
    sort_dir: GroupMemberSortDirection;
    owner_id?: string;
};

export type GroupOwner = App.DataTransferObjects.Blogger.GroupOwnerData;

export type SimpleGroup = App.DataTransferObjects.Blogger.SimpleGroupData;

export type AddGroupMemberPayload = Record<string, FormDataConvertible> & App.DataTransferObjects.Blogger.AddGroupMemberData;

export type ChangeGroupMemberRolePayload = Record<string, FormDataConvertible> & App.DataTransferObjects.Blogger.ChangeGroupMemberRoleData;
