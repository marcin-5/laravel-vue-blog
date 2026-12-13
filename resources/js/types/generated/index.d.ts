declare namespace App {
    namespace DataTransferObjects {
        export type CommentData = {
            readonly id: number;
            readonly thread_id: number;
            readonly user_id: number;
            readonly parent_id: number | null;
            readonly content: string;
            readonly depth: number;
            readonly user?: {
                id: number;
                name: string;
            } | null;
            readonly created_at: string | null;
            readonly updated_at: string | null;
            readonly children?: App.DataTransferObjects.CommentData[];
        };
        export type InertiaSharedPropsData = {
            readonly name: string;
            readonly quote: App.DataTransferObjects.SharedQuoteData;
            readonly auth: App.DataTransferObjects.SharedAuthData;
            readonly errors: Record<string, string>;
            readonly registrationEnabled: boolean;
            readonly userGroups: App.DataTransferObjects.SharedUserGroupData[];
            readonly locale: string;
            readonly mainDomain: string;
            readonly currentBlogSlug: string | null;
            readonly sidebarOpen: boolean;
            readonly appearance: string;
        };
        export type PublicBlogChromeData = {
            readonly locale: string;
            readonly sidebar: number;
            readonly sidebarPosition: string | null;
            readonly navigation: {
                prevPost: {
                    title: string;
                    slug: string;
                    url: string;
                } | null;
                nextPost: {
                    title: string;
                    slug: string;
                    url: string;
                } | null;
                landingUrl: string;
                recommendedLinksUrl: string | null;
                isLandingPage: boolean;
                isGroup: boolean;
                breadcrumbs: {
                    label: string;
                    url: string | null;
                    is_external?: boolean;
                }[];
            } | null;
            readonly footerHtml: string | null;
        };
        export type PublicBlogData = {
            readonly id: number;
            readonly name: string;
            readonly slug: string;
            readonly main_domain: string | null;
            readonly url: string;
            readonly motto: string | null;
            readonly displayedMotto: string | null;
            readonly theme: App.DataTransferObjects.Blogger.BlogThemeData | null;
            readonly allowMultipleTagFiltering: boolean;
        };
        export type PublicBlogDetailData = {
            readonly id: number;
            readonly name: string;
            readonly slug: string;
            readonly main_domain: string | null;
            readonly url: string;
            readonly motto: string | null;
            readonly displayedMotto: string | null;
            readonly theme: App.DataTransferObjects.Blogger.BlogThemeData | null;
            readonly descriptionHtml: string;
            readonly aboutHtml: string;
            readonly footerHtml: string;
            readonly authorName: string | null;
            readonly authorEmail: string | null;
            readonly sidebar: number;
            readonly allowMultipleTagFiltering: boolean;
        };
        export type PublicPostData = {
            readonly id: number;
            readonly title: string;
            readonly slug: string;
            readonly excerpt: string;
            readonly published_at: string | null;
            readonly tags?: {
                id: number;
                name: string;
                slug: string;
            }[];
        };
        export type PublicPostDetailData = {
            readonly id: number;
            readonly title: string;
            readonly slug: string;
            readonly author: string;
            readonly author_email: string | null;
            readonly private_message_url: string | null;
            readonly summaryHtml: string;
            readonly contentHtml: string;
            readonly published_at: string | null;
            readonly visibility: 'public' | 'registered' | 'unlisted' | 'extension' | 'restricted';
            readonly allow_comments: boolean;
            readonly comments_max_depth: number;
            readonly threads?: App.DataTransferObjects.PublicThreadData[];
            readonly excerpt: string | null;
            readonly summary: string | null;
            readonly extensions: {
                id: number;
                title: string;
                contentHtml: string;
            }[];
            readonly relatedPosts: {
                id: number;
                blog_id: number;
                related_post_id: number;
                reason: string | null;
                excerpt: string | null;
                display_order: number;
                blog_slug: string | null;
                blog_main_domain: string | null;
                related_post: {
                    id: number;
                    title: string;
                    slug: string;
                } | null;
            }[];
            readonly externalLinks: {
                id: number;
                title: string;
                url: string;
                description: string | null;
                reason: string | null;
                display_order: number;
            }[];
            readonly tags?: {
                id: number;
                name: string;
                slug: string;
            }[];
        };
        export type PublicPostListingData = {
            readonly posts: {
                id: number;
                title: string;
                slug: string;
                excerpt: string;
                published_at: string | null;
                tags: {
                    id: number;
                    name: string;
                    slug: string;
                }[];
            }[];
            readonly pagination: {
                links: {
                    url: string | null;
                    label: string;
                    active: boolean;
                }[];
                prevUrl: string | null;
                nextUrl: string | null;
                current_page: number;
                last_page: number;
                total: number;
            };
            readonly activeTag: {
                id: number;
                name: string;
                slug: string;
            } | null;
            readonly activeTags: {
                id: number;
                name: string;
                slug: string;
            }[];
            readonly operator: 'AND' | 'OR';
            readonly allTags: {
                id: number;
                name: string;
                slug: string;
            }[];
        };
        export type PublicRecommendedLinkCategoryData = {
            readonly id: number;
            readonly name: string;
            readonly recommendedLinks: App.DataTransferObjects.PublicRecommendedLinkData[];
        };
        export type PublicRecommendedLinkData = {
            readonly id: number;
            readonly url: string;
            readonly name: string | null;
            readonly description: string | null;
        };
        export type PublicThreadData = {
            readonly id: number;
            readonly post_id: number;
            readonly user_id: number;
            readonly title: string;
            readonly visibility: 'public' | 'registered';
            readonly is_locked: boolean;
            readonly author?: {
                id: number;
                name: string;
            } | null;
            readonly comments_count?: number | null;
            readonly created_at: string | null;
            readonly updated_at: string | null;
        };
        export type SeoData = {
            readonly title: string;
            readonly description: string;
            readonly canonicalUrl: string;
            readonly ogImage: string;
            readonly ogType: string;
            readonly locale: string;
            readonly structuredData: Record<string, any>;
            readonly publishedTime?: string | null;
            readonly modifiedTime?: string | null;
            readonly alternateLinks?:
                | {
                      hreflang: string;
                      href: string;
                  }[]
                | null;
            readonly robots?: string | null;
            readonly bingSiteVerificationToken?: string | null;
        };
        export type SharedAuthData = {
            readonly user: App.DataTransferObjects.SharedUserData | null;
        };
        export type SharedQuoteData = {
            readonly message: string;
            readonly author: string;
        };
        export type SharedTranslationsData = {
            readonly locale: string;
            readonly messages: Record<string, any>;
        };
        export type SharedUserData = {
            readonly id: number;
            readonly name: string;
            readonly email: string;
            readonly role: App.Enums.UserRole;
            readonly avatar?: string | null;
            readonly blog_quota: number | null;
            readonly locale: string | null;
            readonly font_nav: string | null;
            readonly font_body: string | null;
            readonly email_verified_at: string | null;
            readonly created_at: string | null;
            readonly updated_at: string | null;
            readonly can: Record<string, boolean>;
        };
        export type SharedUserGroupData = {
            readonly id: number;
            readonly name: string;
            readonly slug: string;
        };
        export type ViewStatsData = {
            readonly anonymous: number;
            readonly bots: number;
            readonly consented: number;
            readonly markdown: number;
        };
        export type WelcomeBlogData = {
            readonly id: number;
            readonly name: string;
            readonly slug: string;
            readonly url: string;
            readonly author: string;
            readonly descriptionHtml: string;
            readonly categories: App.DataTransferObjects.WelcomeCategoryData[];
        };
        export type WelcomeCategoryData = {
            readonly id: number;
            readonly slug: string;
            readonly name: string;
        };
        namespace Admin {
            export type BlogVerificationRowData = {
                readonly id: number;
                readonly name: string;
                readonly owner_name: string;
                readonly bing_site_verification_token: string | null;
            };
            export type CategoryRowData = {
                readonly id: number;
                readonly name: string | Record<string, string>;
                readonly slug: string;
                readonly blogs_count?: number;
            };
            export type UserRowData = {
                readonly id: number;
                readonly name: string;
                readonly email: string;
                readonly role: App.Enums.UserRole;
                readonly blog_quota: number | null;
            };
        }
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
            export type ManagedBlogData = {
                readonly id: number;
                readonly user_id: number;
                readonly name: string;
                readonly seo_title: string | null;
                readonly seo_description: string | null;
                readonly about_seo_description: string | null;
                readonly contact_seo_description: string | null;
                readonly slug: string;
                readonly description: string | null;
                readonly motto: string | null;
                readonly footer: string | null;
                readonly about: string | null;
                readonly is_published: boolean;
                readonly allow_multiple_tag_filtering: boolean;
                readonly locale: string;
                readonly sidebar: number | null;
                readonly page_size: number | null;
                readonly creation_date: string | null;
                readonly main_domain: string | null;
                readonly created_at: string | null;
                readonly categories: App.DataTransferObjects.Blogger.ManagedCategoryData[];
                readonly posts: App.DataTransferObjects.Blogger.ManagedPostData[];
                readonly theme: App.DataTransferObjects.Blogger.BlogThemeData | null;
                readonly landing_page: {
                    content: string | null;
                } | null;
            };
            export type ManagedCategoryData = {
                readonly id: number;
                readonly name: string | Record<string, string>;
            };
            export type ManagedGroupData = {
                readonly id: number;
                readonly user_id: number;
                readonly name: string;
                readonly slug: string;
                readonly content: string | null;
                readonly footer: string | null;
                readonly is_published: boolean;
                readonly allow_registration: boolean;
                readonly locale: string;
                readonly can_edit: boolean;
                readonly sidebar: number | null;
                readonly page_size: number | null;
                readonly theme: App.DataTransferObjects.Blogger.BlogThemeData | null;
                readonly posts: App.DataTransferObjects.Blogger.ManagedPostData[];
                readonly created_at: string | null;
            };
            export type ManagedPostData = {
                readonly id: number;
                readonly blog_id: number | null;
                readonly group_id: number | null;
                readonly seo_title?: string | null;
                readonly title: string;
                readonly slug: string;
                readonly excerpt: string | null;
                readonly summary?: string | null;
                readonly content?: string | null;
                readonly is_published: boolean;
                readonly visibility: 'public' | 'registered' | 'unlisted' | 'extension' | 'restricted';
                readonly allow_comments?: boolean;
                readonly comments_max_depth?: number;
                readonly published_at: string | null;
                readonly created_at: string | null;
                readonly extensions?: {
                    id: number;
                    title: string;
                    excerpt: string | null;
                    content: string | null;
                    attachment: {
                        display_order: number;
                    };
                }[];
                readonly related_posts?: {
                    id: number;
                    blog_id: number;
                    related_post_id: number;
                    reason: string | null;
                    display_order: number;
                    related_post?: {
                        id: number;
                        title: string;
                        slug: string;
                    };
                }[];
                readonly external_links?: {
                    id: number;
                    post_id: number;
                    title: string;
                    url: string;
                    description: string | null;
                    reason: string | null;
                    display_order: number;
                }[];
                readonly tags?: {
                    id: number;
                    blog_id: number;
                    name: string;
                    slug: string;
                }[];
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
        namespace Dashboard {
            export type BlogStatsData = {
                readonly id: number;
                readonly name: string;
                readonly posts_count: number;
                readonly lifetime_views: number;
                readonly daily_subscriptions_count: number;
                readonly weekly_subscriptions_count: number;
            };
            export type BotStatsData = {
                readonly last_seen: App.DataTransferObjects.Dashboard.BotViewData[];
                readonly top_hits: App.DataTransferObjects.Dashboard.BotViewData[];
                readonly total_hits: number;
            };
            export type BotViewData = {
                readonly id: number;
                readonly name: string;
                readonly matched_fragment: string;
                readonly hits: number;
                readonly last_seen_at: string;
            };
            export type FontUsageData = {
                readonly bloggers: {
                    id: number;
                    name: string;
                }[];
                readonly selectedBloggerId: number | null;
                readonly fonts: {
                    value: string;
                    label: string;
                    count: number;
                    blogs: string[];
                }[];
            };
            export type NewsletterSubscriptionData = {
                readonly email: string;
                readonly subscriptions: {
                    blog: string;
                    frequency: string;
                }[];
            };
            export type PostPerformanceData = {
                readonly id: number;
                readonly title: string;
                readonly ratio: number;
            };
            export type PostTimelineData = {
                readonly id: number;
                readonly title: string;
                readonly published_at: string;
                readonly views: {
                    total: number;
                    year: number;
                    half_year: number;
                    month: number;
                    week: number;
                    day: number;
                };
            };
            export type SeoTitleIssueData = {
                readonly type: 'blog' | 'post';
                readonly blog_id: number;
                readonly post_id: number | null;
                readonly blog_name: string;
                readonly title: string;
                readonly length: number;
                readonly edit_url: string;
            };
            export type UserAgentData = {
                readonly id: number;
                readonly name: string;
            };
            export type UserAgentStatsData = {
                readonly last_unique: App.DataTransferObjects.Dashboard.UserAgentData[];
                readonly last_added: App.DataTransferObjects.Dashboard.UserAgentData[];
            };
        }
        namespace Newsletter {
            export type BlogOptionData = {
                readonly id: number;
                readonly name: string;
                readonly slug: string;
                readonly locale: string;
            };
            export type ExistingSubscriptionData = {
                readonly blog_id: number;
                readonly frequency: 'daily' | 'weekly';
                readonly send_time: string | null;
                readonly send_time_weekend: string | null;
                readonly send_day: number | null;
            };
        }
        namespace PrivateMessaging {
            export type ConversationContextOptionData = {
                readonly id: number;
                readonly name: string;
            };
            export type ConversationFiltersData = {
                readonly context: 'blog' | 'group';
                readonly context_id: number | null;
                readonly sort_by: 'subject' | 'created_at' | 'updated_at';
                readonly sort_dir: 'asc' | 'desc';
                readonly per_page: number;
            };
            export type ConversationPaginationData = {
                readonly current_page: number;
                readonly last_page: number;
                readonly per_page: number;
                readonly total: number;
                readonly links: {
                    url: string | null;
                    label: string;
                    active: boolean;
                }[];
            };
            export type ConversationSourceData = {
                readonly type: 'post' | 'blog' | 'group';
                readonly label: string;
                readonly url: string;
            };
            export type PrivateConversationData = {
                readonly id: number;
                readonly blog_id: number | null;
                readonly group_id: number | null;
                readonly post_id: number | null;
                readonly subject: string;
                readonly source: App.DataTransferObjects.PrivateMessaging.ConversationSourceData | null;
                readonly initiator?: {
                    id: number;
                    name: string;
                } | null;
                readonly owner?: {
                    id: number;
                    name: string;
                } | null;
                readonly messages_count?: number | null;
                readonly messages?: {
                    id: number;
                    private_conversation_id: number;
                    user_id: number;
                    content: string;
                    author?: {
                        id: number;
                        name: string;
                    };
                    created_at: string | null;
                    updated_at: string | null;
                    can_edit: boolean;
                }[];
                readonly email_notifications: boolean | null;
                readonly created_at: string | null;
                readonly updated_at: string | null;
            };
            export type PrivateMessageData = {
                readonly id: number;
                readonly private_conversation_id: number;
                readonly user_id: number;
                readonly content: string;
                readonly author?: {
                    id: number;
                    name: string;
                } | null;
                readonly created_at: string | null;
                readonly updated_at: string | null;
                readonly can_edit: boolean;
            };
        }
        namespace Stats {
            export type BlogStatsRow = {
                readonly blog_id: number;
                readonly name: string;
                readonly owner_id: number;
                readonly owner_name: string;
                readonly views: number | null;
                readonly total_views: number;
                readonly unique_views: number | null;
                readonly total_unique_views: number;
                readonly post_views: number | null;
                readonly total_post_views: number;
                readonly unique_post_views: number | null;
                readonly total_unique_post_views: number;
                readonly markdown_views: number | null;
                readonly total_markdown_views: number;
            };
            export type PostStatsRow = {
                readonly post_id: number;
                readonly title: string;
                readonly views: number | null;
                readonly total_views: number;
                readonly unique_views: number | null;
                readonly total_unique_views: number;
                readonly bot_views: number | null;
                readonly total_bot_views: number;
                readonly anonymous_views: number | null;
                readonly total_anonymous_views: number;
                readonly markdown_views: number | null;
                readonly total_markdown_views: number;
            };
            export type StatsFilterData = {
                readonly range: App.Enums.StatsRange;
                readonly sort: App.Enums.StatsSort;
                readonly size: number;
                readonly blogger_id: number | null;
                readonly blog_id: number | null;
                readonly group_by: 'visitor_id' | 'fingerprint';
                readonly visitor_type: 'all' | 'bots' | 'anonymous' | 'markdown';
            };
            export type StatsOptionData = {
                readonly id: number;
                readonly name: string;
            };
            export type VisitorStatsRow = {
                readonly visitor_label: string;
                readonly blog_views: number;
                readonly post_views: number;
                readonly views: number;
                readonly lifetime_views: number;
                readonly user_agent: string | null;
                readonly last_seen_at: string | null;
                readonly row_id: string | null;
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
            | 'views_desc'
            | 'views_asc'
            | 'name_asc'
            | 'name_desc'
            | 'title_asc'
            | 'title_desc'
            | 'last_seen_asc'
            | 'last_seen_desc'
            | 'last_viewed_asc'
            | 'last_viewed_desc';
        export type UserRole = 'admin' | 'blogger' | 'user';
    }
}
