import { apiClient } from "../client";
import { normalizeImageUrl } from "../utils";
import { logger } from "@/lib/logger";
import { coalesce, pickFirst } from "@/lib/utils/coalesce";
import type {
  TrainingHeroContent,
  TrainingBenefitItem,
  TrainingStepItem,
  TrainingBottomCtaContent,
  EngineerTrainingPageData,
  TrainingPageResponse,
} from "@/interface/training";
import {
  TRAINING_HERO,
  TRAINING_BENEFITS,
  TRAINING_STEPS,
  TRAINING_BOTTOM_CTA,
} from "@/constants/training";

const isDev = process.env.NODE_ENV === "development";

export const trainingService = {
  /**
   * Fetches engineer training page content bundle with fallback to local constants.
   * In development, bypasses cache so admin changes appear on refresh immediately.
   */
  async getTrainingPage(): Promise<EngineerTrainingPageData> {
    try {
      const res = await apiClient<TrainingPageResponse>(
        "/content/pages/engineer-training",
        {
          revalidate: isDev ? 0 : 300,
          cache: isDev ? "no-store" : undefined,
          tags: ["cms-page:engineer-training"],
        }
      );

      const page = res.data;
      const sections = page?.sections;
      const rawHero = sections?.hero as Record<string, unknown> | undefined;
      const rawBenefits = sections?.benefits;
      const rawSteps = sections?.steps;
      const rawBottomCta = sections?.bottom_cta as Record<string, unknown> | undefined;

      // 1. Hero Section
      const hero: TrainingHeroContent = {
        tag: pickFirst(rawHero, ["tag", "subtitle"], TRAINING_HERO.tag) as string,
        title: pickFirst(rawHero, ["title"], TRAINING_HERO.title) as string,
        description: pickFirst(rawHero, ["description"], TRAINING_HERO.description) as string,
        buttonText: pickFirst(rawHero, ["buttonText", "button_text"], TRAINING_HERO.buttonText) as string,
        buttonHref: pickFirst(rawHero, ["buttonHref", "button_url"], TRAINING_HERO.buttonHref) as string,
        imageSrc: normalizeImageUrl(
          pickFirst(rawHero, ["background_image", "backgroundImage", "imageSrc"], TRAINING_HERO.imageSrc) as string,
          TRAINING_HERO.imageSrc
        ),
      };

      // 2. Benefits Highlights Section
      const benefitsTitle = coalesce(rawBenefits?.title, "Why Join MCS Network?");
      const benefits: readonly TrainingBenefitItem[] =
        Array.isArray(rawBenefits?.items) && rawBenefits.items.length > 0
          ? rawBenefits.items.map((item, idx) => ({
              id: item.id || `benefit-${idx + 1}`,
              title: item.title || "",
              description: item.description || "",
              iconSrc: normalizeImageUrl(
                item.iconSrc,
                TRAINING_BENEFITS[idx]?.iconSrc || "/assets/training/calendar.svg"
              ),
              iconAlt: item.iconAlt || item.title || "Benefit Icon",
            }))
          : TRAINING_BENEFITS;

      // 3. Numbered Progression Steps Section
      const stepsTitle = coalesce(rawSteps?.title, "How to Get Started");
      const steps: readonly TrainingStepItem[] =
        Array.isArray(rawSteps?.items) && rawSteps.items.length > 0
          ? rawSteps.items.map((item, idx) => ({
              stepNumber: Number(item.stepNumber ?? idx + 1),
              title: item.title || "",
              description: item.description || "",
            }))
          : TRAINING_STEPS;

      // 4. Bottom CTA Banner
      const bottomCta: TrainingBottomCtaContent = {
        title: pickFirst(rawBottomCta, ["title"], TRAINING_BOTTOM_CTA.title) as string,
        buttonText: pickFirst(rawBottomCta, ["buttonText", "button_text"], TRAINING_BOTTOM_CTA.buttonText) as string,
        buttonHref: pickFirst(rawBottomCta, ["buttonHref", "button_url"], TRAINING_BOTTOM_CTA.buttonHref) as string,
      };

      return {
        meta: {
          title: page?.meta_title,
          description: page?.meta_description,
        },
        hero,
        benefitsTitle,
        benefits,
        stepsTitle,
        steps,
        bottomCta,
      };
    } catch (err) {
      logger.warn(
        "[trainingService] Failed to load /content/pages/engineer-training from backend, falling back to static constants:",
        err instanceof Error ? err.message : String(err)
      );

      return {
        meta: {
          title:
            "Engineer Training | MCS Network - Become a Certified Engineer UK",
          description:
            "Train to become a certified motorhome and caravan engineer with MCS Network. Flexible schedule, full training provided, ongoing support, and guaranteed local bookings.",
        },
        hero: TRAINING_HERO,
        benefitsTitle: "Why Join MCS Network?",
        benefits: TRAINING_BENEFITS,
        stepsTitle: "How to Get Started",
        steps: TRAINING_STEPS,
        bottomCta: TRAINING_BOTTOM_CTA,
      };
    }
  },
};
