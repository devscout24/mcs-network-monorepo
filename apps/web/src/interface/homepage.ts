/**
 * @file Homepage interfaces for MCS Network.
 */

/** Interface for a homepage hero configuration. */
export interface HeroContent {
  /** Uppercase primary headline. */
  title: string;
  /** Phrase within title to highlight with primary green color. */
  highlightText: string;
  /** Short tagline below headline. */
  tagline: string;
  /** Explanatory paragraph. */
  description: string;
  /** Primary action button. */
  primaryCta: {
    label: string;
    href: string;
  };
  /** Secondary action button. */
  secondaryCta: {
    label: string;
    href: string;
  };
  /** Background image path for desktop view. */
  backgroundImage: string;
  /** Optional mobile-optimized background or visual image path. */
  mobileBackgroundImage?: string;
}

/** Interface for an item in the dark feature strip received dynamically from CMS/backend. */
export interface FeatureStripItem {
  id: string;
  title: string;
  description: string;
  /** URL or relative path to the icon image/SVG from CMS. */
  iconSrc: string;
  /** Optional icon alt text or label for accessibility. */
  iconAlt?: string;
}

/** Interface for the homepage service preview card. */
export interface HomepageServiceCardData {
  id: string;
  title: string;
  description: string;
  imageSrc: string;
  href: string;
  ctaText: string;
}

/** Interface for the "Why Choose" section on the homepage. */
export interface WhyChooseContent {
  tag: string;
  title: string;
  benefits: readonly string[];
  buttonText: string;
  buttonHref: string;
  imageSrc: string;
}

/** Interface for the training CTA banner on the homepage. */
export interface EngineerCtaContent {
  title: string;
  highlight: string;
  description: string;
  buttonText: string;
  buttonHref: string;
  imageSrc: string;
}

export interface RawCmsHeroSection {
  title?: string;
  highlightText?: string;
  highlight_text?: string;
  tagline?: string;
  tag?: string;
  subtitle?: string;
  description?: string;
  buttonText?: string;
  button_text?: string;
  buttonHref?: string;
  button_url?: string;
  backgroundImage?: string;
  background_image?: string;
  mobileBackgroundImage?: string;
  mobile_background_image?: string;
  primaryCta?: {
    label?: string;
    href?: string;
  };
  secondaryCta?: {
    label?: string;
    href?: string;
  };
  secondaryButtonText?: string;
  secondary_button_text?: string;
  secondaryButtonHref?: string;
  secondary_button_url?: string;
}

export interface RawCmsWhyChooseSection {
  tag?: string;
  subtitle?: string;
  title?: string;
  benefits?: string[];
  buttonText?: string;
  button_text?: string;
  buttonHref?: string;
  button_url?: string;
  imageSrc?: string;
  backgroundImage?: string;
  background_image?: string;
}

export interface RawCmsTrainingCtaSection {
  title?: string;
  highlight?: string;
  highlightText?: string;
  highlight_text?: string;
  description?: string;
  buttonText?: string;
  button_text?: string;
  buttonHref?: string;
  button_url?: string;
  imageSrc?: string;
  backgroundImage?: string;
  background_image?: string;
}

/** Raw sections payload returned from the CMS for the homepage. */
export interface HomePageSections {
  hero?: RawCmsHeroSection;
  features_strip?: {
    features?: FeatureStripItem[];
  };
  services?: {
    tag?: string;
    title?: string;
    description?: string;
    services?: HomepageServiceCardData[];
  };
  why_choose?: RawCmsWhyChooseSection;
  training_cta?: RawCmsTrainingCtaSection;
}

/** Complete API response for /api/content/pages/home. */
export interface HomePageResponse {
  page: {
    id: number;
    slug: string;
    name: string;
    title: string;
    meta_title?: string;
    meta_description?: string;
  };
  sections: HomePageSections;
}

/** Structured, typed homepage data consumed by Server Components. */
export interface HomePageData {
  hero: HeroContent;
  features: readonly FeatureStripItem[];
  servicesHeader: { tag: string; title: string };
  services: readonly HomepageServiceCardData[];
  whyChoose: WhyChooseContent;
  trainingCta: EngineerCtaContent;
  meta: {
    title?: string;
    description?: string;
  };
}
