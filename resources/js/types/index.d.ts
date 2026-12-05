import type { LucideIcon } from '@lucide/vue';

export type Auth = App.DataTransferObjects.SharedAuthData;

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
    // Optional list of permissions allowed to see the item. If omitted or empty, visible to all.
    roles?: string[];
    // Optional HTTP method for Inertia Link. Defaults to 'get'.
    method?: 'get' | 'post' | 'put' | 'patch' | 'delete';
    // When true, the item should appear inactive/disabled and not trigger navigation/action.
    disabled?: boolean;
    variants?: NavItemVariant[];
    defaultVariant?: string;
}

export interface NavItemVariant {
    value: string;
    title: string;
    href: string;
    roles?: string[];
}

export type UserGroup = App.DataTransferObjects.SharedUserGroupData;

export type Translations = App.DataTransferObjects.SharedTranslationsData;

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Pagination {
    links: PaginationLink[];
    prevUrl: string | null;
    nextUrl: string | null;
    current_page: number;
    last_page: number;
    total: number;
}

export interface InertiaPageProps {
    seo?: SEO;
    translations?: Translations;
    pagination?: Pagination;
    [key: string]: unknown;
}

export type Appearance = 'light' | 'dark' | 'system';

export type AppPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & App.DataTransferObjects.InertiaSharedPropsData;

export type User = App.DataTransferObjects.SharedUserData;

export type SEO = App.DataTransferObjects.SeoData;

export type BreadcrumbItemType = BreadcrumbItem;
