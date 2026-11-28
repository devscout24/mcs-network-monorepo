import { apiClient } from "../client";
import { normalizeImageUrl } from "../utils";
import { logger } from "@/lib/logger";
import { pickFirst } from "@/lib/utils/coalesce";
import type {
  AboutPageData,
  AboutHeaderContent,
  StoryContent,
  StatItem,
  BrandValueItem,
  AboutPageResponse,
} from "@/interface/about";
import type {
  WhyChooseContent,
  EngineerCtaContent,
} from "@/interface/homepage";
import {
  ABOUT_PAGE_HEADER,
  ABOUT_STORY,
  ABOUT_STATS,
  ABOUT_VALUES,
} from "@/constants/about";
import {
  HOMEPAGE_WHY_CHOOSE,
  HOMEPAGE_TRAINING_CTA,
} from "@/constants/homepage";

const isDev = process.env.NODE_ENV === "development";

export const aboutService = {
  /**
   * Fetches about page content bundle with fallback to local constants.
   * In development, bypasses cache so admin changes appear on refresh immediately.
   */
  async getAboutPage(): Promise<AboutPageData> {
    try {
      const res = await apiClient<AboutPageResponse>("/content/pages/about", {
        revalidate: isDev ? 0 : 300,
        cache: isDev ? "no-store" : undefined,
        tags: ["cms-page:about"],
      });

      const sections = res.data?.sections;
      const rawHero = sections?.hero as Record<string, unknown> | undefined;
      const rawStory = sections?.story as Record<string, unknown> | undefined;
      const rawStats = sections?.stats;
      const rawValues = sections?.values;
      const rawWhyChoose = sections?.why_choose as Record<string, unknown> | undefined;
      const rawTraining = sections?.training_cta as Record<string, unknown> | undefined;

      // 1. Header Banner
      const header: AboutHeaderContent = {
        tag: pickFirst(rawHero, ["tag", "subtitle", "tagline"], ABOUT_PAGE_HEADER.tag) as string,
        title: pickFirst(rawHero, ["title"], ABOUT_PAGE_HEADER.title) as string,
        description: pickFirst(rawHero, ["description"], ABOUT_PAGE_HEADER.description) as string,
      };

      // 2. Story Section
      const rawParagraphs =
        Array.isArray(rawStory?.paragraphs) && rawStory.paragraphs.length > 0
          ? (rawStory.paragraphs as readonly string[])
          : typeof rawStory?.description === "string"
          ? rawStory.description.split("\n\n").filter(Boolean)
          : ABOUT_STORY.paragraphs;

      const story: StoryContent = {
        title: pickFirst(rawStory, ["title"], ABOUT_STORY.title) as string,
        paragraphs: rawParagraphs,
        imageSrc:
          normalizeImageUrl(
            pickFirst(rawStory, ["imageSrc", "background_image", "backgroundImage"], ABOUT_STORY.imageSrc) as string
          ) || ABOUT_STORY.imageSrc,
        imageAlt: pickFirst(rawStory, ["imageAlt", "metadata.imageAlt"], ABOUT_STORY.imageAlt) as string,
      };

      // 3. Stats Strip
      const statsList = rawStats?.stats || rawStats?.items;
      const stats: readonly StatItem[] =
        Array.isArray(statsList) && statsList.length > 0
          ? statsList.map((st, idx: number) => ({
              id: String(st.id || `stat-${idx}`),
              value: String(st.value ?? ""),
              label: String(st.label ?? ""),
            }))
          : ABOUT_STATS;

      // 4. Core Values
      const valuesList = rawValues?.values || rawValues?.items;
      const values: readonly BrandValueItem[] =
        Array.isArray(valuesList) && valuesList.length > 0
          ? valuesList.map((val, idx: number) => ({
              id: String(val.id || `val-${idx}`),
              title: String(val.title ?? ""),
              description: String(val.description ?? ""),
            }))
          : ABOUT_VALUES;

      // 5. Why Choose Band
      const whyChoose: WhyChooseContent = rawWhyChoose
        ? {
            tag: pickFirst(rawWhyChoose, ["tag", "subtitle"], HOMEPAGE_WHY_CHOOSE.tag) as string,
            title: pickFirst(rawWhyChoose, ["title"], HOMEPAGE_WHY_CHOOSE.title) as string,
            benefits:
              rawWhyChoose.benefits && Array.isArray(rawWhyChoose.benefits) && rawWhyChoose.benefits.length > 0
                ? (rawWhyChoose.benefits as unknown as WhyChooseContent["benefits"])
                : HOMEPAGE_WHY_CHOOSE.benefits,
            buttonText: pickFirst(rawWhyChoose, ["buttonText", "button_text"], HOMEPAGE_WHY_CHOOSE.buttonText) as string,
            buttonHref: pickFirst(rawWhyChoose, ["buttonHref", "button_url"], HOMEPAGE_WHY_CHOOSE.buttonHref) as string,
            imageSrc:
              normalizeImageUrl(
                pickFirst(rawWhyChoose, ["imageSrc", "background_image", "backgroundImage"], HOMEPAGE_WHY_CHOOSE.imageSrc) as string
              ) || HOMEPAGE_WHY_CHOOSE.imageSrc,
          }
        : HOMEPAGE_WHY_CHOOSE;

      // 6. Training CTA
      const trainingCta: EngineerCtaContent = rawTraining
        ? {
            title: pickFirst(rawTraining, ["title"], HOMEPAGE_TRAINING_CTA.title) as string,
            highlight: pickFirst(rawTraining, ["highlight", "highlightText", "highlight_text"], HOMEPAGE_TRAINING_CTA.highlight) as string,
            description: pickFirst(rawTraining, ["description"], HOMEPAGE_TRAINING_CTA.description) as string,
            buttonText: pickFirst(rawTraining, ["buttonText", "button_text"], HOMEPAGE_TRAINING_CTA.buttonText) as string,
            buttonHref: pickFirst(rawTraining, ["buttonHref", "button_url"], HOMEPAGE_TRAINING_CTA.buttonHref) as string,
            imageSrc:
              normalizeImageUrl(
                pickFirst(rawTraining, ["imageSrc", "background_image", "backgroundImage"], HOMEPAGE_TRAINING_CTA.imageSrc) as string
              ) || HOMEPAGE_TRAINING_CTA.imageSrc,
          }
        : HOMEPAGE_TRAINING_CTA;

      return {
        header,
        story,
        stats,
        values,
        whyChoose,
        trainingCta,
        meta: {
          title: res.data?.page?.meta_title,
          description: res.data?.page?.meta_description,
        },
      };
    } catch (err) {
      logger.warn(
        "[aboutService] Failed to load /content/pages/about from backend, falling back to static constants:",
        err instanceof Error ? err.message : String(err)
      );
      return {
        header: ABOUT_PAGE_HEADER,
        story: ABOUT_STORY,
        stats: ABOUT_STATS,
        values: ABOUT_VALUES,
        whyChoose: HOMEPAGE_WHY_CHOOSE,
        trainingCta: HOMEPAGE_TRAINING_CTA,
        meta: {},
      };
    }
  },
};
