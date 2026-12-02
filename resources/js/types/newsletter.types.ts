// Newsletter-related shared types

export type ExistingSubscription = App.DataTransferObjects.Newsletter.ExistingSubscriptionData;

export type NewsletterBlog = App.DataTransferObjects.Newsletter.BlogOptionData;

export type Frequency = ExistingSubscription['frequency'];

export type NewsletterSubscriptionState = { -readonly [Key in keyof App.DataTransferObjects.Newsletter.ExistingSubscriptionData]: App.DataTransferObjects.Newsletter.ExistingSubscriptionData[Key] } & {
    selected: boolean;
};

export type NewsletterSubscription = NewsletterSubscriptionState;

export type NewsletterSubscriptionPayload = Omit<NewsletterSubscription, 'selected'>;

export type NewsletterTranslate = (key: string) => string;

export interface NewsletterConfig {
    daily_weekday_time: string;
    daily_weekend_time: string;
    weekly_day: number;
    weekly_time: string;
}

export interface NewsletterFormData {
    email: string;
    subscriptions: NewsletterSubscription[];
}
