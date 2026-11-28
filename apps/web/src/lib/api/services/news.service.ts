import { apiClient } from "../client";
import { ApiError } from "../errors";
import { logger } from "@/lib/logger";
import type {
  BlogPost,
  ArticleCategory,
  NewsPageHeaderConfig,
  NewsletterConfig,
} from "@/interface/news";
import {
  NEWS_PAGE_HEADER,
  FEATURED_POST,
  NEWS_CATEGORIES,
  NEWSLETTER_CONFIG,
  getArticleBySlug as getFallbackArticleBySlug,
  getPublishedArticles,
} from "@/constants/news";

const isDev = process.env.NODE_ENV === "development";
const NEWS_REVALIDATE_SECONDS = isDev ? 0 : 60;

interface RawArticleCategory {
  id: number;
  name: string;
  slug: string;
  articles_count?: number;
}

interface RawArticle {
  id: number;
  title: string;
  slug: string;
  excerpt?: string;
  content?: string;
  featured_image?: string;
  imageSrc?: string;
  detailImageSrc?: string;
  caption?: string;
  author_name?: string;
  authorName?: string;
  author?: {
    name?: string;
    avatar?: string;
  };
  is_featured?: boolean;
  isFeatured?: boolean;
  is_published?: boolean;
  isPublished?: boolean;
  published_at?: string;
  publishedAt?: string;
  published_date_formatted?: string;
  date?: string;
  read_time?: string;
  readTime?: string;
  category?: RawArticleCategory | string;
  category_id?: number;
  categoryId?: number;
  categorySlug?: string;
}

interface RawArticlesPaginatedResponse {
  data: RawArticle[];
  pagination?: {
    total: number;
    per_page: number;
    current_page: number;
    last_page: number;
  };
}

/**
 * Normalizes raw API response into strict BlogPost interface.
 */
function normalizeArticle(raw: RawArticle): BlogPost {
  const categoryName =
    typeof raw.category === "object" && raw.category !== null
      ? raw.category.name
      : typeof raw.category === "string"
      ? raw.category
      : "Servicing";

  const categorySlug =
    typeof raw.category === "object" && raw.category !== null
      ? raw.category.slug
      : raw.categorySlug ||
        categoryName.toLowerCase().replace(/[^a-z0-9]+/g, "-");

  const authorName =
    raw.author?.name || raw.author_name || raw.authorName || "MCS Network Team";

  const author = {
    name: authorName,
    avatar: raw.author?.avatar || "/images/author-team.jpg",
  };

  const imageSrc =
    raw.featured_image ||
    raw.imageSrc ||
    raw.detailImageSrc ||
    "/images/news-featured.jpg";

  const readTime = raw.readTime || raw.read_time || "4 min read";

  const date =
    raw.date ||
    raw.published_date_formatted ||
    (raw.published_at
      ? new Date(raw.published_at).toLocaleDateString("en-GB", {
          day: "numeric",
          month: "short",
          year: "numeric",
        })
      : "Recent");

  return {
    id: raw.id,
    slug: raw.slug,
    title: raw.title,
    excerpt: raw.excerpt || "",
    content: raw.content || "",
    category: categoryName,
    categorySlug,
    category_id: raw.category_id || raw.categoryId,
    categoryId: raw.categoryId || raw.category_id,
    author,
    authorName,
    author_name: authorName,
    date,
    publishedAt: raw.published_at || raw.publishedAt,
    published_at: raw.published_at || raw.publishedAt,
    readTime,
    read_time: readTime,
    imageSrc,
    detailImageSrc: raw.detailImageSrc || imageSrc,
    caption: raw.caption,
    isFeatured: Boolean(raw.is_featured ?? raw.isFeatured ?? false),
    is_featured: Boolean(raw.is_featured ?? raw.isFeatured ?? false),
    isPublished: Boolean(raw.is_published ?? raw.isPublished ?? true),
    is_published: Boolean(raw.is_published ?? raw.isPublished ?? true),
  };
}

export const newsService = {
  /**
   * Fetches published articles list with optional category filter.
   * Calls GET /api/news with ISR caching and fallback to static constants.
   */
  async getArticles(params?: {
    category?: string;
    is_featured?: boolean;
    per_page?: number;
  }): Promise<BlogPost[]> {
    const query = new URLSearchParams();
    if (params?.category && params.category !== "All Posts") {
      query.set("category", params.category);
    }
    if (params?.is_featured !== undefined) {
      query.set("is_featured", String(params.is_featured));
    }
    if (params?.per_page) {
      query.set("per_page", String(params.per_page));
    }

    const endpoint = `/news${query.toString() ? `?${query.toString()}` : ""}`;

    try {
      const res = await apiClient<RawArticlesPaginatedResponse | RawArticle[]>(
        endpoint,
        {
          revalidate: NEWS_REVALIDATE_SECONDS,
          cache: isDev ? "no-store" : undefined,
          tags: ["news-articles"],
        }
      );

      const items = Array.isArray(res.data)
        ? res.data
        : res.data?.data && Array.isArray(res.data.data)
        ? res.data.data
        : null;

      // If the API responded successfully with an array (even if empty []), respect it!
      if (items !== null) {
        return items.map(normalizeArticle);
      }

      return Array.from(getPublishedArticles());
    } catch (err) {
      logger.warn(
        `[newsService] Failed to load articles from ${endpoint}, falling back to static constants:`,
        err instanceof Error ? err.message : String(err)
      );
      return Array.from(getPublishedArticles());
    }
  },

  /**
   * Fetches the single featured hero article.
   * Calls GET /api/news/featured with fallback to static FEATURED_POST.
   */
  async getFeaturedArticle(): Promise<BlogPost> {
    try {
      const res = await apiClient<RawArticle>("/news/featured", {
        revalidate: NEWS_REVALIDATE_SECONDS,
        cache: isDev ? "no-store" : undefined,
        tags: ["news-featured"],
      });

      if (res.data && res.data.title) {
        return normalizeArticle(res.data);
      }

      return FEATURED_POST;
    } catch (err) {
      // If backend explicitly returned 404 (no featured or no published articles)
      if (err instanceof ApiError && err.status === 404) {
        return FEATURED_POST;
      }
      logger.warn(
        "[newsService] Failed to load featured article, falling back to static constants:",
        err instanceof Error ? err.message : String(err)
      );
      return FEATURED_POST;
    }
  },

  /**
   * Fetches a single article by its slug.
   * Calls GET /api/news/{slug} with fallback to static constants only on network failure.
   */
  async getArticleBySlug(slug: string): Promise<BlogPost | null> {
    try {
      const res = await apiClient<RawArticle>(`/news/${slug}`, {
        revalidate: NEWS_REVALIDATE_SECONDS,
        cache: isDev ? "no-store" : undefined,
        tags: ["news-articles", `news-article:${slug}`],
      });

      if (res.data && res.data.slug) {
        return normalizeArticle(res.data);
      }

      return null;
    } catch (err) {
      // If backend explicitly returned 404, the article was deleted or does not exist. Return null so Next.js shows notFound()!
      if (err instanceof ApiError && err.status === 404) {
        return null;
      }

      logger.warn(
        `[newsService] Failed to load article /news/${slug}, falling back to static constants:`,
        err instanceof Error ? err.message : String(err)
      );
      return getFallbackArticleBySlug(slug) || null;
    }
  },

  /**
   * Fetches all active categories with article counts.
   * Calls GET /api/news/categories with fallback to NEWS_CATEGORIES.
   */
  async getCategories(): Promise<string[]> {
    try {
      const res = await apiClient<ArticleCategory[]>("/news/categories", {
        revalidate: NEWS_REVALIDATE_SECONDS,
        cache: isDev ? "no-store" : undefined,
        tags: ["news-categories"],
      });

      if (Array.isArray(res.data) && res.data.length > 0) {
        const names = res.data.map((c) => c.name);
        return ["All Posts", ...names];
      }

      return Array.from(NEWS_CATEGORIES);
    } catch (err) {
      logger.warn(
        "[newsService] Failed to load news categories, falling back to static constants:",
        err instanceof Error ? err.message : String(err)
      );
      return Array.from(NEWS_CATEGORIES);
    }
  },

  /**
   * Fetches aggregated news page data for the listing page in parallel.
   */
  async getNewsPageData(): Promise<{
    header: NewsPageHeaderConfig;
    featuredPost: BlogPost;
    posts: BlogPost[];
    categories: string[];
    newsletter: NewsletterConfig;
  }> {
    const [featuredPost, posts, categories] = await Promise.all([
      this.getFeaturedArticle(),
      this.getArticles({ per_page: 12 }),
      this.getCategories(),
    ]);

    return {
      header: NEWS_PAGE_HEADER,
      featuredPost,
      posts,
      categories,
      newsletter: NEWSLETTER_CONFIG,
    };
  },

  /**
   * Submits an email subscription to the newsletter (POST /api/newsletter/subscribe).
   */
  async subscribeNewsletter(email: string): Promise<{
    success: boolean;
    message: string;
  }> {
    try {
      const res = await apiClient<{ email: string }>("/newsletter/subscribe", {
        method: "POST",
        body: { email },
      });

      return {
        success: res.success ?? true,
        message:
          res.message ||
          "Thank you for subscribing to the MCS Network newsletter!",
      };
    } catch (err: unknown) {
      const errorObj = err as { message?: string };
      return {
        success: false,
        message:
          errorObj.message ||
          "Failed to subscribe to newsletter. Please check your email and try again.",
      };
    }
  },
};

/** Alias for consistency across codebase naming */
export const articlesService = newsService;
