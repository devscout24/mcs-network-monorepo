/**
 * @file src/lib/api/services/engineer-dashboard.service.ts
 * @description Service repository for Engineer Dashboard metrics, availability toggle, and upcoming jobs.
 */

import { apiClient } from "../client";
import type {
  EngineerDashboardData,
  JobDetailApiItem,
  EngineerJob,
  RepairJobPhase,
  DashboardMetric,
  DaySchedule,
  WorkingHoursDay,
  PaymentMethod,
  EarningsMetric,
  EngineerProfile,
} from "@/interface/dashboard";
import type { PaginatedResponse } from "../types";

export interface EngineerProfileApiItem {
  id: number;
  name: string;
  slug?: string;
  bio?: string;
  email: string;
  phone?: string;
  avatar?: string;
  service_area?: string;
  service_radius_miles?: number;
  postcode?: string;
  qualifications?: string[];
  insurance_expiry?: string;
  is_available: boolean;
  acceptance_rate: number;
  on_time_rate: number;
  average_rating: number;
  jobs_completed: number;
}

export interface EngineerScheduleResponse {
  is_available: boolean;
  schedules?: Array<{
    id: number;
    day_of_week: number;
    day_name: string;
    start_time: string;
    end_time: string;
    is_available: boolean;
  }>;
  workingHours: WorkingHoursDay[];
  start_date?: string;
  end_date?: string;
  total_days?: number;
  days: DaySchedule[];
}

export interface EngineerEarningsResponse {
  summary: {
    available_balance: number;
    pending_balance: number;
    total_paid_out: number;
    this_week: number;
    this_month: number;
    lifetime: number;
  };
  earnings: PaginatedResponse<{
    id: number;
    job_id: number;
    booking_reference?: string;
    customer_name?: string;
    customer_phone?: string;
    service_name?: string;
    gross_amount: number;
    platform_fee: number;
    net_amount: number;
    status: "pending" | "available" | "paid";
    completed_date?: string;
    paid_at?: string;
    created_at?: string;
  }>;
}

export interface EngineerBookingLinkApiResponse {
  slug: string;
  url_path: string;
  full_url: string;
  customer_preview?: {
    name: string;
    initials: string;
    avatar_url?: string | null;
    bio?: string;
    service_area?: string;
    rating?: number;
    completed_jobs_count?: number;
    qualifications?: string[];
  };
}

export interface ApiPaymentMethodItem {
  id: number;
  account_holder_name: string;
  bank_name: string;
  masked_account_number: string;
  sort_code: string;
  is_default: boolean;
}

/**
 * Calculates display initials from customer name.
 */
function getCustomerInitials(name?: string): string {
  if (!name) return "CU";
  const parts = name.trim().split(/\s+/);
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

/**
 * Transforms a raw API JobDetailApiItem into the frontend EngineerJob interface.
 */
function formatDisplayDate(dateStr?: string | null): string {
  if (!dateStr) return "";
  try {
    const raw = dateStr.includes("T") ? dateStr.split("T")[0] : dateStr;
    const parts = raw.split("-");
    if (parts.length === 3) {
      const year = parseInt(parts[0], 10);
      const month = parseInt(parts[1], 10) - 1;
      const day = parseInt(parts[2], 10);
      const d = new Date(year, month, day);
      if (!isNaN(d.getTime())) {
        return d.toLocaleDateString("en-GB", {
          weekday: "short",
          day: "numeric",
          month: "short",
          year: "numeric",
        });
      }
    }
  } catch {
    // fallback
  }
  return dateStr;
}

export function mapJobDetailToEngineerJob(item: JobDetailApiItem): EngineerJob {
  const serviceName =
    item.services?.[0]?.service_name || "Motorhome & Caravan Inspection";
  const price =
    item.earning?.net_amount ??
    item.services?.[0]?.price_at_booking ??
    item.services?.[0]?.price ??
    120;

  const addressParts = [
    item.customer?.address,
    item.customer?.city,
    item.customer?.postcode,
  ].filter(Boolean);

  let dateStr = item.preferred_date || "";
  let timeSlotStr = item.preferred_time_slot || "09:00 AM";

  // When a repair appointment has been booked in the diary, use the scheduled appointment date and time
  if (item.repair_appointment?.scheduled_date) {
    dateStr = item.repair_appointment.scheduled_date;
    timeSlotStr =
      item.repair_appointment.time_slot === "afternoon"
        ? "12:00 PM – 4:00 PM"
        : "8:00 AM – 12:00 PM";
  }

  const isRepair = Boolean(
    item.is_repair ||
    serviceName.toLowerCase().includes("repair") ||
    item.latest_repair_quote
  );

  let repairPhase: RepairJobPhase = "none";
  if (isRepair) {
    if (item.repair_phase) {
      repairPhase = item.repair_phase;
    } else if (item.repair_proof?.signed_off_at) {
      repairPhase = "signed_off";
    } else if (item.repair_proof) {
      repairPhase = "awaiting_mcs_signoff";
    } else if (item.repair_appointment) {
      repairPhase = "repair_booked";
    } else if (item.latest_repair_quote?.status === "paid") {
      repairPhase = "quote_paid";
    } else if (item.latest_repair_quote?.status === "declined") {
      repairPhase = "quote_declined";
    } else if (item.latest_repair_quote?.status === "sent" || item.latest_repair_quote?.status === "viewed") {
      repairPhase = "quote_sent";
    } else {
      repairPhase = "quote_draft";
    }
  }

  // For repair jobs with a quote, display the quote total (e.g. £491.80) matching Figma S1 & S3
  let displayedPrice = Number(price);
  if (isRepair && item.latest_repair_quote?.total_amount) {
    displayedPrice = Number(item.latest_repair_quote.total_amount);
  }

  const formattedDate = formatDisplayDate(dateStr);
  return {
    id: String(item.id),
    referenceCode: item.booking_reference || `MCS-${item.id}`,
    serviceTitle: serviceName,
    customerName: item.customer?.name || "Customer",
    customerPhone: item.customer?.phone || "",
    customerInitials: getCustomerInitials(item.customer?.name),
    address: addressParts.join(", ") || "Location provided on dispatch",
    dateTime: formattedDate ? `${formattedDate}, ${timeSlotStr}` : timeSlotStr,
    scheduledDate: dateStr,
    timeSlot: timeSlotStr,
    price: displayedPrice,
    status: isRepair && repairPhase !== "none" ? repairPhase : (item.status || "new"),
    isRepair,
    repairPhase,
    vehicle: item.vehicle
      ? {
          makeModel: `${item.vehicle.make || ""} ${item.vehicle.model || ""}`.trim() || "Leisure Vehicle",
          registration: item.vehicle.registration || "REG PENDING",
        }
      : undefined,
    checklist:
      item.checklists && item.checklists.length > 0
        ? item.checklists.map((c) => ({
            id: String(c.id),
            label: c.item_name,
            completed: c.status !== "pending" && Boolean(c.status),
          }))
        : undefined,
    customerReview: item.review
      ? {
          rating: item.review.rating || 5,
          quote: item.review.comment || "",
          reviewerName: item.review.reviewer_name || item.customer?.name || "Customer",
          reviewDate: item.review.date ? `Reviewed ${item.review.date}` : "",
        }
      : undefined,
    photos: item.photos?.map((p) => ({
      id: p.id,
      photo_url: p.photo_url,
      caption: p.caption,
    })),
    notes: item.customer?.notes,
    calloutChargePaid: item.callout_charge_paid ?? 75.00,
    latestRepairQuote: item.latest_repair_quote,
    repairAppointment: item.repair_appointment,
    repairProof: item.repair_proof,
  };
}

/**
 * Maps backend dashboard KPIs to the 4 Figma StatMetricCard items.
 */
export function mapKpisToDashboardMetrics(data: EngineerDashboardData): DashboardMetric[] {
  const kpis = data.kpis;
  const eng = data.engineer;

  return [
    {
      id: "metric-jobs",
      label: "Active / Today's Jobs",
      value: String(kpis.active_jobs + (kpis.new_jobs > 0 ? ` (+${kpis.new_jobs} new)` : "")),
      iconType: "jobs",
    },
    {
      id: "metric-earnings",
      label: "Available Earnings",
      value: `£${kpis.available_earnings.toLocaleString("en-GB", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      })}`,
      iconType: "earnings",
    },
    {
      id: "metric-completed",
      label: "Completed This Month",
      value: String(kpis.completed_this_month),
      iconType: "completed",
    },
    {
      id: "metric-rating",
      label: "Customer Rating",
      value: eng.average_rating > 0 ? `${eng.average_rating.toFixed(1)}★` : "—",
      iconType: "rating",
    },
  ];
}

export const engineerDashboardService = {
  /**
   * Fetches real-time dashboard KPIs, availability status, and next upcoming job.
   */
  async getDashboard(): Promise<EngineerDashboardData> {
    const res = await apiClient<EngineerDashboardData>("/engineer/dashboard", {
      cache: "no-store",
    });
    return res.data;
  },

  /**
   * Toggles the engineer's real-time dispatch availability status (online/offline).
   */
  async toggleAvailability(isAvailable: boolean): Promise<{ is_available: boolean }> {
    const res = await apiClient<{ is_available: boolean }>("/engineer/availability", {
      method: "PUT",
      body: { is_available: isAvailable },
    });
    return res.data;
  },

  /**
   * Fetches paginated jobs with optional status tab filter.
   */
  async getJobs(params?: {
    tab?: "new" | "accepted" | "in_progress" | "completed";
    per_page?: number;
    page?: number;
  }): Promise<{ data: JobDetailApiItem[]; meta?: unknown }> {
    const searchParams = new URLSearchParams();
    if (params?.tab) searchParams.set("tab", params.tab);
    if (params?.per_page) searchParams.set("per_page", String(params.per_page));
    if (params?.page) searchParams.set("page", String(params.page));

    const query = searchParams.toString();
    const endpoint = `/engineer/jobs${query ? `?${query}` : ""}`;

    const res = await apiClient<JobDetailApiItem[] | PaginatedResponse<JobDetailApiItem>>(endpoint, {
      cache: "no-store",
    });

    const rawData = res?.data;
    let rawList: JobDetailApiItem[] = [];
    let meta: unknown = undefined;

    if (Array.isArray(rawData)) {
      rawList = rawData;
    } else if (rawData && typeof rawData === "object" && "data" in rawData && Array.isArray((rawData as { data: JobDetailApiItem[] }).data)) {
      rawList = (rawData as { data: JobDetailApiItem[] }).data;
      if ("meta" in rawData) meta = (rawData as { meta?: unknown }).meta;
    }

    if (!meta && res && typeof res === "object" && "meta" in res) {
      meta = (res as { meta?: unknown }).meta;
    }

    return {
      data: rawList,
      meta,
    };
  },

  /**
   * Fetches full detail for a single assigned job.
   */
  async getJobById(id: string | number): Promise<JobDetailApiItem> {
    const res = await apiClient<JobDetailApiItem>(`/engineer/jobs/${id}`, {
      cache: "no-store",
    });
    return res.data;
  },

  /**
   * Accepts a newly dispatched job.
   */
  async acceptJob(id: string | number): Promise<JobDetailApiItem> {
    const res = await apiClient<JobDetailApiItem>(`/engineer/jobs/${id}/accept`, {
      method: "POST",
    });
    return res.data;
  },

  /**
   * Declines a newly dispatched job with an optional reason.
   */
  async declineJob(id: string | number, reason?: string): Promise<{ message?: string }> {
    const res = await apiClient<{ message?: string }>(`/engineer/jobs/${id}/decline`, {
      method: "POST",
      body: { reason: reason || "Declined by engineer" },
    });
    return res.data;
  },

  /**
   * Marks job as started on engineer arrival (transitions to in_progress).
   */
  async startJob(id: string | number): Promise<JobDetailApiItem> {
    const res = await apiClient<JobDetailApiItem>(`/engineer/jobs/${id}/start`, {
      method: "POST",
    });
    return res.data;
  },

  /**
   * Signs off and completes a job, triggering payment capture and review email dispatch.
   */
  async completeJob(
    id: string | number,
    payload?: { engineer_notes?: string; final_amount?: number }
  ): Promise<JobDetailApiItem> {
    const res = await apiClient<JobDetailApiItem>(`/engineer/jobs/${id}/complete`, {
      method: "POST",
      body: payload || {},
    });
    return res.data;
  },


  /**
   * Uploads an inspection photo proof.
   */
  async uploadJobPhoto(
    id: string | number,
    file: File,
    caption?: string
  ): Promise<{ id: number; photo_url: string; caption?: string }> {
    const formData = new FormData();
    formData.append("photo", file);
    if (caption) {
      formData.append("caption", caption);
    }

    const res = await apiClient<{ id: number; photo_url: string; caption?: string }>(
      `/engineer/jobs/${id}/photos`,
      {
        method: "POST",
        body: formData,
      }
    );
    return res.data;
  },

  /**
   * Removes an uploaded photo proof.
   */
  async deleteJobPhoto(
    jobId: string | number,
    photoId: string | number
  ): Promise<void> {
    await apiClient(`/engineer/jobs/${jobId}/photos/${photoId}`, {
      method: "DELETE",
    });
  },

  /**
   * Fetches the engineer's schedule, working hours, and calendar jobs (up to 2 months / 63 days).
   */
  async getSchedule(params?: { start_date?: string; days?: number }): Promise<EngineerScheduleResponse> {
    const searchParams = new URLSearchParams();
    if (params?.start_date) searchParams.set("start_date", params.start_date);
    if (params?.days) searchParams.set("days", String(params.days));
    const query = searchParams.toString();
    const endpoint = query ? `/engineer/schedule?${query}` : "/engineer/schedule?days=84";

    const res = await apiClient<EngineerScheduleResponse>(endpoint, {
      cache: "no-store",
    });
    return res.data;
  },

  /**
   * Updates working hours configuration across the 7 days of the week.
   */
  async updateSchedule(workingHours: WorkingHoursDay[]): Promise<EngineerScheduleResponse> {
    const res = await apiClient<EngineerScheduleResponse>("/engineer/schedule", {
      method: "PUT",
      body: { workingHours },
    });
    return res.data;
  },

  /**
   * Sets availability override for a specific calendar date (up to 12+ weeks ahead).
   */
  async updateDateSchedule(payload: {
    date: string;
    is_available: boolean;
    start_time?: string;
    end_time?: string;
  }): Promise<EngineerScheduleResponse> {
    const res = await apiClient<EngineerScheduleResponse>("/engineer/schedule/date", {
      method: "PUT",
      body: payload,
    });
    return res.data;
  },

  /**
   * Removes a date-specific override, reverting that day to the weekly template.
   */
  async deleteDateSchedule(date: string): Promise<EngineerScheduleResponse> {
    const res = await apiClient<EngineerScheduleResponse>(`/engineer/schedule/date/${encodeURIComponent(date)}`, {
      method: "DELETE",
    });
    return res.data;
  },

  /**
   * Fetches the engineer's earnings summary and paginated transactions.
   */
  async getEarnings(params?: { per_page?: number; page?: number }): Promise<EngineerEarningsResponse> {
    const searchParams = new URLSearchParams();
    if (params?.per_page) searchParams.set("per_page", String(params.per_page));
    if (params?.page) searchParams.set("page", String(params.page));
    const query = searchParams.toString();
    const endpoint = `/engineer/earnings${query ? `?${query}` : ""}`;

    const res = await apiClient<EngineerEarningsResponse>(endpoint, {
      cache: "no-store",
    });
    return res.data;
  },

  /**
   * Fetches configured payment methods for payouts.
   */
  async getPaymentMethods(): Promise<ApiPaymentMethodItem[]> {
    const res = await apiClient<ApiPaymentMethodItem[]>("/engineer/payment-methods", {
      cache: "no-store",
    });
    return res.data;
  },

  /**
   * Adds a new encrypted bank payment method for receiving payouts.
   */
  async addPaymentMethod(payload: {
    account_holder_name: string;
    bank_name: string;
    account_number: string;
    sort_code: string;
    is_default?: boolean;
  }): Promise<ApiPaymentMethodItem> {
    const res = await apiClient<ApiPaymentMethodItem>("/engineer/payment-methods", {
      method: "POST",
      body: payload,
    });
    return res.data;
  },

  /**
   * Deletes a payment method.
   */
  async deletePaymentMethod(id: number | string): Promise<void> {
    await apiClient(`/engineer/payment-methods/${id}`, {
      method: "DELETE",
    });
  },

  /**
   * Requests a payout transfer to the engineer's bank account.
   */
  async requestPayout(payload: {
    amount: number;
    payment_method_id?: number;
  }): Promise<unknown> {
    const res = await apiClient("/engineer/payouts/request", {
      method: "POST",
      body: payload,
    });
    return res.data;
  },

  /**
   * Fetches the engineer's full profile details.
   */
  async getProfile(): Promise<EngineerProfileApiItem> {
    const res = await apiClient<EngineerProfileApiItem>("/engineer/profile", {
      cache: "no-store",
    });
    return res.data;
  },

  /**
   * Updates engineer personal and service area profile fields.
   */
  async updateProfile(payload: {
    name?: string;
    phone?: string;
    bio?: string;
    service_area?: string;
    service_radius_miles?: number;
    postcode?: string;
  }): Promise<EngineerProfileApiItem> {
    const res = await apiClient<EngineerProfileApiItem>("/engineer/profile", {
      method: "PUT",
      body: payload,
    });
    return res.data;
  },

  /**
   * Uploads an engineer profile avatar picture.
   */
  async uploadAvatar(file: File): Promise<{ avatar: string }> {
    const formData = new FormData();
    formData.append("avatar", file);

    const res = await apiClient<{ avatar: string }>("/engineer/profile/avatar", {
      method: "POST",
      body: formData,
    });
    return res.data;
  },

  /**
   * Fetches the engineer's permanent booking link, slug, and QR preview metadata.
   */
  async getBookingLink(): Promise<EngineerBookingLinkApiResponse> {
    const res = await apiClient<EngineerBookingLinkApiResponse>("/engineer/booking-link", {
      cache: "no-store",
    });
    return res.data;
  },

  /**
   * Updates the engineer's account password with verification.
   */
  async changePassword(payload: {
    current_password: string;
    password: string;
    password_confirmation: string;
  }): Promise<void> {
    await apiClient("/engineer/change-password", {
      method: "PUT",
      body: payload,
    });
  },
};

/**
 * Maps raw backend profile data to frontend EngineerProfile interface.
 */
export function mapApiProfileToEngineerProfile(item: EngineerProfileApiItem): EngineerProfile {
  const nameParts = (item.name || "Certified Engineer").trim().split(/\s+/);
  const initials =
    nameParts.length >= 2
      ? (nameParts[0][0] + nameParts[nameParts.length - 1][0]).toUpperCase()
      : (item.name?.slice(0, 2) || "CE").toUpperCase();

  return {
    name: item.name || "Certified Engineer",
    initials,
    email: item.email || "",
    phone: item.phone || "",
    serviceArea: item.service_area || "UK Coverage Area",
    rating:
      item.average_rating !== undefined && item.average_rating !== null
        ? Number(item.average_rating)
        : 0,
    completedJobsCount: Number(item.jobs_completed) || 0,
    acceptanceRate:
      item.acceptance_rate !== undefined && item.acceptance_rate !== null
        ? Math.min(100, Math.max(0, Math.round(Number(item.acceptance_rate))))
        : 0,
    onTimeRate:
      item.on_time_rate !== undefined && item.on_time_rate !== null
        ? Math.min(100, Math.max(0, Math.round(Number(item.on_time_rate))))
        : 0,
    qualifications:
      Array.isArray(item.qualifications) && item.qualifications.length > 0
        ? item.qualifications
        : [],
    isAvailable: Boolean(item.is_available),
    avatarUrl: item.avatar,
    bio: item.bio || "",
  };
}

/**
 * Maps backend earnings summary to frontend EarningsMetric array.
 */
export function mapEarningsToMetrics(summary?: EngineerEarningsResponse["summary"]): EarningsMetric[] {
  return [
    {
      id: "this-week",
      label: "This Week",
      value: `£${(summary?.this_week ?? 0).toLocaleString("en-GB", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      })}`,
      iconType: "week",
    },
    {
      id: "this-month",
      label: "This Month",
      value: `£${(summary?.this_month ?? 0).toLocaleString("en-GB", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      })}`,
      iconType: "month",
    },
    {
      id: "lifetime",
      label: "Lifetime Total",
      value: `£${(summary?.lifetime ?? 0).toLocaleString("en-GB", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      })}`,
      iconType: "lifetime",
    },
  ];
}

/**
 * Maps raw backend payment method to frontend PaymentMethod.
 */
export function mapApiPaymentMethod(pm: ApiPaymentMethodItem): PaymentMethod {
  const ending = pm.masked_account_number
    ? pm.masked_account_number.replace(/\*/g, "").slice(-4) || "••••"
    : "••••";
  return {
    id: String(pm.id),
    name: pm.bank_name || pm.account_holder_name || "Bank Account",
    accountEnding: ending,
    isDefault: pm.is_default,
  };
}


