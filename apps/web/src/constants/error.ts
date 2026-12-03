/**
 * @file Fallback mock and default constants for Error and Not Found screens.
 * Complies with the zero-hardcoded CMS architecture defined in SKILL.md.
 */

import type { NotFoundContent, ErrorContent } from "@/interface/error";

/**
 * Default CMS content payload for the 404 Not Found screen.
 */
export const NOT_FOUND_CONTENT: NotFoundContent = {
  statusCode: "404",
  tag: "Page Not Found",
  title: "Looks Like You've Gone Off-Grid",
  description:
    "The page you are looking for might have been moved, renamed, or is temporarily unavailable. Let's get you back on the right road.",
  primaryAction: {
    label: "Return to Homepage",
    href: "/",
  },
  secondaryAction: {
    label: "Contact Support",
    href: "/contact",
  },
  quickLinksHeading: "Popular Destinations",
  quickLinks: [
    {
      title: "Book an Engineer",
      description: "Find certified mobile caravan & motorhome engineers across the UK.",
      href: "/booking",
    },
    {
      title: "Our Services",
      description: "Habitation checks, gas safety, electrical inspections & repairs.",
      href: "/services",
    },
    {
      title: "Engineer Application",
      description: "Join our growing network — launching across Scotland and expanding UK-wide.",
      href: "/engineer-application",
    },
    {
      title: "Customer Support",
      description: "Have questions or need assistance? Reach out to our UK team.",
      href: "/contact",
    },
  ],
};

/**
 * Default CMS content payload for the Error (500 / Runtime) screen.
 */
export const ERROR_CONTENT: ErrorContent = {
  statusCode: "500",
  tag: "Unexpected Error",
  title: "Something Went Off Course",
  description:
    "We encountered an unexpected issue while loading this page. Our technical team has been alerted. Please try refreshing the page or head back home.",
  retryLabel: "Try Again",
  primaryAction: {
    label: "Return to Homepage",
    href: "/",
  },
  secondaryAction: {
    label: "Contact Support",
    href: "/contact",
  },
  helpText: "If this issue persists, please reach out to our UK support team.",
  supportLabel: "Contact Support",
  supportHref: "/contact",
};
