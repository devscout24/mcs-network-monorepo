/**
 * @file Legal interfaces for MCS Network.
 */

/** Interface for a full legal document. */
export interface LegalDocument {
  /** Category badge or eyebrow (e.g. "LEGAL"). */
  tag?: string;
  /** Main document title (e.g. "Terms & Services"). */
  title: string;
  /** Explanatory subtitle. */
  subtitle: string;
  /** Formatted last updated date string. */
  lastUpdated?: string;
  /**
   * Complete body content string in one place (HTML string).
   * Enables direct CMS/backend HTML payload rendering without extra section arrays.
   */
  bodyHtml: string;
}

/** Complete legal page data bundle with SEO metadata. */
export interface LegalPageData extends LegalDocument {
  meta?: {
    title?: string;
    description?: string;
  };
}

/** API response data shape from /api/content/pages/{slug} for dynamic/legal pages. */
export interface LegalDocumentBundle {
  page?: {
    id?: number;
    slug?: string;
    name?: string;
    title?: string;
    tag?: string;
    subtitle?: string;
    content?: string;
    bodyHtml?: string;
    lastUpdated?: string;
    meta_title?: string;
    meta_description?: string;
  };
}
