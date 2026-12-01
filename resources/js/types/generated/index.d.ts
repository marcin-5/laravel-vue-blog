declare namespace App {
    namespace DataTransferObjects {
        namespace Blogger {
            export type AddGroupMemberData = {
                readonly email: string;
                readonly role: App.Enums.GroupRole;
            };
            export type BlogThemeData = {
                readonly light?: Record<string, string>;
                readonly dark?: Record<string, string>;
            };
            export type ChangeGroupMemberRoleData = {
                readonly role: App.Enums.GroupRole;
            };
            export type GroupMemberData = {
                readonly id: number;
                readonly name: string;
                readonly email: string;
                readonly group_id: number;
                readonly role: App.Enums.GroupRole;
                readonly joined_at: string;
            };
            export type GroupMemberFiltersData = {
                readonly group_id: number | null;
                readonly per_page: string | number;
                readonly sort_by: App.Enums.GroupMemberSortField;
                readonly sort_dir: App.Enums.GroupMemberSortDirection;
                readonly owner_id: number | null;
            };
            export type GroupOwnerData = {
                readonly id: number;
                readonly name: string;
                readonly email: string;
            };
            export type SimpleGroupData = {
                readonly id: number;
                readonly name: string;
            };
            export type ThemeManagementEntityData = {
                readonly id: number;
                readonly name: string;
                readonly theme: App.DataTransferObjects.Blogger.BlogThemeData | null;
            };
        }
    }
    namespace Enums {
        export type GroupMemberSortDirection = 'asc' | 'desc';
        export type GroupMemberSortField = 'email' | 'name' | 'joined_at' | 'role';
        export type GroupRole = 'member' | 'moderator' | 'contributor' | 'maintainer';
        export type MarkdownProfile = 'preview' | 'model-content';
        export type StatsRange = 'today' | 'week' | 'month' | 'half_year' | 'year' | 'lifetime';
        export type StatsSort =
            'views_desc' | 'views_asc' | 'name_asc' | 'name_desc' | 'title_asc' | 'title_desc' | 'last_seen_asc' | 'last_seen_desc';
        export type UserRole = 'admin' | 'blogger' | 'user';
    }
}
