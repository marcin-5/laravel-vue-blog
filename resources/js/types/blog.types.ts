// Consolidated blog-related types (public + admin)

// Public blog types (from resources/js/types/blog.ts)
import type { InertiaForm } from '@inertiajs/vue3';
import type { ComputedRef, Ref } from 'vue';
import type { SEO } from './index';

export type { InertiaForm } from '@inertiajs/vue3';

export type BlogTheme = App.DataTransferObjects.Blogger.BlogThemeData;

export type ThemeColors = NonNullable<App.DataTransferObjects.Blogger.BlogThemeData['light']>;

export type ThemeManagementEntity = App.DataTransferObjects.Blogger.ThemeManagementEntityData;

export type Blog = App.DataTransferObjects.PublicBlogData;

export type BlogItem = App.DataTransferObjects.WelcomeBlogData;

export type PostItem = Pick<App.DataTransferObjects.PublicPostData, 'id' | 'title' | 'slug'> & Partial<App.DataTransferObjects.PublicPostData>;

export type PublicPostExtension = NonNullable<App.DataTransferObjects.PublicPostDetailData['extensions']>[number];

export interface PostHeaderData {
    id: number;
    title: string;
    slug: string;
    author: string;
    author_email: string | null;
    contentHtml: string;
    published_at?: string | null;
    private_message_url?: string | null;
}

export interface PostExtension {
    id: number;
    title: string;
    content: string;
    contentHtml?: string;
    excerpt?: string | null;
    is_published?: boolean;
}

export type PostDetails = App.DataTransferObjects.PublicPostDetailData;

export type Thread = NonNullable<App.DataTransferObjects.PublicPostDetailData['threads']>[number];

export type Comment = App.DataTransferObjects.CommentData;

type GeneratedNavigation = NonNullable<App.DataTransferObjects.PublicBlogChromeData['navigation']>;

export type NavPost = NonNullable<GeneratedNavigation['prevPost']>;

export type BreadcrumbItem = NonNullable<App.DataTransferObjects.PublicBlogChromeData['navigation']>['breadcrumbs'][number];

export type Navigation = Partial<GeneratedNavigation> & Pick<GeneratedNavigation, 'landingUrl'>;

/** Layout-level data shared by every public blog page. */
export type BlogChrome = App.DataTransferObjects.PublicBlogChromeData;

/** Posts listing shown in the sidebar/stacked area of public blog pages. */
export type PostListing = App.DataTransferObjects.PublicPostListingData;

/** Common Inertia props shared by public blog pages. */
export interface PublicBlogPageProps {
    blog: Blog;
    chrome: BlogChrome;
    listing?: PostListing | null;
    seo?: SEO;
    viewStats?: ViewStats | null;
}

export interface PublicBlogLandingPageProps extends Omit<PublicBlogPageProps, 'blog'> {
    blog: PublicBlogDetail;
    landingHtml: string;
    listing: PostListing;
}

export interface PublicBlogPostPageProps extends PublicBlogPageProps {
    post: PostDetails;
    listing: PostListing;
}

export type PublicBlogStaticPageProps = Omit<PublicBlogPageProps, 'blog'> & { blog: PublicBlogDetail };

export type RecommendedLinkItem = App.DataTransferObjects.PublicRecommendedLinkData;

export type RecommendedLinkCategoryItem = App.DataTransferObjects.PublicRecommendedLinkCategoryData;

export interface PublicBlogRecommendedLinksPageProps extends PublicBlogStaticPageProps {
    recommendedLinks: RecommendedLinkItem[];
    recommendedLinkCategories: RecommendedLinkCategoryItem[];
    seo: SEO;
}

export interface PublicBlogContactPageProps extends PublicBlogStaticPageProps {
    recipientName?: string;
    submitUrl: string;
}

export type CategoryItem = App.DataTransferObjects.WelcomeCategoryData;

// Admin types (from resources/js/types/index.d.ts)
export type Category = App.DataTransferObjects.Blogger.ManagedCategoryData;

export type PostVisibility = App.DataTransferObjects.Blogger.ManagedPostData['visibility'];

export type PostExtensionPivot = NonNullable<App.DataTransferObjects.Blogger.ManagedPostData['extensions']>[number];

type GeneratedRelatedPost = NonNullable<App.DataTransferObjects.Blogger.ManagedPostData['related_posts']>[number];

export type RelatedPostItem = Omit<GeneratedRelatedPost, 'id' | 'related_post'> & Partial<Pick<GeneratedRelatedPost, 'id' | 'related_post'>>;

type GeneratedExternalLink = NonNullable<App.DataTransferObjects.Blogger.ManagedPostData['external_links']>[number];

export type ExternalLinkItem = Omit<GeneratedExternalLink, 'id' | 'post_id'> & Partial<Pick<GeneratedExternalLink, 'id' | 'post_id'>>;

export type Tag = NonNullable<App.DataTransferObjects.PublicPostData['tags']>[number];

export type AdminPostItem = App.DataTransferObjects.Blogger.ManagedPostData;

export type AdminBlog = App.DataTransferObjects.Blogger.ManagedBlogData;

export type EditableBlog = Pick<
    AdminBlog,
    | 'id'
    | 'name'
    | 'seo_title'
    | 'seo_description'
    | 'about_seo_description'
    | 'contact_seo_description'
    | 'slug'
    | 'description'
    | 'motto'
    | 'footer'
    | 'about'
    | 'is_published'
    | 'allow_multiple_tag_filtering'
    | 'locale'
    | 'sidebar'
    | 'page_size'
    | 'categories'
    | 'landing_page'
>;

export type AdminGroup = App.DataTransferObjects.Blogger.ManagedGroupData;

export type ViewStats = App.DataTransferObjects.ViewStatsData;

export type PublicBlogDetail = App.DataTransferObjects.PublicBlogDetailData;

export interface ListItemProps<T extends ManageableItem> {
    item: T;
    postEditForm?: InertiaForm<PostFormData>;
    postForm?: InertiaForm<PostFormData>;
    editForm?: InertiaForm<BlogFormData> | InertiaForm<GroupFormData>;
    isEditing?: boolean;
    isCreatingPost?: boolean;
    isPostsExpanded?: boolean;
    editingPostId?: number | null;
    creatingExtensionId?: number | null;
    editingExtensionId?: number | null;
    extensionForm?: InertiaForm<ExtensionFormData>;
    extensionEditForm?: InertiaForm<ExtensionFormData>;
}

export interface ListItemEmits<T extends ManageableItem, P extends AdminPostItem> {
    (e: 'edit', item: T): void;
    (e: 'createPost', item: T): void;
    (e: 'togglePosts', item: T): void;
    (e: 'submitEdit', form: InertiaForm<BlogFormData> | InertiaForm<GroupFormData>, item: T): void;
    (e: 'cancelEdit'): void;
    (e: 'submitCreatePost', form: InertiaForm<PostFormData>): void;
    (e: 'cancelCreatePost'): void;
    (e: 'editPost', post: P): void;
    (e: 'submitEditPost', form: InertiaForm<PostFormData>, post: P): void;
    (e: 'cancelEditPost'): void;
    (e: 'createExtension', post: P): void;
    (e: 'submitCreateExtension', form: InertiaForm<ExtensionFormData>, post: P): void;
    (e: 'cancelCreateExtension'): void;
    (e: 'editExtension', extension: PostExtension): void;
    (e: 'submitEditExtension', form: InertiaForm<ExtensionFormData>, extension: PostExtension): void;
    (e: 'applyEditExtension', form: InertiaForm<ExtensionFormData>, extension: PostExtension): void;
    (e: 'cancelEditExtension'): void;
    (e: 'postUpdated'): void;
}

export interface ManageableItem {
    id: number;
    name: string;
    slug: string;
    is_published: boolean;
    posts?: AdminPostItem[];
}

export interface BloggerItemActions<P extends AdminPostItem = AdminPostItem> {
    edit(): void;
    createPost(): void;
    togglePosts(): void;
    editPost(post: P): void;
    cancelEdit(): void;
    cancelCreatePost(): void;
    submitEdit(): void;
    submitCreatePost(): void;
    cancelEditPost(): void;
    submitEditPost(): void;
    createExtension(post: P): void;
    submitCreateExtension(post: P): void;
    cancelCreateExtension(): void;
    editExtension(extension: PostExtension): void;
    submitEditExtension(extension: PostExtension, closeOnSuccess?: boolean): void;
    cancelEditExtension(): void;
}

export interface BloggerItemContext<
    T extends ManageableItem,
    P extends AdminPostItem = AdminPostItem,
    TFormData extends BlogFormData | GroupFormData = GroupFormData,
> {
    item: T;
    sourceContext: 'blog' | 'group';
    subtitle?: string;
    isEditing: boolean;
    isCreatingPost: boolean;
    isPostsExpanded: boolean;
    editingPostId: number | null;
    editForm?: InertiaForm<TFormData>;
    postEditForm?: InertiaForm<PostFormData>;
    actions: BloggerItemActions<P>;
}

// ===== Blog form/composable shared types =====
export type PreviewLayout = 'horizontal' | 'vertical';

export interface MarkdownPreviewTranslations {
    cancel: string;
    create: string;
    save: string;
    exitPreview: string;
    markdownLabel: string;
    previewLabel: string;
    previewModeTitle: string;
    horizontalLayout: string;
    verticalLayout: string;
    closePreview: string;
    preview: string;
    fullPreview: string;
    splitView: string;
    decreaseRows: string;
    increaseRows: string;
    decreasePreviewHeight: string;
    increasePreviewHeight: string;
}

export interface BlogContentFieldTranslations {
    label: string;
    placeholder: string;
    markdown: MarkdownPreviewTranslations;
}

export interface BlogContentTranslations {
    description: BlogContentFieldTranslations;
    landingContent: BlogContentFieldTranslations;
    about: BlogContentFieldTranslations;
    footer: BlogContentFieldTranslations;
}

export interface MarkdownPreviewSection {
    isPreviewMode: Ref<boolean>;
    isFullPreview: Ref<boolean>;
    isPreviewVisible: ComputedRef<boolean>;
    previewLayout: Ref<PreviewLayout>;
    previewHtml: Ref<string>;
    togglePreview: (content: string) => void;
    toggleFullPreview: (content: string) => void;
    setLayout: (layout: PreviewLayout) => void;
    handleInput: (content: string, previewIsVisible?: boolean) => void;
    renderMarkdown: (content: string) => Promise<void>;
}

export interface PostFormData {
    blog_id?: number | null;
    group_id?: number | null;
    title: string;
    seo_title: string;
    excerpt: string;
    summary: string;
    content: string;
    is_published: boolean;
    visibility: PostVisibility;
    allow_comments: boolean;
    comments_max_depth: number;
    related_posts: RelatedPostItem[];
    external_links: ExternalLinkItem[];
    tags: string[];
}

export interface ExtensionFormData {
    title: string;
    content: string;
    is_published: boolean;
}

export type ThreadAuthor = NonNullable<NonNullable<App.DataTransferObjects.PublicThreadData['author']>>;

export type ThreadItem = App.DataTransferObjects.PublicThreadData;

export type CommentItem = App.DataTransferObjects.CommentData;

export interface UsePostFormLogicOptions {
    post?: AdminPostItem;
    blogId?: number;
    isEdit?: boolean;
    externalForm?: InertiaForm<PostFormData>;
}

export interface BlogFormData {
    name: string;
    seo_title: string | null;
    seo_description: string | null;
    about_seo_description: string | null;
    contact_seo_description: string | null;
    description: string | null;
    footer: string | null;
    motto: string | null;
    is_published: boolean;
    allow_multiple_tag_filtering: boolean;
    locale: string;
    sidebar: number;
    page_size: number;
    categories: number[];
    landing_content: string | null;
    about: string | null;
}

export interface GroupFormData {
    name: string;
    content: string | null;
    footer: string | null;
    is_published: boolean;
    allow_registration: boolean;
    locale: string;
    sidebar: number;
    page_size: number;
}

export interface UseBlogFormLogicOptions {
    blog?: EditableBlog;
    isEdit?: boolean;
    defaultLocale?: string;
    externalForm?: InertiaForm<BlogFormData>;
}

export interface UseGroupFormLogicOptions {
    group?: AdminGroup;
    isEdit?: boolean;
    externalForm?: InertiaForm<GroupFormData>;
}
