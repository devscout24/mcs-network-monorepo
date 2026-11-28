/**
 * @file Services interfaces for MCS Network.
 */

import type { WhyChooseContent, EngineerCtaContent } from "./homepage";

/** Header content for the Services page. */
export interface ServicesHeaderContent {
  /** Eyebrow badge tag (e.g. "OUR SERVICES"). */
  tag: string;
  /** Primary headline. */
  title: string;
  /** Explanatory description. */
  description: string;
}

/** Interface for a modern service card on the Services page received from CMS/backend. */
export interface ModernServiceCardData {
  /** Unique slug/identifier for the service. */
  id: string;
  /** Primary service title. */
  title: string;
  /** Short subtitle/tagline below title. */
  subtitle: string;
  /** Dynamic URL or path to the service SVG/image icon from CMS. */
  iconSrc: string;
  /** Optional icon alt text or label. */
  iconAlt?: string;
  /** List of 3 bullet feature items. */
  features: readonly string[];
  /** Price display label (e.g. "From £260" or "Price TBC"). */
  price: string;
  /** When true, renders in dark featured theme (Card 1 in Figma node 440:386). */
  isFeatured?: boolean;
  /** CTA button text. */
  buttonText: string;
  /** CTA destination link. */
  buttonHref: string;
}

export interface ServicesPageSections {
  hero?: {
    tag?: string;
    subtitle?: string;
    title?: string;
    description?: string;
  };
  services_grid?: {
    items?: ModernServiceCardData[];
    services?: ModernServiceCardData[];
  };
  faqs?: {
    title?: string;
    items?: Array<{ question: string; answer: string }>;
  };
  why_choose?: {
    tag?: string;
    subtitle?: string;
    title?: string;
    benefits?: string[];
    buttonText?: string;
    button_text?: string;
    buttonHref?: string;
    button_url?: string;
    imageSrc?: string;
    background_image?: string;
  };
  training_cta?: {
    title?: string;
    highlight?: string;
    highlight_text?: string;
    description?: string;
    buttonText?: string;
    button_text?: string;
    buttonHref?: string;
    button_url?: string;
    imageSrc?: string;
    background_image?: string;
  };
}

export interface ServicesPageResponse {
  page?: {
    id: number;
    slug: string;
    name: string;
    meta_title?: string;
    meta_description?: string;
  };
  sections?: ServicesPageSections;
}

export interface ServicesPageData {
  header: ServicesHeaderContent;
  services: readonly ModernServiceCardData[];
  whyChoose: WhyChooseContent;
  trainingCta: EngineerCtaContent;
  meta: {
    title?: string;
    description?: string;
  };
}

