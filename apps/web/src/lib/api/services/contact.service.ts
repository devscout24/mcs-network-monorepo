import { apiClient } from "../client";
import { normalizeImageUrl } from "../utils";
import { logger } from "@/lib/logger";
import { coalesce, pickFirst } from "@/lib/utils/coalesce";
import type { ApiResponse } from "../types";
import type {
  ContactPageData,
  ContactHeaderContent,
  ContactPanelItem,
  ContactPageBundle,
  ContactSubmissionPayload,
  ContactSubmissionData,
} from "@/interface/contact";
import {
  CONTACT_PAGE_HEADER,
  CONTACT_PANEL_ITEMS,
  CONTACT_MAP_LABEL,
} from "@/constants/contact";

const isDev = process.env.NODE_ENV === "development";

export const contactService = {
  /**
   * Fetches Contact page CMS content bundle with fallback to local constants.
   * In development, revalidation is 0 so edits appear immediately.
   */
  async getContactPage(): Promise<ContactPageData> {
    try {
      const res = await apiClient<ContactPageBundle>("/content/pages/contact", {
        revalidate: isDev ? 0 : 300,
        cache: isDev ? "no-store" : undefined,
        tags: ["cms-page:contact"],
      });

      const page = res.data?.page;
      const sections = res.data?.sections;
      const rawHero = sections?.hero as Record<string, unknown> | undefined;
      const rawContactDetails = sections?.contact_details;

      // 1. Header banner
      const header: ContactHeaderContent = {
        tag: pickFirst(rawHero, ["tag", "subtitle", "tagline"], CONTACT_PAGE_HEADER.tag) as string,
        title: pickFirst(rawHero, ["title"], CONTACT_PAGE_HEADER.title) as string,
        description: pickFirst(rawHero, ["description"], CONTACT_PAGE_HEADER.description) as string,
      };

      // 2. Contact details panel items
      const rawItems = rawContactDetails?.panelItems || rawContactDetails?.items;
      const panelItems: readonly ContactPanelItem[] =
        Array.isArray(rawItems) && rawItems.length > 0
          ? rawItems.map((item, idx) => ({
              id: item.id || `contact-item-${idx + 1}`,
              label: item.label || "",
              value: item.value || "",
              href: item.href || undefined,
              iconSrc: normalizeImageUrl(
                item.iconSrc,
                CONTACT_PANEL_ITEMS[idx]?.iconSrc || "/assets/icons/contact-phone.svg"
              ),
              iconAlt: item.iconAlt || item.label || "Contact Icon",
              iconName: item.iconName || CONTACT_PANEL_ITEMS[idx]?.iconName || "phone",
            }))
          : CONTACT_PANEL_ITEMS;

      return {
        meta: {
          title: coalesce(page?.meta_title, "Contact Us | MCS Network - UK Leisure Vehicle Engineers"),
          description: coalesce(
            page?.meta_description,
            "Get in touch with MCS Network. Questions about booking a mobile motorhome or caravan service, or becoming a certified engineer across the UK."
          ),
        },
        header,
        panelItems,
        mapLabel: CONTACT_MAP_LABEL,
      };
    } catch (err) {
      logger.warn(
        "[contactService] Failed to load /content/pages/contact from backend, falling back to static constants:",
        err instanceof Error ? err.message : String(err)
      );

      return {
        meta: {
          title: "Contact Us | MCS Network - UK Leisure Vehicle Engineers",
          description:
            "Get in touch with MCS Network. Questions about booking a mobile motorhome or caravan service, or becoming a certified engineer across the UK.",
        },
        header: CONTACT_PAGE_HEADER,
        panelItems: CONTACT_PANEL_ITEMS,
        mapLabel: CONTACT_MAP_LABEL,
      };
    }
  },

  /**
   * Submits a customer inquiry to POST /api/contact.
   */
  async submitContact(
    payload: ContactSubmissionPayload
  ): Promise<ApiResponse<ContactSubmissionData>> {
    return apiClient<ContactSubmissionData>("/contact", {
      method: "POST",
      body: JSON.stringify(payload),
    });
  },

  async submitInquiry(
    payload: ContactSubmissionPayload
  ): Promise<ApiResponse<ContactSubmissionData>> {
    return this.submitContact(payload);
  },
};
