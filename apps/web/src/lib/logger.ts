/**
 * @file src/lib/logger.ts
 * @description Production-safe logging wrapper for MCS Network frontend.
 * Silences verbose debug/warn logs in production, protects sensitive credentials,
 * and seamlessly forwards error telemetry and fallback breadcrumbs to Sentry when available.
 */

const isDev = process.env.NODE_ENV === "development";

interface SentryClient {
  captureException: (error: unknown, context?: unknown) => void;
  captureMessage: (message: string, level?: string) => void;
  addBreadcrumb: (breadcrumb: {
    category?: string;
    message?: string;
    level?: "fatal" | "critical" | "error" | "warning" | "log" | "info" | "debug";
    data?: Record<string, unknown>;
  }) => void;
}

// Helper to safely reach Sentry without crashing if SDK is unbundled
function getSentry(): SentryClient | null {
  if (typeof window !== "undefined") {
    const win = window as unknown as { Sentry?: SentryClient };
    return win.Sentry ?? null;
  }
  return null;
}

export const logger = {
  debug(...args: unknown[]): void {
    if (isDev) {
      console.debug("[MCS Debug]", ...args);
    }
  },

  info(...args: unknown[]): void {
    if (isDev) {
      console.info("[MCS Info]", ...args);
    }
  },

  warn(message: string, context?: unknown): void {
    if (isDev) {
      console.warn("[MCS Warn]", message, context);
    } else {
      // In production, record a low-noise breadcrumb so fallback activations leave an audit trail
      const sentry = getSentry();
      if (sentry?.addBreadcrumb) {
        sentry.addBreadcrumb({
          category: "fallback",
          message,
          level: "warning",
          data: context && typeof context === "object" ? (context as Record<string, unknown>) : undefined,
        });
      }
    }
  },

  error(message: string, error?: unknown): void {
    if (isDev) {
      console.error("[MCS Error]", message, error);
    } else {
      // In production, keep log messages concise and scrubbed without raw memory structures
      const errDetails =
        error instanceof Error
          ? error.message
          : typeof error === "string"
          ? error
          : "";
      console.error(`[MCS Error] ${message}${errDetails ? `: ${errDetails}` : ""}`);

      // Forward to Sentry if available
      const sentry = getSentry();
      if (sentry) {
        if (error instanceof Error) {
          sentry.captureException(error);
        } else {
          sentry.captureMessage(`[MCS Error] ${message}${errDetails ? `: ${errDetails}` : ""}`, "error");
        }
      }
    }
  },
};
