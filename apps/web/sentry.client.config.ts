/**
 * @file sentry.client.config.ts
 * @description Sentry client-side configuration for MCS Network Next.js frontend.
 * Provides client-side error tracking and session diagnostics with graceful fallback.
 */

// Global definition for optional Sentry browser SDK
declare global {
  interface Window {
    Sentry?: {
      captureException: (error: unknown, context?: unknown) => void;
      captureMessage: (message: string, level?: string) => void;
      addBreadcrumb: (breadcrumb: {
        category?: string;
        message?: string;
        level?: "fatal" | "critical" | "error" | "warning" | "log" | "info" | "debug";
        data?: Record<string, unknown>;
      }) => void;
    };
  }
}

const SENTRY_DSN = process.env.NEXT_PUBLIC_SENTRY_DSN;
const isProd = process.env.NODE_ENV === "production";

export function initClientSentry(): void {
  if (!isProd || !SENTRY_DSN || typeof window === "undefined") {
    return;
  }

  // Dynamic import allows tree-shaking and zero startup crashes if @sentry/nextjs is not installed
  try {
    // eslint-disable-next-line @typescript-eslint/no-require-imports
    const Sentry = require("@sentry/nextjs");
    if (Sentry?.init) {
      Sentry.init({
        dsn: SENTRY_DSN,
        tracesSampleRate: 0.1,
        replaysOnErrorSampleRate: 0.5,
        environment: process.env.NODE_ENV,
        ignoreErrors: [
          "ChunkLoadError",
          "ResizeObserver loop limit exceeded",
          "ResizeObserver loop completed with undelivered notifications",
        ],
      });
    }
  } catch {
    // Sentry SDK optional — gracefully inactive
  }
}

if (typeof window !== "undefined") {
  initClientSentry();
}
