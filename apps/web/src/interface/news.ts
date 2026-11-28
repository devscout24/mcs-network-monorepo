/**
 * @file News and article interfaces for MCS Network.
 * Mirrors the Laravel CMS models (Article, ArticleCategory) and public API schemas.
 */

/**
 * Category model representing Laravel ArticleCategory.
 */
export interface ArticleCategory {
  id: number;
  name: string;
  slug: string;
}

/**
 * Interface representing a blog post or news article.
 * Fully compatible with the Laravel Article model and public API endpoints:
 * - GET /api/news
 * - GET /api/news/featured
 */
export interface BlogPost {
  /** Primary numeric ID from database. */
  id: number;
  /** URL slug identifier. */
  slug: string;
  /** Article headline. */
  title: string;
  /** Short summary or teaser. */
  excerpt: string;
  /** Foreign key pointing to ArticleCategory. */
  categoryId?: number;
  /** Foreign key in snake_case matching database schema. */
  category_id?: number;
  /** Category display name (e.g. 'Company News', 'Servicing'). */
  category: string;
  /** Category URL slug (e.g. 'company-news', 'servicing'). */
  categorySlug?: string;
  /** Optional nested category object. */
  categoryData?: ArticleCategory;
  /** Direct author name string matching database column author_name. */
  authorName?: string;
  author_name?: string;
  /** Author details with name and avatar path for UI. */
  author: {
    name: string;
    avatar?: string;
  };
  /** Publication date formatted for display (e.g. '15 Jul 2026'). */
  date: string;
  /** ISO datetime string matching database published_at column. */
  publishedAt?: string;
  published_at?: string;
  /** Estimated reading duration (e.g. '4 min read'). */
  readTime: string;
  read_time?: string;
  /** Card thumbnail image path or URL. */
  imageSrc: string;
  /** Detail hero image path or URL (optional, falls back to imageSrc). */
  detailImageSrc?: string;
  /** Optional image caption. */
  caption?: string;
  /**
   * Article body HTML markup (generated via Summernote / WYSIWYG editor).
   * Supports h2, h3, p, strong, ul, ol, li, blockquote, a.
   */
  content: string;
  /**
   * Whether this is the single active featured post across the platform.
   * System enforces: strictly one article can have isFeatured: true at a time.
   */
  isFeatured: boolean;
  is_featured?: boolean;
  /**
   * Whether the article is published and visible on public routes.
   */
  isPublished: boolean;
  is_published?: boolean;
}

/** Type alias so code can use either BlogPost or Article interchangeably. */
export type Article = BlogPost;

/** Header configuration for news listing page. */
export interface NewsPageHeaderConfig {
  tag: string;
  title: string;
  description: string;
}

/** Interface for newsletter subscription banner configuration. */
export interface NewsletterConfig {
  title: string;
  description: string;
  placeholder: string;
  buttonText: string;
  successMessage: string;
}

/** Standard JSON API response wrapper for single article (GET /api/news/featured or /api/news/{id}). */
export interface ArticleApiResponse {
  data: BlogPost;
}

/** Standard JSON API response wrapper for article collection (GET /api/news). */
export interface ArticlesListApiResponse {
  data: BlogPost[];
}
