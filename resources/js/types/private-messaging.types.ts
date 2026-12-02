export type PrivateConversationSortField = App.DataTransferObjects.PrivateMessaging.ConversationFiltersData['sort_by'];
export type PrivateConversationSortDirection = App.DataTransferObjects.PrivateMessaging.ConversationFiltersData['sort_dir'];
export type PrivateConversationContext = App.DataTransferObjects.PrivateMessaging.ConversationFiltersData['context'];

export type PrivateConversationContextOption = App.DataTransferObjects.PrivateMessaging.ConversationContextOptionData;

export type PrivateConversationSource = App.DataTransferObjects.PrivateMessaging.ConversationSourceData;

export interface PrivateConversationParticipant {
    user_id: number;
    email_notifications: boolean;
}

export type PrivateMessageAuthor = NonNullable<App.DataTransferObjects.PrivateMessaging.PrivateMessageData['author']>;

export type PrivateMessage = App.DataTransferObjects.PrivateMessaging.PrivateMessageData;

export type PrivateConversation = App.DataTransferObjects.PrivateMessaging.PrivateConversationData;

export type PrivateConversationFilters = App.DataTransferObjects.PrivateMessaging.ConversationFiltersData;

export type PrivateConversationPagination = App.DataTransferObjects.PrivateMessaging.ConversationPaginationData;
