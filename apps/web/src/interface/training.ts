/**
 * @file Engineer Training interfaces for MCS Network.
 */

/** Interface for training hero content received from CMS/backend. */
export interface TrainingHeroContent {
  tag: string;
  title: string;
  description: string;
  buttonText: string;
  buttonHref: string;
  imageSrc: string;
}

/** Interface for a training benefit highlight item received from CMS/backend. */
export interface TrainingBenefitItem {
  id: string;
  title: string;
  description: string;
  /** Dynamic URL or path to the benefit icon SVG from CMS. */
  iconSrc: string;
  /** Optional icon alt text. */
  iconAlt?: string;
}

/** Interface for training step item. */
export interface TrainingStepItem {
  stepNumber: number;
  title: string;
  description: string;
}

/** Interface for the bottom CTA banner on the training page. */
export interface TrainingBottomCtaContent {
  title: string;
  buttonText: string;
  buttonHref: string;
}

/** Complete bundle of dynamic content for the Engineer Training page. */
export interface EngineerTrainingPageData {
  meta: {
    title?: string;
    description?: string;
  };
  hero: TrainingHeroContent;
  benefitsTitle: string;
  benefits: readonly TrainingBenefitItem[];
  stepsTitle: string;
  steps: readonly TrainingStepItem[];
  bottomCta: TrainingBottomCtaContent;
}

/** Raw backend API response for /content/pages/engineer-training. */
export interface TrainingPageResponse {
  title: string;
  slug: string;
  meta_title?: string;
  meta_description?: string;
  sections?: {
    hero?: {
      title?: string;
      subtitle?: string;
      tag?: string;
      description?: string;
      button_text?: string;
      button_url?: string;
      background_image?: string;
    };
    benefits?: {
      title?: string;
      items?: Array<{
        id?: string;
        title?: string;
        description?: string;
        iconSrc?: string;
        iconAlt?: string;
      }>;
    };
    steps?: {
      title?: string;
      items?: Array<{
        stepNumber?: number;
        title?: string;
        description?: string;
      }>;
    };
    bottom_cta?: {
      title?: string;
      button_text?: string;
      button_url?: string;
    };
  };
}
