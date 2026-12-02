export type CategoryRow = App.DataTransferObjects.Admin.CategoryRowData;

export type BlogVerificationRow = App.DataTransferObjects.Admin.BlogVerificationRowData;

export type Role = App.Enums.UserRole;

export type UserWithQuota = Pick<App.DataTransferObjects.Admin.UserRowData, 'id' | 'role' | 'blog_quota'>;

export type UserRow = App.DataTransferObjects.Admin.UserRowData;

export type NewsletterSubscription = App.DataTransferObjects.Dashboard.NewsletterSubscriptionData;
