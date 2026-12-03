import { apiClient } from "../client";
import { logger } from "@/lib/logger";
import type { BookingAssignedEngineer } from "@/interface/booking";
import type {
  EngineerApplicationPageData,
  EngineerApplicationSubmissionPayload,
  EngineerPanelConfig,
  EngineerApplicationFormConfig,
} from "@/interface/engineer";
import {
  ENGINEER_APPLICATION_PANEL,
  ENGINEER_APPLICATION_FORM,
} from "@/constants/engineer";

interface CMSSectionResponse {
  tag?: string;
  title?: string;
  subtitle?: string;
  description?: string;
  checklist?: string[];
  fields?: Array<{
    name: string;
    label: string;
    placeholder: string;
    type: string;
    required: boolean;
  }>;
  submitButtonText?: string;
  button_text?: string;
  items?: unknown;
}

interface CMSPageResponse {
  page: {
    id: number;
    slug: string;
    name: string;
    meta_title?: string;
    meta_description?: string;
  };
  sections: {
    checklist?: CMSSectionResponse;
    application_form?: CMSSectionResponse;
    [key: string]: unknown;
  };
}

const isDev = process.env.NODE_ENV === "development";

export const engineerService = {
  /**
   * Fetches Engineer Application CMS page configuration (/api/content/pages/engineer-application)
   * with fallback to static constants.
   */
  async getEngineerApplicationPage(): Promise<EngineerApplicationPageData> {
    try {
      const res = await apiClient<CMSPageResponse>(
        "/content/pages/engineer-application",
        {
          revalidate: isDev ? 0 : 300,
          cache: isDev ? "no-store" : undefined,
          tags: ["cms-page:engineer-application"],
        }
      );

      const page = res.data?.page;
      const sections = res.data?.sections;

      if (!sections) {
        return {
          panel: ENGINEER_APPLICATION_PANEL,
          form: ENGINEER_APPLICATION_FORM,
          meta: {
            title: "Apply to Join MCS Network | Mobile Motorhome & Caravan Engineers",
            description:
              "Become a certified MCS Network engineer. Flexible working, launching across Scotland, expanding UK-wide, and shared service catalog for qualified leisure vehicle specialists.",
          },
        };
      }

      // 1. Checklist / Benefits Panel
      const checklistSec = sections.checklist;
      const panel: EngineerPanelConfig = {
        tag: checklistSec?.tag || checklistSec?.subtitle || ENGINEER_APPLICATION_PANEL.tag,
        title: checklistSec?.title || ENGINEER_APPLICATION_PANEL.title,
        description: checklistSec?.description || ENGINEER_APPLICATION_PANEL.description,
        checklist:
          Array.isArray(checklistSec?.checklist) && checklistSec.checklist.length > 0
            ? checklistSec.checklist
            : ENGINEER_APPLICATION_PANEL.checklist,
      };

      // 2. Application Form Config
      const formSec = sections.application_form;
      const form: EngineerApplicationFormConfig = {
        tag: formSec?.tag || formSec?.subtitle || ENGINEER_APPLICATION_FORM.tag,
        title: formSec?.title || ENGINEER_APPLICATION_FORM.title,
        description: formSec?.description || ENGINEER_APPLICATION_FORM.description,
        fields: ENGINEER_APPLICATION_FORM.fields,
        submitButtonText:
          formSec?.submitButtonText ||
          formSec?.button_text ||
          ENGINEER_APPLICATION_FORM.submitButtonText,
      };

      return {
        panel,
        form,
        meta: {
          title: page?.meta_title || "Apply to Join MCS Network | Mobile Motorhome & Caravan Engineers",
          description:
            page?.meta_description ||
            "Become a certified MCS Network engineer. Flexible working, launching across Scotland, expanding UK-wide, and shared service catalog for qualified leisure vehicle specialists.",
        },
      };
    } catch (err) {
      logger.warn(
        "[engineerService] Failed to load /content/pages/engineer-application from backend, falling back to static constants:",
        err instanceof Error ? err.message : String(err)
      );

      return {
        panel: ENGINEER_APPLICATION_PANEL,
        form: ENGINEER_APPLICATION_FORM,
        meta: {
          title: "Apply to Join MCS Network | Mobile Motorhome & Caravan Engineers",
          description:
            "Become a certified MCS Network engineer. Flexible working, launching across Scotland, expanding UK-wide, and shared service catalog for qualified leisure vehicle specialists.",
        },
      };
    }
  },

  /**
   * Submits a certified engineer application inquiry to the backend (POST /api/engineers/apply).
   */
  async submitApplication(payload: EngineerApplicationSubmissionPayload): Promise<{
    success: boolean;
    message: string;
    errors?: Record<string, string[]>;
  }> {
    try {
      const res = await apiClient<unknown>("/engineers/apply", {
        method: "POST",
        body: payload,
      });

      return {
        success: res.success ?? true,
        message:
          res.message ||
          "Thank you! Your engineer application has been submitted successfully.",
      };
    } catch (err: unknown) {
      const errorObj = err as {
        message?: string;
        errors?: Record<string, string[]>;
      };
      return {
        success: false,
        message:
          errorObj.message ||
          "Failed to submit application. Please check the fields and try again.",
        errors: errorObj.errors,
      };
    }
  },

  /**
   * Fetches public engineer profile by slug or ID (/api/engineers/{slug}/public-profile)
   * used for QR code flyer scans and direct engineer referral links.
   */
  async getPublicProfile(slugOrId: string): Promise<BookingAssignedEngineer | null> {
    try {
      const res = await apiClient<{
        id: number | string;
        name: string;
        initials?: string;
        slug?: string;
        avatar_url?: string;
        avatarUrl?: string;
        bio?: string;
        service_area?: string;
        rating?: number;
        completed_jobs_count?: number;
        qualifications?: string[];
        is_available?: boolean;
        eyebrow?: string;
        badgeText?: string;
        fallbackNotice?: string;
      }>(`/engineers/${encodeURIComponent(slugOrId)}/public-profile`, {
        cache: "no-store",
      });

      if (res && res.data) {
        return {
          id: String(res.data.slug || res.data.id || slugOrId),
          name: res.data.name,
          avatarUrl: res.data.avatar_url || res.data.avatarUrl || undefined,
          eyebrow: res.data.eyebrow || "YOU'RE BOOKING WITH",
          bio: res.data.bio,
          fallbackNotice: res.data.fallbackNotice,
          badgeText: res.data.badgeText || "booked via QR link",
          rating: typeof res.data.rating === "number" ? res.data.rating : undefined,
          ratingCount: typeof res.data.completed_jobs_count === "number" ? res.data.completed_jobs_count : undefined,
        };
      }
      return null;
    } catch (err) {
      logger.warn(`[engineerService] Could not resolve public profile for "${slugOrId}":`, err);
      return null;
    }
  },
};
