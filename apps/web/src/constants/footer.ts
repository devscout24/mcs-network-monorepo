/**
 * @file Footer constants for MCS Network.
 * Defines link categories, contact details, copyright notice, and legal links.
 */

import type {
  FooterLink,
  FooterColumn,
  FooterContactInfo,
} from "@/interface/footer";

export type { FooterLink, FooterColumn, FooterContactInfo };

/** Footer quick links column. */
export const FOOTER_QUICK_LINKS: FooterColumn = {
  title: "Quick Links",
  links: [
    { label: "Home", href: "/" },
    { label: "About Us", href: "/about-us" },
    { label: "Services", href: "/services" },
    { label: "Customer Reviews", href: "/reviews" },
    { label: "Engineer Training", href: "/engineer-training" },
    { label: "News", href: "/news" },
    { label: "Contact", href: "/contact" },
  ],
} as const;

/** Footer services column. */
export const FOOTER_SERVICES_LINKS: FooterColumn = {
  title: "Services",
  links: [
    { label: "Habitation Checks & Caravan Servicing", href: "/services#habitation" },
    { label: "Gas Safety Checks", href: "/services#gas" },
    { label: "Electrical Checks", href: "/services#electrical" },
    { label: "Water & Damp Checks", href: "/services#damp" },
    { label: "Repairs", href: "/services#repairs" },
  ],
} as const;

/** Footer contact information. */
export const FOOTER_CONTACT: FooterContactInfo = {
  title: "Contact Us",
  phone: "0330 127 6009",
  email: "info@mcsnetwork.co.uk",
  coverage: "Nationwide UK Service",
  address: [
    "Rogart Street Campus",
    "4 Rogart Street",
    "Glasgow",
    "G40 2AA",
  ],
} as const;

/** Legal links displayed in the bottom footer bar. */
export const FOOTER_LEGAL_LINKS: readonly FooterLink[] = [
  { label: "Terms & Services", href: "/terms-and-services" },
  { label: "Privacy Policy", href: "/privacy-policy" },
] as const;

/** Global brand footer configuration. */
export const FOOTER_CONFIG = {
  description: "Professional motorhome and caravan servicing across the UK.",
  copyright: `© ${new Date().getFullYear()} MCS Network. All rights reserved.`,
} as const;
