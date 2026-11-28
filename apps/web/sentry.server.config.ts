/**
 * @file sentry.server.config.ts
 * @description Sentry server-side configuration for MCS Network Next.js frontend.
 */

const SENTRY_DSN = process.env.SENTRY_DSN || process.env.NEXT_PUBLIC_SENTRY_DSN;
const isProd = process.env.NODE_ENV === "production";

export function initServerSentry(): void {
  if (!isProd || !SENTRY_DSN) {
    return;
  }

  try {
    // eslint-disable-next-line @typescript-eslint/no-require-imports
    const Sentry = require("@sentry/nextjs");
    if (Sentry?.init) {
      Sentry.init({
        dsn: SENTRY_DSN,
        tracesSampleRate: 0.1,
        environment: process.env.NODE_ENV,
      });
    }
  } catch {
    // Sentry SDK optional — gracefully inactive
  }
}

initServerSentry();
