import { apiClient } from "../client";
import { normalizeImageUrl } from "../utils";
import { logger } from "@/lib/logger";
import { coalesce, pickFirst } from "@/lib/utils/coalesce";
import type {
  ServicesPageData,
  ServicesHeaderContent,
  ModernServiceCardData,
  ServicesPageResponse,
} from "@/interface/services";
import type {
  WhyChooseContent,
  EngineerCtaContent,
} from "@/interface/homepage";
import {
  SERVICES_PAGE_HEADER,
  MODERN_SERVICE_CARDS,
} from "@/constants/services";
import {
  HOMEPAGE_WHY_CHOOSE,
  HOMEPAGE_TRAINING_CTA,
} from "@/constants/homepage";

const isDev = process.env.NODE_ENV === "development";

export const servicesService = {
  /**
   * Fetches services page content bundle with fallback to local constants.
   * In development, bypasses cache so admin changes appear on refresh immediately.
   */
  async getServicesPage(): Promise<ServicesPageData> {
    try {
      const res = await apiClient<ServicesPageResponse>("/content/pages/services", {
        revalidate: isDev ? 0 : 300,
        cache: isDev ? "no-store" : undefined,
        tags: ["cms-page:services"],
      });

      const sections = res.data?.sections;
      const rawHero = sections?.hero as Record<string, unknown> | undefined;
      const rawServices = sections?.services_grid;
      const rawWhyChoose = sections?.why_choose as Record<string, unknown> | undefined;
      const rawTraining = sections?.training_cta as Record<string, unknown> | undefined;

      // 1. Header Banner
      const header: ServicesHeaderContent = {
        tag: pickFirst(rawHero, ["tag", "subtitle"], SERVICES_PAGE_HEADER.tag) as string,
        title: pickFirst(rawHero, ["title"], SERVICES_PAGE_HEADER.title) as string,
        description: pickFirst(rawHero, ["description"], SERVICES_PAGE_HEADER.description) as string,
      };

      // 2. Services Grid
      let services: readonly ModernServiceCardData[] = MODERN_SERVICE_CARDS;
      const fetchedServices = rawServices?.services || rawServices?.items;
      if (Array.isArray(fetchedServices) && fetchedServices.length > 0) {
        services = fetchedServices.map((card, idx) => {
          const fallback = MODERN_SERVICE_CARDS[idx] || MODERN_SERVICE_CARDS[0];
          return {
            id: String(card.id || fallback.id),
            title: card.title || fallback.title,
            subtitle: card.subtitle || fallback.subtitle,
            iconSrc: normalizeImageUrl(card.iconSrc, fallback.iconSrc),
            iconAlt: card.iconAlt || fallback.iconAlt,
            features:
              Array.isArray(card.features) && card.features.length > 0
                ? card.features
                : fallback.features,
            price: card.price || fallback.price,
            isFeatured:
              typeof card.isFeatured === "boolean"
                ? card.isFeatured
                : fallback.isFeatured,
            buttonText: card.buttonText || fallback.buttonText,
            buttonHref: card.buttonHref || fallback.buttonHref,
          };
        });
      }

      // 3. Why Choose Band (Synchronized shared component)
      const whyChoose: WhyChooseContent = {
        tag: pickFirst(rawWhyChoose, ["tag", "subtitle"], HOMEPAGE_WHY_CHOOSE.tag) as string,
        title: pickFirst(rawWhyChoose, ["title"], HOMEPAGE_WHY_CHOOSE.title) as string,
        benefits:
          Array.isArray(rawWhyChoose?.benefits) && rawWhyChoose.benefits.length > 0
            ? (rawWhyChoose.benefits as unknown as WhyChooseContent["benefits"])
            : HOMEPAGE_WHY_CHOOSE.benefits,
        buttonText: pickFirst(rawWhyChoose, ["buttonText", "button_text"], HOMEPAGE_WHY_CHOOSE.buttonText) as string,
        buttonHref: pickFirst(rawWhyChoose, ["buttonHref", "button_url"], HOMEPAGE_WHY_CHOOSE.buttonHref) as string,
        imageSrc: normalizeImageUrl(
          pickFirst(rawWhyChoose, ["imageSrc", "background_image"], HOMEPAGE_WHY_CHOOSE.imageSrc) as string,
          HOMEPAGE_WHY_CHOOSE.imageSrc
        ),
      };

      // 4. Training CTA Banner (Synchronized shared component)
      const trainingCta: EngineerCtaContent = {
        title: pickFirst(rawTraining, ["title"], HOMEPAGE_TRAINING_CTA.title) as string,
        highlight: pickFirst(rawTraining, ["highlight", "highlight_text"], HOMEPAGE_TRAINING_CTA.highlight) as string,
        description: pickFirst(rawTraining, ["description"], HOMEPAGE_TRAINING_CTA.description) as string,
        buttonText: pickFirst(rawTraining, ["buttonText", "button_text"], HOMEPAGE_TRAINING_CTA.buttonText) as string,
        buttonHref: pickFirst(rawTraining, ["buttonHref", "button_url"], HOMEPAGE_TRAINING_CTA.buttonHref) as string,
        imageSrc: normalizeImageUrl(
          pickFirst(rawTraining, ["imageSrc", "background_image"], HOMEPAGE_TRAINING_CTA.imageSrc) as string,
          HOMEPAGE_TRAINING_CTA.imageSrc
        ),
      };

      return {
        header,
        services,
        whyChoose,
        trainingCta,
        meta: {
          title: coalesce(
            res.data?.page?.meta_title,
            res.data?.page?.name,
            "Our Services | MCS Network"
          ),
          description: coalesce(res.data?.page?.meta_description, header.description),
        },
      };
    } catch (err) {
      logger.warn(
        "[servicesService] Failed to load /content/pages/services from backend, falling back to static constants:",
        err instanceof Error ? err.message : String(err)
      );
      return {
        header: SERVICES_PAGE_HEADER,
        services: MODERN_SERVICE_CARDS,
        whyChoose: HOMEPAGE_WHY_CHOOSE,
        trainingCta: HOMEPAGE_TRAINING_CTA,
        meta: {
          title: "Our Services | MCS Network - Motorhome & Caravan Servicing UK",
          description: SERVICES_PAGE_HEADER.description,
        },
      };
    }
  },
};
