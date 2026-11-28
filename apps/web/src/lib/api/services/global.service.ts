import { apiClient } from "../client";
import { logger } from "@/lib/logger";
import type { GlobalContentData } from "@/interface/global";

const isDev = process.env.NODE_ENV === "development";

export const globalService = {
  /**
   * Fetches global layout data (header branding, footer links, contacts).
   * In development, bypasses cache so changes appear on refresh.
   */
  async getGlobal(): Promise<GlobalContentData | null> {
    try {
      const res = await apiClient<GlobalContentData>("/content/global", {
        revalidate: isDev ? 0 : 300,
        cache: isDev ? "no-store" : undefined,
        tags: ["cms-global"],
      });
      return res.data ?? null;
    } catch (err) {
      logger.warn(
        "[globalService] Failed to load /content/global from backend, falling back to static constants:",
        err instanceof Error ? err.message : String(err)
      );
      return null;
    }
  },
};
