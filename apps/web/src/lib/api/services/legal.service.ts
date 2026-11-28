import { apiClient } from "../client";
import { logger } from "@/lib/logger";
import type {
  LegalPageData,
  LegalDocumentBundle,
} from "@/interface/legal";
import {
  TERMS_AND_SERVICES_CONTENT,
  PRIVACY_POLICY_CONTENT,
} from "@/constants/legal";

const isDev = process.env.NODE_ENV === "development";

export const legalService = {
  /**
   * Fetches legal document content bundle (/api/content/pages/{slug})
   * with seamless fallback to static constants.
   */
  async getLegalDocument(slug: string): Promise<LegalPageData> {
    const normalizedSlug =
      slug === "terms"
        ? "terms-and-services"
        : slug === "privacy"
        ? "privacy-policy"
        : slug;

    const fallback =
      normalizedSlug === "privacy-policy"
        ? PRIVACY_POLICY_CONTENT
        : TERMS_AND_SERVICES_CONTENT;

    try {
      const res = await apiClient<LegalDocumentBundle>(
        `/content/pages/${normalizedSlug}`,
        {
          revalidate: isDev ? 0 : 300,
          cache: isDev ? "no-store" : undefined,
          tags: ["cms-page:legal", `cms-page:${normalizedSlug}`],
        }
      );

      const page = res.data?.page;
      if (!page) {
        return {
          ...fallback,
          meta: {
            title: `${fallback.title} | MCS Network`,
            description: fallback.subtitle,
          },
        };
      }

      const title = page.title || page.name || fallback.title;
      const subtitle = page.subtitle || page.meta_description || fallback.subtitle;
      const bodyHtml = page.bodyHtml || page.content || fallback.bodyHtml;
      const lastUpdated = page.lastUpdated || fallback.lastUpdated;

      return {
        tag: page.tag || "LEGAL",
        title,
        subtitle,
        lastUpdated,
        bodyHtml,
        meta: {
          title: page.meta_title || `${title} | MCS Network`,
          description: page.meta_description || subtitle,
        },
      };
    } catch (err) {
      logger.warn(
        `[legalService] Failed to load /content/pages/${normalizedSlug} from backend, falling back to static constants:`,
        err instanceof Error ? err.message : String(err)
      );

      return {
        ...fallback,
        meta: {
          title: `${fallback.title} | MCS Network`,
          description: fallback.subtitle,
        },
      };
    }
  },

  /**
   * Fetches an arbitrary dynamic CMS document page (/api/content/pages/{slug}).
   * Returns null if the page does not exist (404) or is inactive,
   * enabling Next.js notFound() trigger.
   */
  async getDynamicPage(slug: string): Promise<LegalPageData | null> {
    try {
      const res = await apiClient<LegalDocumentBundle>(
        `/content/pages/${slug}`,
        {
          revalidate: isDev ? 0 : 300,
          cache: isDev ? "no-store" : undefined,
          tags: ["cms-page:dynamic", `cms-page:${slug}`],
        }
      );

      const page = res.data?.page;
      if (!page) {
        return null;
      }

      const title = page.title || page.name || "Document";
      const subtitle = page.subtitle || page.meta_description || "";
      const bodyHtml = page.bodyHtml || page.content || "";
      const lastUpdated = page.lastUpdated || "";

      return {
        tag: page.tag || "POLICY",
        title,
        subtitle,
        lastUpdated,
        bodyHtml,
        meta: {
          title: page.meta_title || `${title} | MCS Network`,
          description: page.meta_description || subtitle,
        },
      };
    } catch (err) {
      logger.warn(
        `[legalService] Failed to load dynamic page /content/pages/${slug}:`,
        err instanceof Error ? err.message : String(err)
      );
      return null;
    }
  },

  /**
   * Fetches all active dynamic pages for static path generation or sitemaps.
   */
  async getAllDynamicPages(): Promise<Array<{ id: number; slug: string; name: string }>> {
    try {
      const res = await apiClient<Array<{ id: number; slug: string; name: string; is_dynamic?: boolean }>>(
        "/content/pages",
        {
          revalidate: isDev ? 0 : 300,
          cache: isDev ? "no-store" : undefined,
          tags: ["cms-pages:list"],
        }
      );

      if (!res.data || !Array.isArray(res.data)) {
        return [];
      }

      // Filter only dynamic pages and exclude system pages that have dedicated static routes
      const systemSlugs = new Set([
        "home",
        "about",
        "about-us",
        "services",
        "contact",
        "contact-us",
        "engineer-application",
        "engineer-training",
        "engineer-login",
        "set-password",
        "forgot-password",
        "global",
        "news",
        "booking",
        "book",
      ]);

      return res.data
        .filter((p) => p.slug && !systemSlugs.has(p.slug))
        .map((p) => ({
          id: p.id,
          slug: p.slug,
          name: p.name,
        }));
    } catch {
      return [];
    }
  },
};
