export type CategoryRow = App.DataTransferObjects.Admin.CategoryRowData;

export type BlogVerificationRow = App.DataTransferObjects.Admin.BlogVerificationRowData;

export type Role = App.Enums.UserRole;

export type UserWithQuota = Pick<App.DataTransferObjects.Admin.UserRowData, 'id' | 'role' | 'blog_quota'>;

export type UserRow = App.DataTransferObjects.Admin.UserRowData;

export type NewsletterSubscription = App.DataTransferObjects.Dashboard.NewsletterSubscriptionData;

export interface AdminSubmission {
    id: number;
    url: string;
    blog_id: number | null;
    post_id: number | null;
    succeeded: boolean;
    http_status: number | null;
    error_message: string | null;
    submitted_at: string;
    blog: { id: number; name: string } | null;
    post: { id: number; title: string } | null;
}

export interface PaginatedSubmissions {
    data: AdminSubmission[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface LogType {
    value: string;
    label: string;
}

export interface ClearSubmissionsResponse {
    cleared: number;
}
