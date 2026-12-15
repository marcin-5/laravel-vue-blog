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

export type ApplicationErrorLevel = 'error' | 'critical';

export interface ApplicationErrorLogEntry {
    timestamp: string;
    level: ApplicationErrorLevel;
    message: string;
    method: string | null;
    path: string | null;
    correlation_id: string | null;
}

export interface PaginatedApplicationErrors {
    data: ApplicationErrorLogEntry[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface ApplicationErrorLogSource {
    available: boolean;
    channel: string;
}

export interface ApplicationErrorFilters {
    date_mode: 'preset' | 'custom';
    days: number;
    from: string | null;
    to: string | null;
    level: 'all' | ApplicationErrorLevel;
}

export interface ApplicationErrorsPage {
    source: ApplicationErrorLogSource;
    filters: ApplicationErrorFilters;
    logs: PaginatedApplicationErrors;
}

export interface FailedJobLogEntry {
    uuid: string;
    displayName: string;
    queue: string;
    connection: string;
    failed_at: string;
    exceptionPreview: string;
}

export interface PaginatedFailedJobs {
    data: FailedJobLogEntry[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface FailedJobsPage {
    available: boolean;
    filters: { queue: string | null };
    queues: string[];
    logs: PaginatedFailedJobs;
}

export type MailJobType = 'App\\Jobs\\SendNewsletterNotification' | 'App\\Jobs\\SendPrivateMessageNotification';

export interface NewsletterLogEntry {
    sent_at: string;
    blogName: string | null;
    postTitle: string | null;
}

export interface FailedMailJobLogEntry {
    uuid: string;
    jobType: MailJobType;
    failed_at: string;
    queue: string;
    connection: string;
    exceptionClass: string;
    exceptionPreview: string;
}

export interface PaginatedMailLogs<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface NewsletterMailSource {
    available: boolean;
    logs: PaginatedMailLogs<NewsletterLogEntry>;
}

export interface FailedMailJobsSource {
    available: boolean;
    logs: PaginatedMailLogs<FailedMailJobLogEntry>;
}

export interface MailLogFilters {
    jobType: MailJobType | null;
    from: string | null;
    to: string | null;
}

export interface LogType {
    value: string;
    label: string;
}

export interface ClearSubmissionsResponse {
    cleared: number;
}
