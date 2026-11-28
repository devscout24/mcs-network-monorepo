/**
 * @file About Us interfaces for MCS Network.
 * Defines domain schemas and CMS data contracts for the About Us page (Figma node 502:6620).
 */

/** Header content contract for the About Us page intro. */
export interface AboutHeaderContent {
  /** Small eyebrow tag (e.g. "ABOUT US"). */
  tag: string;
  /** Primary headline (e.g. "Built by Engineers, for Owners Who Travel"). */
  title: string;
  /** Explanatory subheadline. */
  description: string;
}

/** Interface for an individual stat counter item. */
export interface StatItem {
  /** Unique stat identifier. */
  id: string;
  /** Highlight metric value (e.g. "500+", "4.9★", "UK-Wide", "100%"). */
  value: string;
  /** Explanatory label below metric (e.g. "Jobs Completed"). */
  label: string;
}

/** Interface for a core brand value item in "What We Stand For". */
export interface BrandValueItem {
  /** Unique value identifier. */
  id: string;
  /** Value title (e.g. "Fully Trained & Insured"). */
  title: string;
  /** Detailed description of the value. */
  description: string;
}

/** Interface for the narrative story block. */
export interface StoryContent {
  /** Section title (e.g. "Our Story"). */
  title: string;
  /** Array of narrative paragraphs. */
  paragraphs: readonly string[];
  /** High-resolution team photography URL. */
  imageSrc: string;
  /** Alt text for accessibility. */
  imageAlt: string;
}

import type {
  WhyChooseContent,
  EngineerCtaContent,
} from "@/interface/homepage";

/** Aggregated CMS contract for the entire About Us page. */
export interface AboutPageData {
  /** Header banner copy. */
  header: AboutHeaderContent;
  /** Story section narrative and image. */
  story: StoryContent;
  /** 4 metric statistics. */
  stats: readonly StatItem[];
  /** Core brand values. */
  values: readonly BrandValueItem[];
  /** Why Choose section content. */
  whyChoose: WhyChooseContent;
  /** Engineer training CTA banner content. */
  trainingCta: EngineerCtaContent;
  /** SEO metadata. */
  meta: {
    title?: string;
    description?: string;
  };
}

import type {
  RawCmsWhyChooseSection,
  RawCmsTrainingCtaSection,
} from "./homepage";

export interface RawAboutHeroSection {
  tag?: string;
  tagline?: string;
  subtitle?: string;
  title?: string;
  description?: string;
}

export interface RawAboutStorySection {
  tag?: string;
  subtitle?: string;
  title?: string;
  description?: string;
  paragraphs?: string[];
  imageSrc?: string;
  imageAlt?: string;
  background_image?: string;
  backgroundImage?: string;
  metadata?: {
    imageAlt?: string;
  };
}

export interface RawAboutStatsSection {
  stats?: StatItem[];
  items?: StatItem[];
}

export interface RawAboutValuesSection {
  values?: BrandValueItem[];
  items?: BrandValueItem[];
}

/** Raw sections payload returned from the CMS for the about page. */
export interface AboutPageSections {
  hero?: RawAboutHeroSection;
  story?: RawAboutStorySection;
  stats?: RawAboutStatsSection;
  values?: RawAboutValuesSection;
  why_choose?: RawCmsWhyChooseSection;
  training_cta?: RawCmsTrainingCtaSection;
}

/** Complete API response for /api/content/pages/about. */
export interface AboutPageResponse {
  page: {
    id: number;
    slug: string;
    name: string;
    title: string;
    meta_title?: string;
    meta_description?: string;
  };
  sections: AboutPageSections;
}
