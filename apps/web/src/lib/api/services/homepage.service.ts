import { apiClient } from "../client";
import { normalizeImageUrl } from "../utils";
import { logger } from "@/lib/logger";
import { coalesce, pickFirst } from "@/lib/utils/coalesce";
import type {
  HeroContent,
  FeatureStripItem,
  HomepageServiceCardData,
  WhyChooseContent,
  EngineerCtaContent,
  HomePageResponse,
  HomePageData,
} from "@/interface/homepage";
import {
  HOMEPAGE_HERO,
  HOMEPAGE_FEATURES,
  HOMEPAGE_SERVICES_HEADER,
  HOMEPAGE_SERVICE_CARDS,
  HOMEPAGE_WHY_CHOOSE,
  HOMEPAGE_TRAINING_CTA,
} from "@/constants/homepage";

const isDev = process.env.NODE_ENV === "development";

export const homepageService = {
  /**
   * Fetches home page content bundle with fallback to local constants.
   * In development, bypasses cache so admin changes appear on refresh immediately.
   */
  async getHomePage(): Promise<HomePageData> {
    try {
      const res = await apiClient<HomePageResponse>("/content/pages/home", {
        revalidate: isDev ? 0 : 300,
        cache: isDev ? "no-store" : undefined,
        tags: ["cms-page:home"],
      });

      const sections = res.data?.sections;
      const rawHero = sections?.hero as Record<string, unknown> | undefined;

      const hero: HeroContent = rawHero
        ? {
            title: pickFirst(rawHero, ["title"], HOMEPAGE_HERO.title) as string,
            highlightText: pickFirst(rawHero, ["highlightText", "highlight_text"], HOMEPAGE_HERO.highlightText) as string,
            tagline: pickFirst(rawHero, ["tagline", "tag", "subtitle"], HOMEPAGE_HERO.tagline) as string,
            description: pickFirst(rawHero, ["description"], HOMEPAGE_HERO.description) as string,
            primaryCta: {
              label: pickFirst(rawHero, ["primaryCta.label", "buttonText", "button_text"], HOMEPAGE_HERO.primaryCta.label) as string,
              href: pickFirst(rawHero, ["primaryCta.href", "buttonHref", "button_url"], HOMEPAGE_HERO.primaryCta.href) as string,
            },
            secondaryCta: {
              label: pickFirst(rawHero, ["secondaryCta.label", "secondaryButtonText", "secondary_button_text"], HOMEPAGE_HERO.secondaryCta.label) as string,
              href: pickFirst(rawHero, ["secondaryCta.href", "secondaryButtonHref", "secondary_button_url"], HOMEPAGE_HERO.secondaryCta.href) as string,
            },
            backgroundImage:
              normalizeImageUrl(
                pickFirst(rawHero, ["backgroundImage", "background_image"], HOMEPAGE_HERO.backgroundImage) as string
              ) || HOMEPAGE_HERO.backgroundImage,
            mobileBackgroundImage:
              normalizeImageUrl(
                pickFirst(rawHero, ["mobileBackgroundImage", "mobile_background_image"], HOMEPAGE_HERO.mobileBackgroundImage) as string
              ) || HOMEPAGE_HERO.mobileBackgroundImage,
          }
        : HOMEPAGE_HERO;

      const features: readonly FeatureStripItem[] =
        sections?.features_strip?.features &&
        sections.features_strip.features.length > 0
          ? sections.features_strip.features
          : HOMEPAGE_FEATURES;

      const servicesHeader = {
        tag: coalesce(sections?.services?.tag, HOMEPAGE_SERVICES_HEADER.tag),
        title: coalesce(sections?.services?.title, HOMEPAGE_SERVICES_HEADER.title),
      };

      const services: readonly HomepageServiceCardData[] =
        sections?.services?.services && sections.services.services.length > 0
          ? sections.services.services.map((s) => ({
              ...s,
              imageSrc: normalizeImageUrl(s.imageSrc) || s.imageSrc,
            }))
          : HOMEPAGE_SERVICE_CARDS;

      const rawWhyChoose = sections?.why_choose as Record<string, unknown> | undefined;
      const whyChoose: WhyChooseContent = rawWhyChoose
        ? {
            tag: pickFirst(rawWhyChoose, ["tag"], HOMEPAGE_WHY_CHOOSE.tag) as string,
            title: pickFirst(rawWhyChoose, ["title"], HOMEPAGE_WHY_CHOOSE.title) as string,
            benefits:
              sections?.why_choose?.benefits && sections.why_choose.benefits.length > 0
                ? sections.why_choose.benefits
                : HOMEPAGE_WHY_CHOOSE.benefits,
            buttonText: pickFirst(rawWhyChoose, ["buttonText", "button_text"], HOMEPAGE_WHY_CHOOSE.buttonText) as string,
            buttonHref: pickFirst(rawWhyChoose, ["buttonHref", "button_url"], HOMEPAGE_WHY_CHOOSE.buttonHref) as string,
            imageSrc:
              normalizeImageUrl(
                pickFirst(rawWhyChoose, ["imageSrc", "background_image", "image"], HOMEPAGE_WHY_CHOOSE.imageSrc) as string
              ) || HOMEPAGE_WHY_CHOOSE.imageSrc,
          }
        : HOMEPAGE_WHY_CHOOSE;

      const rawTraining = sections?.training_cta as Record<string, unknown> | undefined;
      const trainingCta: EngineerCtaContent = rawTraining
        ? {
            title: pickFirst(rawTraining, ["title"], HOMEPAGE_TRAINING_CTA.title) as string,
            highlight: pickFirst(rawTraining, ["highlight", "highlight_text"], HOMEPAGE_TRAINING_CTA.highlight) as string,
            description: pickFirst(rawTraining, ["description"], HOMEPAGE_TRAINING_CTA.description) as string,
            buttonText: pickFirst(rawTraining, ["buttonText", "button_text"], HOMEPAGE_TRAINING_CTA.buttonText) as string,
            buttonHref: pickFirst(rawTraining, ["buttonHref", "button_url"], HOMEPAGE_TRAINING_CTA.buttonHref) as string,
            imageSrc:
              normalizeImageUrl(
                pickFirst(rawTraining, ["imageSrc", "background_image", "image"], HOMEPAGE_TRAINING_CTA.imageSrc) as string
              ) || HOMEPAGE_TRAINING_CTA.imageSrc,
          }
        : HOMEPAGE_TRAINING_CTA;

      return {
        hero,
        features,
        servicesHeader,
        services,
        whyChoose,
        trainingCta,
        meta: {
          title: res.data?.page?.meta_title,
          description: res.data?.page?.meta_description,
        },
      };
    } catch (err) {
      logger.warn(
        "[homepageService] Failed to load /content/pages/home from backend, falling back to static constants:",
        err instanceof Error ? err.message : String(err)
      );
      return {
        hero: HOMEPAGE_HERO,
        features: HOMEPAGE_FEATURES,
        servicesHeader: HOMEPAGE_SERVICES_HEADER,
        services: HOMEPAGE_SERVICE_CARDS,
        whyChoose: HOMEPAGE_WHY_CHOOSE,
        trainingCta: HOMEPAGE_TRAINING_CTA,
        meta: {},
      };
    }
  },
};
