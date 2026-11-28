/**
 * @file Engineer Training constants for MCS Network.
 * Defines copy for the training hero, why join highlights, numbered step process, and bottom banner.
 */

import type {
  TrainingStepItem,
  TrainingBenefitItem,
  TrainingHeroContent,
  TrainingBottomCtaContent,
} from "@/interface/training";

export type {
  TrainingStepItem,
  TrainingBenefitItem,
  TrainingHeroContent,
  TrainingBottomCtaContent,
};

/** Training page hero content (Figma node 502:6395). */
export const TRAINING_HERO: TrainingHeroContent = {
  tag: "JOIN MCS NETWORK",
  title: "Train to Become a MCS Network Engineer",
  description:
    "Start your own mobile business with hands-on training, business guidance and ongoing support — no experience required to apply.",
  buttonText: "Apply Now",
  buttonHref: "/engineer-application",
  imageSrc: "/images/engineer-training-hero.png",
} as const;

/** "Why Join MCS Network?" 3 feature highlights (Figma node 502:6403). */
export const TRAINING_BENEFITS: readonly TrainingBenefitItem[] = [
  {
    id: "schedule",
    title: "Flexible Schedule",
    description: "Work the hours and days that suit you — you control your diary.",
    iconSrc: "/assets/training/calendar.svg",
    iconAlt: "Flexible Schedule Calendar Icon",
  },
  {
    id: "training",
    title: "Full Training Provided",
    description:
      "Hands-on habitation, gas, electrical and repair training — no prior experience needed.",
    iconSrc: "/assets/training/medal.svg",
    iconAlt: "Full Training Provided Medal Icon",
  },
  {
    id: "support",
    title: "Ongoing Support",
    description:
      "Business guidance, marketing, and a dedicated support team behind you.",
    iconSrc: "/assets/training/support.svg",
    iconAlt: "Ongoing Support Headset Icon",
  },
] as const;

/** "How to Get Started" 3 numbered steps (Figma node 502:6426). */
export const TRAINING_STEPS: readonly TrainingStepItem[] = [
  {
    stepNumber: 1,
    title: "Apply Online",
    description:
      "Fill out a short application form with your background and location.",
  },
  {
    stepNumber: 2,
    title: "Training Assessment",
    description:
      "We'll assess your fit and arrange hands-on training on our full checklist system.",
  },
  {
    stepNumber: 3,
    title: "Start Taking Jobs",
    description:
      "Get set up with your engineer account, diary, and start accepting local bookings.",
  },
] as const;

/** Bottom green CTA banner for the training page (Figma node 502:6510). */
export const TRAINING_BOTTOM_CTA: TrainingBottomCtaContent = {
  title: "Ready to start your mobile engineering business?",
  buttonText: "Apply Now",
  buttonHref: "/engineer-application",
} as const;
