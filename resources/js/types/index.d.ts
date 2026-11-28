import type { LucideIcon } from '@lucide/vue';
import type { Config } from 'ziggy-js';

export interface Auth {
    user: User | null;
}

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
}

export interface UserGroup {
    id: number;
    name: string;
    slug: string;
}

export interface Translations {
    locale: string;
    messages: Record<string, any>;
}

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

export type AppPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    registrationEnabled: boolean;
    ziggy: Config & { location: string };
    sidebarOpen: boolean;
    userGroups: UserGroup[];
    appearance: Appearance;
};

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    role: string;
    blog_quota?: number | null;
    font_nav: string | null;
    font_body: string | null;
    can_create_blog?: boolean;
    can?: Record<string, boolean>;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export interface SEO {
    title: string;
    description: string;
    canonicalUrl: string;
    ogImage: string;
    ogType: string;
    locale: string;
    robots?: string;
    bingSiteVerificationToken?: string | null;
    publishedTime?: string | null;
    modifiedTime?: string | null;
    structuredData: Record<string, any>;
    alternateLinks?: Array<{ hreflang: string; href: string }> | null;
}

export type BreadcrumbItemType = BreadcrumbItem;
