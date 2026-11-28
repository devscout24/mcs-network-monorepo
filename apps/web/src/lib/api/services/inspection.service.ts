/**
 * @file src/lib/api/services/inspection.service.ts
 * @description API service repository for Mobile Engineer Digital Inspection forms,
 * checkpoints, partial autosave, damp survey, photo proof, and submit gate.
 * Follows INSPECTION_BUILD_SPEC.md §7.3.
 */

import { apiClient } from "../client";
import { getEngineerToken } from "@/lib/auth/cookies";

export interface InspectionApiResponse {
  id: number;
  job_id: number;
  status: "draft" | "submitted";
  form: {
    key: "motorhome" | "caravan";
    name: string;
    has_mileage: boolean;
    has_registration: boolean;
    has_tyres_torque: boolean;
    red_banner?: string | null;
    footer_text: string;
    technician_notice: string;
    finalisation_disclaimer: string;
    fire_safety_disclaimer: string;
    damp_please_note: string;
    sections: Array<{
      key: string;
      name: string;
      note?: string | null;
      items: Array<{
        id: number;
        label: string;
        response_type: "pf_nar" | "yes_no";
      }>;
    }>;
    damp_bands: Array<{
      key: string;
      range: string;
      guidance: string;
    }>;
    views: string[];
    icons: Record<string, string>;
    test_readings: Record<string, string>;
    safety_dates: Record<string, string>;
    handover_checks: string[];
    tyre_columns: string[];
    tyre_rows: Record<string, string>;
  };
  header: {
    customer_name?: string | null;
    customer_address?: string | null;
    appointment_date?: string | null;
    appointment_time_slot?: string | null;
    make_model?: string | null;
    vin?: string | null;
    mileage?: string | null;
    registration?: string | null;
    job_reference?: string | null;
    service_title?: string | null;
  };
  responses: Array<{
    id: number;
    inspection_item_id: number;
    section: string;
    item_name: string;
    status: string;
    notes?: string | null;
    photo_url?: string | null;
  }>;
  eicr?: string | null;
  observations: Array<{ text: string; repaired: boolean }>;
  handover_checks: Record<string, boolean | string>;
  test_readings: Record<string, string>;
  safety_dates: Record<string, string>;
  tyres: Record<string, string | boolean>;
  tyre_not_fitted?: Record<string | number, boolean>;
  torque: Record<string, string>;
  damp: {
    comments?: string | null;
    meter_conditions: Record<string, string>;
    readings: Record<
      string,
      Array<{
        id: number;
        x: number;
        y: number;
        value: number;
        band: string;
      }>
    >;
    icons: Record<
      string,
      Array<{
        id: number;
        type: string;
        x: number;
        y: number;
        rotation: number;
        scale: number;
      }>
    >;
  };
  media: Array<{
    id: number;
    media_type: "photo" | "video";
    url: string;
    caption?: string | null;
    duration_seconds?: number | null;
  }>;
  signatures: {
    engineer?: { url: string; signed_by_name?: string; signed_at?: string } | null;
    customer?: { url: string; signed_by_name?: string; signed_at?: string } | null;
    mcs?: { url: string; signed_by_name?: string; signed_at?: string } | null;
  };
  bypass_validation?: boolean;
}

export interface AutosaveResponse {
  saved_at: string;
}

export interface SubmitGateErrorGroup {
  label: string;
  count: number;
  step: string;
  section?: string;
}

export interface SubmitInspectionResult {
  inspection_id: number;
  job_id: number;
  status: string;
  review_token?: string;
}

export const inspectionService = {
  /**
   * GET /api/engineer/jobs/{id}/inspection
   * Fetches full inspection payload for a job.
   */
  async getInspection(jobId: string | number): Promise<InspectionApiResponse> {
    const res = await apiClient<InspectionApiResponse>(`/engineer/jobs/${jobId}/inspection`, {
      cache: "no-store",
    });
    return res.data;
  },

  /**
   * PATCH /api/engineer/jobs/{id}/inspection
   * Debounced autosave (~800ms) for partial form updates.
   */
  async autosave(
    jobId: string | number,
    partialData: Record<string, unknown>
  ): Promise<AutosaveResponse> {
    const res = await apiClient<AutosaveResponse>(`/engineer/jobs/${jobId}/inspection`, {
      method: "PATCH",
      body: partialData,
    });
    return res.data;
  },

  /**
   * POST /api/engineer/jobs/{id}/inspection/checklist
   * Bulk upserts checklist item responses.
   */
  async saveChecklist(
    jobId: string | number,
    items: Array<{
      inspection_item_id?: number;
      id?: number;
      status: string;
      notes?: string;
    }>
  ): Promise<{ message?: string }> {
    const res = await apiClient<{ message?: string }>(
      `/engineer/jobs/${jobId}/inspection/checklist`,
      {
        method: "POST",
        body: { items },
      }
    );
    return res.data;
  },

  /**
   * POST /api/engineer/jobs/{id}/inspection/checklist/{itemId}/photo
   * Uploads failure photo proof for a specific checklist checkpoint.
   */
  async uploadItemPhoto(
    jobId: string | number,
    itemId: string | number,
    file: File
  ): Promise<{ photo_url: string; photo_path: string }> {
    const formData = new FormData();
    formData.append("photo", file);

    const res = await apiClient<{ photo_url: string; photo_path: string }>(
      `/engineer/jobs/${jobId}/inspection/checklist/${itemId}/photo`,
      {
        method: "POST",
        body: formData,
      }
    );
    return res.data;
  },

  /**
   * PUT /api/engineer/jobs/{id}/inspection/damp/{view}
   * Wholesale replacement of readings and icons for a single damp drawing view.
   */
  async saveDampView(
    jobId: string | number,
    view: string,
    payload: {
      readings: Array<{ x: number; y: number; value: number }>;
      icons: Array<{
        type: string;
        x: number;
        y: number;
        rotation?: number;
        scale?: number;
      }>;
    }
  ): Promise<{ message?: string }> {
    const res = await apiClient<{ message?: string }>(
      `/engineer/jobs/${jobId}/inspection/damp/${encodeURIComponent(view)}`,
      {
        method: "PUT",
        body: payload,
      }
    );
    return res.data;
  },

  /**
   * POST /api/engineer/jobs/{id}/inspection/media
   * Uploads proof photo or video file.
   */
  async uploadMedia(
    jobId: string | number,
    file: File,
    caption?: string
  ): Promise<{
    id: number;
    media_type: "photo" | "video";
    url: string;
    caption?: string;
  }> {
    const CHUNK_THRESHOLD = 5 * 1024 * 1024; // files above 5 MB are chunked
    const CHUNK_SIZE = 5 * 1024 * 1024; // 5 MB chunks
    const MAX_FILE_SIZE = 2 * 1024 * 1024 * 1024; // 2 GB
    const UPLOAD_TIMEOUT = 120000; // 2 minutes per request (slow mobile data)
    const MAX_RETRIES = 4;

    if (file.size > MAX_FILE_SIZE) {
      throw new Error("This file is larger than 2 GB. Please upload a shorter video.");
    }

    if (file.size <= CHUNK_THRESHOLD) {
      const formData = new FormData();
      formData.append("file", file);
      if (caption) {
        formData.append("caption", caption);
      }

      const res = await apiClient<{
        id: number;
        media_type: "photo" | "video";
        url: string;
        caption?: string;
      }>(`/engineer/jobs/${jobId}/inspection/media`, {
        method: "POST",
        body: formData,
        timeout: UPLOAD_TIMEOUT,
      });
      return res.data;
    }

    const totalChunks = Math.ceil(file.size / CHUNK_SIZE);
    const uploadId = `vid_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
    let lastResult: {
      completed?: boolean;
      id: number;
      media_type: "photo" | "video";
      url: string;
      caption?: string;
    } | null = null;

    for (let i = 0; i < totalChunks; i++) {
      const start = i * CHUNK_SIZE;
      const end = Math.min(file.size, start + CHUNK_SIZE);
      const chunkBlob = file.slice(start, end);

      const formData = new FormData();
      formData.append("chunk", chunkBlob, file.name);
      formData.append("upload_id", uploadId);
      formData.append("chunk_index", String(i));
      formData.append("total_chunks", String(totalChunks));
      formData.append("filename", file.name);
      if (file.type) formData.append("mime_type", file.type);
      if (caption) formData.append("caption", caption);

      // Retry each chunk with backoff (network blips / temporary 429 / 5xx)
      let attempt = 0;
      for (;;) {
        try {
          const res = await apiClient<{
            completed?: boolean;
            id: number;
            media_type: "photo" | "video";
            url: string;
            caption?: string;
          }>(`/engineer/jobs/${jobId}/inspection/media/chunk`, {
            method: "POST",
            body: formData,
            timeout: UPLOAD_TIMEOUT,
          });
          lastResult = res.data;
          break;
        } catch (err: unknown) {
          const status = (err as { status?: number })?.status;
          const retryable = !status || status === 429 || status >= 500;
          if (!retryable || attempt >= MAX_RETRIES) throw err;
          attempt++;
          await new Promise((r) => setTimeout(r, 1500 * attempt));
        }
      }
    }

    if (!lastResult || !lastResult.id) {
      throw new Error("Chunked video upload did not complete.");
    }

    return {
      id: lastResult.id,
      media_type: lastResult.media_type,
      url: lastResult.url,
      caption: lastResult.caption,
    };
  },

  /**
   * DELETE /api/engineer/jobs/{id}/inspection/media/{mediaId}
   */
  async deleteMedia(jobId: string | number, mediaId: string | number): Promise<{ message?: string }> {
    const res = await apiClient<{ message?: string }>(
      `/engineer/jobs/${jobId}/inspection/media/${mediaId}`,
      {
        method: "DELETE",
      }
    );
    return res.data;
  },

  /**
   * POST /api/engineer/jobs/{id}/inspection/signature
   * Uploads engineer or customer base64 signature drawing.
   */
  async saveSignature(
    jobId: string | number,
    role: "engineer" | "customer" | "mcs",
    signatureBase64: string,
    signedByName?: string
  ): Promise<{ role: string; url: string; signed_at?: string }> {
    const res = await apiClient<{ role: string; url: string; signed_at?: string }>(
      `/engineer/jobs/${jobId}/inspection/signature`,
      {
        method: "POST",
        body: {
          role,
          signature: signatureBase64,
          signed_by_name: signedByName,
        },
      }
    );
    return res.data;
  },

  /**
   * POST /api/engineer/jobs/{id}/inspection/submit
   * Validates 10-rule submit gate and completes job.
   */
  async submitInspection(jobId: string | number): Promise<SubmitInspectionResult> {
    const res = await apiClient<SubmitInspectionResult>(
      `/engineer/jobs/${jobId}/inspection/submit`,
      {
        method: "POST",
      }
    );
    return res.data;
  },

  /**
   * GET /api/engineer/jobs/{id}/inspection/pdf
   * Download the official 4-sheet PDF report and trigger browser download.
   */
  async downloadInspectionPdf(jobId: string | number, filename?: string): Promise<void> {
    const baseUrl =
      typeof window === "undefined"
        ? process.env.API_INTERNAL_URL || process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api"
        : process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api";
    const cleanBase = baseUrl.replace(/\/+$/, "");
    const url = `${cleanBase}/engineer/jobs/${jobId}/inspection/pdf`;
    const token = typeof window !== "undefined" ? getEngineerToken() : null;

    const response = await fetch(url, {
      method: "GET",
      headers: {
        Accept: "application/pdf, application/json",
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
    });

    if (!response.ok) {
      let errorMsg = "Failed to download inspection PDF";
      try {
        const errorData = await response.json();
        if (errorData?.message) errorMsg = errorData.message;
      } catch {
        // default fallback
      }
      throw new Error(errorMsg);
    }

    const blob = await response.blob();
    const downloadUrl = window.URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = downloadUrl;
    link.download = filename || `MCS_Inspection_Report_${jobId}.pdf`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    window.URL.revokeObjectURL(downloadUrl);
  },
};
