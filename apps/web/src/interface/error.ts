/**
 * @file Interface definitions for Error and Not Found (404) states.
 * Follows the CMS-ready data contract standard defined in SKILL.md.
 */

/**
 * Action link definition for error/not-found screen buttons.
 */
export interface ActionLink {
  /** Text label displayed on the button or link. */
  label: string;
  /** Destination route or URL. */
  href: string;
}

/**
 * Quick navigation link suggestion shown on 404 or error screens.
 */
export interface QuickLinkItem {
  /** Display title for the link. */
  title: string;
  /** Brief description explaining what the page is for. */
  description?: string;
  /** Destination path. */
  href: string;
}

/**
 * Data contract for the 404 Not Found screen.
 */
export interface NotFoundContent {
  /** Numeric status code representation, e.g. "404". */
  statusCode?: string;
  /** Eyebrow tag / pill text, e.g. "Page Not Found". */
  tag: string;
  /** Main heading title. */
  title: string;
  /** Supportive explanatory paragraph. */
  description: string;
  /** Primary call-to-action button (e.g. Return to Homepage). */
  primaryAction: ActionLink;
  /** Optional secondary action button (e.g. Contact Support or View Services). */
  secondaryAction?: ActionLink;
  /** Optional heading for helpful quick navigation links. */
  quickLinksHeading?: string;
  /** Optional list of popular destination links. */
  quickLinks?: readonly QuickLinkItem[];
}

/**
 * Data contract for the 500 / General Error screen.
 */
export interface ErrorContent {
  /** Numeric status code representation, e.g. "500" or "Error". */
  statusCode?: string;
  /** Eyebrow tag / pill text, e.g. "Something Went Wrong". */
  tag: string;
  /** Main heading title. */
  title: string;
  /** Supportive explanatory paragraph. */
  description: string;
  /** Label for the retry/refresh action button. */
  retryLabel: string;
  /** Primary fallback action (e.g. Return to Homepage). */
  primaryAction: ActionLink;
  /** Optional secondary action (e.g. Contact Support). */
  secondaryAction?: ActionLink;
  /** Optional help desk note or message. */
  helpText?: string;
  /** Optional support link label. */
  supportLabel?: string;
  /** Optional support link destination. */
  supportHref?: string;
}
