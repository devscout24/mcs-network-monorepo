import { apiClient } from "../client";
import { ApiError } from "../errors";
import { logger } from "../../logger";
import type {
  BookingServiceOption,
  BookingFormData,
  CoverageCheckResult,
  BookingCreationResult,
  ConfirmedBookingDetail,
  PostcodeLookupResult,
} from "@/interface/booking";
import {
  BOOKING_SERVICES,
  BOOKING_TIME_SLOTS,
  generateUpcomingBookingDates,
} from "@/constants/booking";

const isDev = process.env.NODE_ENV === "development";

interface RawBackendService {
  id: number;
  name: string;
  slug: string;
  subtitle?: string;
  short_description?: string;
  description?: string;
  price_from?: number | string;
  price_is_tbc?: boolean;
}

export const bookingService = {
  /**
   * Fetches active services from GET /api/services and formats them for the booking wizard.
   * Gracefully falls back to local BOOKING_SERVICES if unreachable.
   */
  async getBookingServices(): Promise<BookingServiceOption[]> {
    try {
      const res = await apiClient<RawBackendService[]>("/services", {
        revalidate: isDev ? 0 : 300,
        cache: isDev ? "no-store" : undefined,
        tags: ["services:booking"],
      });

      if (res && Array.isArray(res.data) && res.data.length > 0) {
        return res.data.map((svc) => {
          const priceVal = svc.price_from ? Number(svc.price_from) : undefined;
          const isTbc = Boolean(svc.price_is_tbc) || !priceVal;

          return {
            id: svc.slug || String(svc.id),
            title: svc.name,
            description: svc.short_description || svc.subtitle || svc.description?.slice(0, 120) || "",
            priceLabel: isTbc ? "Price TBC" : `From £${priceVal}`,
            priceValue: priceVal,
            isTbc,
            clientDisclaimer: isTbc ? "Pricing calculated upon vehicle inspection" : undefined,
          };
        });
      }
    } catch (error) {
      logger.warn("[BookingService] Failed to load services from /api/services, using fallback.", error);
    }

    return [...BOOKING_SERVICES];
  },

  /**
   * Checks whether a UK postcode has engineer coverage and returns available dates & slots.
   * Calls POST /api/booking/check-availability with fallback to standard booking dates.
   */
  async lookupPostcode(postcode: string): Promise<PostcodeLookupResult | null> {
    const clean = postcode.trim().toUpperCase().replace(/\s+/g, "");
    try {
      const res = await apiClient<PostcodeLookupResult>(
        `/postcode-lookup?postcode=${encodeURIComponent(clean)}`
      );
      return res?.data ?? null;
    } catch (error: unknown) {
      logger.warn("[bookingService] Postcode lookup failed:", error);
      return null;
    }
  },

  async checkAvailability(postcode: string, engineerSlug?: string): Promise<CoverageCheckResult> {
    const cleanPostcode = postcode.trim().toUpperCase();

    if (!cleanPostcode || cleanPostcode.length < 2) {
      return {
        covered: false,
        message: "Please enter a valid UK postcode to check engineer availability.",
      };
    }

    try {
      const res = await apiClient<CoverageCheckResult>("/booking/check-availability", {
        method: "POST",
        body: {
          postcode: cleanPostcode,
          ...(engineerSlug ? { engineer_slug: engineerSlug } : {}),
        },
      });

      if (res && res.data) {
        const backendDates = Array.isArray(res.data.dates) ? res.data.dates : [];
        const backendTimeSlots = Array.isArray(res.data.time_slots)
          ? res.data.time_slots
          : [];

        return {
          covered: res.data.covered ?? true,
          postcode: res.data.postcode || cleanPostcode,
          message: res.data.message || res.message,
          engineers_count: res.data.engineers_count,
          is_nearby_fallback: res.data.is_nearby_fallback ?? false,
          unavailable_dates: res.data.unavailable_dates ?? [],
          dates: backendDates,
          time_slots: backendTimeSlots,
        };
      }
    } catch (error: unknown) {
      if (error instanceof ApiError && error.status === 404) {
        return {
          covered: false,
          postcode: cleanPostcode,
          message:
            error.message ||
            "We currently do not have a certified mobile engineer covering this postcode area. Please contact our support team.",
        };
      }

      if (engineerSlug) {
        logger.warn(
          `[BookingService] QR diary availability check failed for "${cleanPostcode}" (${engineerSlug}).`,
          error
        );
        return {
          covered: false,
          postcode: cleanPostcode,
          dates: [],
          time_slots: [],
          message:
            "We could not load this engineer's diary availability right now. Please try again in a moment.",
        };
      }

      logger.warn(
        `[BookingService] Availability check failed for "${cleanPostcode}". Applying local schedule fallback.`,
        error
      );
    }

    // Default development fallback for UK outward areas
    const isLikelyUkPostcode = /^[A-Z]{1,2}[0-9][0-9A-Z]?/i.test(cleanPostcode);

    return {
      covered: isLikelyUkPostcode,
      postcode: cleanPostcode,
      message: isLikelyUkPostcode
        ? "Engineer coverage confirmed in your region."
        : "Please verify your UK postcode format (e.g. LS1 1AA).",
      engineers_count: 2,
      dates: generateUpcomingBookingDates(),
      time_slots: BOOKING_TIME_SLOTS,
    };
  },

  /**
   * Submits booking draft to POST /api/bookings, saving vehicle details, line items,
   * and initializing pre-authorization payment hold.
   */
  async createBooking(formData: BookingFormData): Promise<{
    success: boolean;
    data?: BookingCreationResult;
    message?: string;
    errors?: Record<string, string[]>;
  }> {
    const isIsoDate = /^\d{4}-\d{2}-\d{2}$/.test(formData.selectedDateId);

    try {
      const res = await apiClient<BookingCreationResult>("/bookings", {
        method: "POST",
        body: {
          ...formData,
          // Exact ISO date including the year, so the server never has to interpret display text
          ...(isIsoDate ? { preferred_date: formData.selectedDateId } : {}),
        },
      });

      if (res && res.data) {
        return {
          success: true,
          data: res.data,
          message: res.message || "Booking draft created successfully.",
        };
      }

      return {
        success: false,
        message: res.message || "Failed to create booking draft.",
      };
    } catch (error: unknown) {
      logger.error("[BookingService] createBooking error", error);
      const isApiErr = error instanceof ApiError;
      return {
        success: false,
        message:
          (isApiErr ? error.message : null) ||
          "An error occurred while creating your booking. Please try again.",
        errors: isApiErr ? error.errors : undefined,
      };
    }
  },

  /**
   * Confirms booking and dispatches automatic certified engineer assignment via POST /api/booking/confirm.
   */
  async confirmBooking(bookingReference: string): Promise<{
    success: boolean;
    data?: ConfirmedBookingDetail;
    message?: string;
  }> {
    try {
      const res = await apiClient<ConfirmedBookingDetail>("/booking/confirm", {
        method: "POST",
        body: { booking_reference: bookingReference },
      });

      if (res && res.data) {
        return {
          success: true,
          data: res.data,
          message: res.message || "Booking confirmed! An engineer will be allocated by dispatch.",
        };
      }

      return {
        success: false,
        message: res.message || "Could not confirm booking.",
      };
    } catch (error: unknown) {
      logger.error("[BookingService] confirmBooking error", error);
      return {
        success: false,
        message:
          (error instanceof ApiError ? error.message : null) ||
          "Failed to confirm booking. Please contact support.",
      };
    }
  },

  /**
   * Verifies a completed Stripe Checkout session upon customer return from Stripe hosted page.
   * Calls POST /api/booking/verify-checkout.
   */
  async verifyCheckoutSession(
    sessionId?: string,
    bookingReference?: string
  ): Promise<{
    success: boolean;
    data?: ConfirmedBookingDetail;
    message?: string;
  }> {
    try {
      const res = await apiClient<ConfirmedBookingDetail>("/booking/verify-checkout", {
        method: "POST",
        timeout: 30000,
        body: {
          session_id: sessionId,
          booking_reference: bookingReference,
        },
      });

      if (res && res.data) {
        return {
          success: true,
          data: res.data,
          message: res.message || "Booking payment authorized and confirmed successfully.",
        };
      }

      return {
        success: false,
        message: res.message || "Failed to verify payment session.",
      };
    } catch (error: unknown) {
      logger.error("[BookingService] verifyCheckoutSession error", error);
      return {
        success: false,
        message:
          (error instanceof ApiError ? error.message : null) ||
          "Could not verify payment session. Please check with customer support.",
      };
    }
  },

  /**
   * Fetches full customer booking details by reference code via GET /api/bookings/{reference}.
   */
  async getBooking(reference: string): Promise<ConfirmedBookingDetail | null> {
    try {
      const res = await apiClient<ConfirmedBookingDetail>(`/bookings/${encodeURIComponent(reference)}`, {
        cache: "no-store",
      });

      if (res && res.data) {
        return res.data;
      }
    } catch (error) {
      logger.warn(`[BookingService] Failed to fetch booking #${reference}`, error);
    }

    return null;
  },
};
