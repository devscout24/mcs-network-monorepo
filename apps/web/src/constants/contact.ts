/**
 * @file Contact page constants for MCS Network.
 * Holds typed fallback mock data matching src/interface/contact.ts from Figma node 502:6512.
 */

import type {
  ContactFormField,
  ContactPanelItem,
  ContactHeaderContent,
  ContactFormConfig,
  ContactPageData,
} from "@/interface/contact";

export type {
  ContactFormField,
  ContactPanelItem,
  ContactHeaderContent,
  ContactFormConfig,
  ContactPageData,
};

/** Contact page header content (Figma node 502:6514). */
export const CONTACT_PAGE_HEADER: ContactHeaderContent = {
  tag: "GET IN TOUCH",
  title: "Contact MCS Network",
  description:
    "Questions about a booking, becoming an engineer, or anything else? We're here to help.",
} as const;

/** Contact form fields configuration (Figma node 502:6518). */
export const CONTACT_FORM_CONFIG: ContactFormConfig = {
  title: "Send Us a Message",
  fields: [
    {
      name: "fullName",
      label: "Full name",
      placeholder: "e.g. Alex Morgan",
      type: "text",
      required: true,
    },
    {
      name: "email",
      label: "Email address",
      placeholder: "e.g. alex.morgan@example.com",
      type: "email",
      required: true,
    },
    {
      name: "phone",
      label: "Phone number",
      placeholder: "e.g. 07123 456789",
      type: "tel",
      required: false,
    },
    {
      name: "message",
      label: "Message",
      placeholder: "Tell us how we can help...",
      type: "textarea",
      required: true,
    },
  ],
  submitButtonText: "Send Message",
  successMessage:
    "Thank you! Your message has been sent. Our team will be in touch shortly.",
} as const;

/** Right-side contact info panel details (Figma node 502:6538). */
export const CONTACT_PANEL_ITEMS: readonly ContactPanelItem[] = [
  {
    id: "phone",
    label: "PHONE",
    value: "0330 127 6009",
    href: "tel:03301276009",
    iconSrc: "/assets/icons/contact-phone.svg",
    iconAlt: "Phone Icon",
    iconName: "phone",
  },
  {
    id: "email",
    label: "EMAIL",
    value: "info@mcsnetwork.co.uk",
    href: "mailto:info@mcsnetwork.co.uk",
    iconSrc: "/assets/icons/contact-mail.svg",
    iconAlt: "Email Icon",
    iconName: "mail",
  },
  {
    id: "coverage",
    label: "COVERAGE",
    value: "Launching across Scotland, coming soon UK-wide",
    iconSrc: "/assets/icons/contact-coverage.svg",
    iconAlt: "Coverage Map Pin Icon",
    iconName: "map-pin",
  },
  {
    id: "hours",
    label: "HOURS",
    value: "Mon–Sat, 8am–6pm",
    iconSrc: "/assets/icons/contact-hours.svg",
    iconAlt: "Opening Hours Clock Icon",
    iconName: "clock",
  },
] as const;

/** Map placeholder label (Figma node 502:6558). */
export const CONTACT_MAP_LABEL = "Scotland Launch Coverage (Expanding UK-Wide)" as const;

/** Aggregate Contact page fallback data. */
export const CONTACT_PAGE_DATA: ContactPageData = {
  header: CONTACT_PAGE_HEADER,
  form: CONTACT_FORM_CONFIG,
  panelItems: CONTACT_PANEL_ITEMS,
  mapLabel: CONTACT_MAP_LABEL,
} as const;
