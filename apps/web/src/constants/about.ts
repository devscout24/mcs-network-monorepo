/**
 * @file About Us constants for MCS Network.
 * Holds typed fallback mock data matching src/interface/about.ts from Figma node 502:6620.
 */

import type {
  StatItem,
  BrandValueItem,
  StoryContent,
  AboutHeaderContent,
  AboutPageData,
} from "@/interface/about";

export type {
  StatItem,
  BrandValueItem,
  StoryContent,
  AboutHeaderContent,
  AboutPageData,
};

/** About Us page header copy (Figma node 502:6622). */
export const ABOUT_PAGE_HEADER: AboutHeaderContent = {
  tag: "ABOUT US",
  title: "Built by Engineers, for Owners Who Travel",
  description:
    "MCS Network connects motorhome and caravan owners with certified, insured engineers — wherever they're parked, across the UK.",
} as const;

/** "Our Story" narrative copy and photography path (Figma node 502:6626). */
export const ABOUT_STORY: StoryContent = {
  title: "Our Story",
  paragraphs: [
    "MCS Network was founded to solve a simple problem: finding a trustworthy, qualified engineer for motorhome and caravan servicing shouldn't be a chore.",
    "Today, our network of certified engineers covers the UK, delivering habitation checks, gas and electrical safety, and repairs — all booked online, all backed by transparent pricing and secure payment.",
  ],
  imageSrc: "/images/about-team.png",
  imageAlt: "MCS Network engineer team in front of motorhome",
} as const;

/** 4 primary statistical metrics displayed in the stats strip (Figma node 502:6635). */
export const ABOUT_STATS: readonly StatItem[] = [
  { id: "network", value: "Scotland", label: "Launching Now (UK Soon)" },
  { id: "certified", value: "100%", label: "Vetted & Certified" },
  { id: "insured", value: "£2M+", label: "Liability Cover" },
  { id: "standards", value: "AWS", label: "Approved Workshop Scheme" },
] as const;

/** "What We Stand For" core values list (Figma node 502:6646). */
export const ABOUT_VALUES: readonly BrandValueItem[] = [
  {
    id: "trained-insured",
    title: "Fully Trained & Insured",
    description:
      "Every engineer is vetted, trained, and covered by insurance before joining the network.",
  },
  {
    id: "transparent-pricing",
    title: "Transparent Pricing",
    description:
      "No hidden costs — you see the price before you book, every time.",
  },
  {
    id: "supporting-local",
    title: "Supporting Local Engineers",
    description:
      "We help independent engineers build their own mobile business, not replace them.",
  },
] as const;

import {
  HOMEPAGE_WHY_CHOOSE,
  HOMEPAGE_TRAINING_CTA,
} from "@/constants/homepage";

/** Aggregate About Us page fallback data. */
export const ABOUT_PAGE_DATA: AboutPageData = {
  header: ABOUT_PAGE_HEADER,
  story: ABOUT_STORY,
  stats: ABOUT_STATS,
  values: ABOUT_VALUES,
  whyChoose: HOMEPAGE_WHY_CHOOSE,
  trainingCta: HOMEPAGE_TRAINING_CTA,
  meta: {
    title: "About Us | MCS Network - UK Leisure Vehicle Specialists",
    description:
      "Learn about MCS Network. Founded to connect UK motorhome and caravan owners with certified, insured mobile engineers.",
  },
} as const;
