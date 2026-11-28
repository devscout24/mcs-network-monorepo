/**
 * @file Navigation constants for MCS Network.
 * Defines header navigation links, action buttons, and route configurations.
 */

import type { NavLink, NavAction } from "@/interface/navigation";

export type { NavLink, NavAction };

/** Main navigation menu links displayed in the header. */
export const NAV_LINKS: readonly NavLink[] = [
  { label: "Home", href: "/" },
  { label: "About Us", href: "/about-us" },
  { label: "Services", href: "/services" },
  { label: "Engineer Training", href: "/engineer-training" },
  { label: "News", href: "/news" },
  { label: "Contact", href: "/contact" },
] as const;

/** Call-to-action buttons displayed on the right side of the header. */
export const NAV_ACTIONS: readonly NavAction[] = [
  { label: "Engineer Login", href: "/engineer-login", variant: "outline" },
  { label: "Book a Service", href: "/booking", variant: "primary" },
] as const;

/** Site brand information used across navigation components. */
export const BRAND_CONFIG = {
  name: "MCS Network",
  tagline: "Motorhome & Caravan Servicing",
  logoAlt: "MCS Network - Motorhome & Caravan Servicing",
  homeHref: "/",
} as const;
