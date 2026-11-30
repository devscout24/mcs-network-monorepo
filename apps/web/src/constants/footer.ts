/**
 * @file Footer constants for MCS Network.
 * Defines link categories, contact details, copyright notice, and legal links.
 */

import type {
  FooterLink,
  FooterColumn,
  FooterContactInfo,
  FooterSocialLinks,
} from "@/interface/footer";

export type { FooterLink, FooterColumn, FooterContactInfo, FooterSocialLinks };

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
    { label: "Motorhome Habitation Check", href: "/services#motorhome-habitation-check" },
    { label: "Caravan Servicing", href: "/services#caravan-servicing" },
    { label: "Twin Axle Caravan Servicing", href: "/services#twin-axle-caravan-servicing" },
    { label: "Gas Safety Checks", href: "/services#gas-safety-checks" },
    { label: "Electrical Checks", href: "/services#electrical-checks" },
    { label: "Water & Damp Checks", href: "/services#water-damp-checks" },
    { label: "Repairs", href: "/services#repairs" },
  ],
} as const;

/** Footer contact information. */
export const FOOTER_CONTACT: FooterContactInfo = {
  title: "Contact Us",
  phone: "0330 127 6009",
  email: "info@mcsnetwork.co.uk",
  coverage: "Launching across Scotland, coming soon UK-wide",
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

/** Social media URLs displayed in the footer (overridden dynamically by Admin Settings). */
export const FOOTER_SOCIAL_LINKS: FooterSocialLinks = {
  facebook: "https://www.facebook.com/mcsnetworkuk",
  instagram: "https://www.instagram.com/mcsnetworkuk?cnvx=Y3h5OGl3M3dkYXo3&utm_source=qr",
} as const;

/** Global brand footer configuration. */
export const FOOTER_CONFIG = {
  description:
    "Certified mobile motorhome and caravan servicing with full video walk-throughs and digital reports — launching across Scotland, coming soon UK-wide.",
  copyright: `© ${new Date().getFullYear()} MCS Network. All rights reserved.`,
} as const;
