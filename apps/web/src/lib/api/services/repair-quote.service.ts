/**
 * @file src/lib/api/services/repair-quote.service.ts
 * @description Dedicated API repository for the complete Repair Quotation Flow.
 * Handles both authenticated engineer actions and public guest customer interactions.
 */

import { apiClient } from "../client";
import { getEngineerToken } from "@/lib/auth/cookies";
import type {
  ApiRepairQuote,
  ApiRepairQuoteCalculation,
  ApiRepairAppointment,
  ApiRepairProof,
  ApiPublicQuoteDetail,
  ApiPublicInvoiceDetail,
} from "@/interface/repair-quote";

export const repairQuoteService = {
  // ==========================================
  // Engineer Authenticated Endpoints
  // ==========================================

  /**
   * Fetch quote, history, and current repair job status for an engineer.
   */
  async getJobRepairQuote(jobId: number | string): Promise<{
    job_id: number;
    status: string;
    booking_reference: string;
    customer: {
      name: string;
      email: string;
      phone: string;
      address: string;
      postcode: string;
      notes?: string;
    };
    vehicle: any;
    callout_charge_paid: number;
    latest_quote?: ApiRepairQuote | null;
    quotes_history?: ApiRepairQuote[];
    appointment?: ApiRepairAppointment | null;
    proof?: ApiRepairProof | null;
  }> {
    const rawToken = getEngineerToken();
    const token = rawToken || undefined;
    const res = await apiClient<any>(`/engineer/jobs/${jobId}/repair-quote`, {
      token,
      cache: "no-store",
    });
    return res.data;
  },

  /**
   * Calculate customer prices, VAT, and engineer earnings dynamically without saving.
   */
  async calculateQuote(
    jobId: number | string,
    data: {
      parts: Array<{ description: string; cost_price: number; receipt_url?: string }>;
      delivery: Array<{ description?: string; cost_price: number; receipt_url?: string }>;
      labour: Array<{ description: string; hours: number; hourly_rate?: number }>;
    }
  ): Promise<ApiRepairQuoteCalculation> {
    const rawToken = getEngineerToken();
    const token = rawToken || undefined;
    const res = await apiClient<ApiRepairQuoteCalculation>(
      `/engineer/jobs/${jobId}/repair-quote/calculate`,
      {
        method: "POST",
        token,
        body: data,
      }
    );
    return res.data;
  },

  /**
   * Submit and send quote (version 1 or version 2) to customer.
   */
  async submitQuote(
    jobId: number | string,
    data: {
      version?: number;
      parts: Array<{ description: string; cost_price: number; receipt_url?: string }>;
      delivery: Array<{ description?: string; cost_price: number; receipt_url?: string }>;
      labour: Array<{ description: string; hours: number; hourly_rate?: number }>;
    }
  ): Promise<ApiRepairQuote> {
    const rawToken = getEngineerToken();
    const token = rawToken || undefined;
    const res = await apiClient<ApiRepairQuote>(
      `/engineer/jobs/${jobId}/repair-quote`,
      {
        method: "POST",
        token,
        body: data,
      }
    );
    return res.data;
  },

  /**
   * Upload receipt or supplier parts invoice photo.
   */
  async uploadReceipt(
    jobId: number | string,
    file: File
  ): Promise<{ url: string; path: string }> {
    const rawToken = getEngineerToken();
    const token = rawToken || undefined;
    const formData = new FormData();
    formData.append("file", file);

    const res = await apiClient<{ url: string; path: string }>(
      `/engineer/jobs/${jobId}/repair-quote/receipt`,
      {
        method: "POST",
        token,
        body: formData,
      }
    );
    return res.data;
  },

  /**
   * Book repair appointment date and time slot (Figma R2).
   */
  async bookRepair(
    jobId: number | string,
    data: {
      scheduled_date: string;
      time_slot: "morning" | "afternoon";
      notes?: string;
    }
  ): Promise<ApiRepairAppointment> {
    const rawToken = getEngineerToken();
    const token = rawToken || undefined;
    const res = await apiClient<ApiRepairAppointment>(
      `/engineer/jobs/${jobId}/repair/book`,
      {
        method: "POST",
        token,
        body: data,
      }
    );
    return res.data;
  },

  /**
   * Submit repair proof (video, photos, customer confirmation) for MCS check (Figma R3).
   */
  async submitProof(
    jobId: number | string,
    data: {
      customer_confirmed: boolean;
      engineer_notes?: string;
      video_url?: string;
      photos?: string[];
      video_file?: File;
      photo_files?: File[];
    }
  ): Promise<ApiRepairProof> {
    const rawToken = getEngineerToken();
    const token = rawToken || undefined;
    let body: any = data;

    if (data.video_file || (data.photo_files && data.photo_files.length > 0)) {
      const formData = new FormData();
      if (data.video_file) {
        formData.append("video_file", data.video_file);
      }
      formData.append("customer_confirmed", data.customer_confirmed ? "1" : "0");
      if (data.engineer_notes) formData.append("engineer_notes", data.engineer_notes);
      if (data.video_url) formData.append("video_url", data.video_url);
      if (data.photos) {
        data.photos.forEach((p, idx) => formData.append(`photos[${idx}]`, p));
      }
      if (data.photo_files) {
        data.photo_files.forEach((file) => formData.append("photo_files[]", file));
      }
      body = formData;
    }

    const res = await apiClient<ApiRepairProof>(
      `/engineer/jobs/${jobId}/repair/proof`,
      {
        method: "POST",
        token,
        body,
      }
    );
    return res.data;
  },

  // ==========================================
  // Public Guest Customer Endpoints (Figma C3 & C4)
  // ==========================================

  /**
   * Fetch public quote by secret token (no login required).
   */
  async getPublicQuote(token: string): Promise<ApiPublicQuoteDetail> {
    const res = await apiClient<ApiPublicQuoteDetail>(`/quotes/${token}`, {
      cache: "no-store",
    });
    return res.data;
  },

  /**
   * Accept quote and generate Stripe Checkout session (100% upfront).
   */
  async acceptPublicQuote(
    token: string,
    signedName: string
  ): Promise<{
    session_id: string;
    payment_url: string;
    amount: number;
    currency: string;
  }> {
    const res = await apiClient<any>(`/quotes/${token}/accept`, {
      method: "POST",
      body: { signed_name: signedName },
    });
    return res.data;
  },

  /**
   * Verify Stripe Checkout payment completion upon redirect.
   */
  async verifyPayment(
    token: string,
    sessionId?: string
  ): Promise<{
    quote_reference: string;
    invoice_reference: string;
    status: string;
    total_amount: number;
  }> {
    const res = await apiClient<any>(`/quotes/${token}/verify-payment`, {
      method: "POST",
      body: { session_id: sessionId },
    });
    return res.data;
  },

  /**
   * Decline quote with optional reason.
   */
  async declinePublicQuote(
    token: string,
    reason?: string
  ): Promise<{ quote_reference: string; status: string }> {
    const res = await apiClient<any>(`/quotes/${token}/decline`, {
      method: "POST",
      body: { reason },
    });
    return res.data;
  },

  /**
   * Fetch customer online invoice (Figma C4).
   */
  async getPublicInvoice(token: string): Promise<ApiPublicInvoiceDetail> {
    const res = await apiClient<ApiPublicInvoiceDetail>(`/quotes/${token}/invoice`, {
      cache: "no-store",
    });
    return res.data;
  },
};
