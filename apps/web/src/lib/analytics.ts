/**
 * @file src/lib/analytics.ts
 * @description Lightweight analytics & funnel tracking utility for MCS Network.
 * Pluggable with Google Analytics (gtag), Google Tag Manager (dataLayer), PostHog, or custom sinks.
 * Zero-crash: all calls are safely guarded against missing browser objects.
 */

declare global {
  interface Window {
    dataLayer?: unknown[];
    gtag?: (...args: unknown[]) => void;
  }
}

export interface AnalyticsEventProps {
  [key: string]: unknown;
}

/**
 * Universal event tracker.
 */
export function trackEvent(eventName: string, properties?: AnalyticsEventProps): void {
  if (typeof window === "undefined") return;

  try {
    // 1. Google Tag Manager dataLayer
    if (Array.isArray(window.dataLayer)) {
      window.dataLayer.push({
        event: eventName,
        ...properties,
        timestamp: new Date().toISOString(),
      });
    }

    // 2. Google Analytics gtag
    if (typeof window.gtag === "function") {
      window.gtag("event", eventName, properties);
    }

    // 3. Local development logger
    if (process.env.NODE_ENV === "development") {
      console.debug(`[Analytics] ${eventName}`, properties || {});
    }
  } catch {
    // Analytics failures must never interrupt user experience
  }
}

/**
 * Funnel tracking helper for the 6-step guest booking wizard.
 */
export function trackBookingStep(
  step: number,
  stepName: string,
  extra?: AnalyticsEventProps
): void {
  trackEvent("booking_step_viewed", {
    step_number: step,
    step_name: stepName,
    ...extra,
  });
}

/**
 * Pre-auth checkout redirect tracking.
 */
export function trackStripeCheckoutRedirect(
  bookingReference: string,
  servicesCount: number
): void {
  trackEvent("booking_stripe_checkout_redirect", {
    booking_reference: bookingReference,
    services_count: servicesCount,
  });
}

/**
 * Pre-auth confirmation tracking.
 */
export function trackBookingConfirmed(
  reference: string,
  services: readonly string[]
): void {
  trackEvent("booking_confirmed", {
    booking_reference: reference,
    services: services.join(", "),
    services_count: services.length,
  });
}
