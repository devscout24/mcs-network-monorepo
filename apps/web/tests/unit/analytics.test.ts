/**
 * @file tests/unit/analytics.test.ts
 * @description Unit tests for MCS Network analytics & funnel tracking utilities.
 */

import { describe, it, expect, beforeEach, afterEach } from "bun:test";
import {
  trackEvent,
  trackBookingStep,
  trackStripeCheckoutRedirect,
  trackBookingConfirmed,
} from "@/lib/analytics";

describe("Analytics Module", () => {
  beforeEach(() => {
    (globalThis as any).window = {
      dataLayer: [],
      gtag: (event: string, action: string, params: Record<string, unknown>) => {
        (window as any)._lastGtagCall = { event, action, params };
      },
    };
  });

  afterEach(() => {
    delete (globalThis as any).window;
  });

  it("pushes custom event into window.dataLayer", () => {
    trackEvent("custom_test_event", { key: "value123" });

    const dataLayer = (window as any).dataLayer;
    expect(dataLayer.length).toBe(1);
    expect(dataLayer[0].event).toBe("custom_test_event");
    expect(dataLayer[0].key).toBe("value123");
  });

  it("tracks booking step progression accurately", () => {
    trackBookingStep(3, "Select Schedule", { postcode: "BS1 4PB" });

    const dataLayer = (window as any).dataLayer;
    expect(dataLayer.length).toBe(1);
    expect(dataLayer[0].event).toBe("booking_step_viewed");
    expect(dataLayer[0].step_number).toBe(3);
    expect(dataLayer[0].step_name).toBe("Select Schedule");
    expect(dataLayer[0].postcode).toBe("BS1 4PB");
  });

  it("tracks Stripe checkout redirect events", () => {
    trackStripeCheckoutRedirect("MCS-2026-X99", 2);

    const dataLayer = (window as any).dataLayer;
    expect(dataLayer.length).toBe(1);
    expect(dataLayer[0].event).toBe("booking_stripe_checkout_redirect");
    expect(dataLayer[0].booking_reference).toBe("MCS-2026-X99");
    expect(dataLayer[0].services_count).toBe(2);
  });

  it("tracks booking confirmation with services summary", () => {
    trackBookingConfirmed("MCS-CONF-777", ["habitation", "damp"]);

    const dataLayer = (window as any).dataLayer;
    expect(dataLayer.length).toBe(1);
    expect(dataLayer[0].event).toBe("booking_confirmed");
    expect(dataLayer[0].booking_reference).toBe("MCS-CONF-777");
    expect(dataLayer[0].services).toBe("habitation, damp");
    expect(dataLayer[0].services_count).toBe(2);
  });

  it("does not throw when window or dataLayer is undefined (zero-crash guarantee)", () => {
    delete (globalThis as any).window;

    expect(() => {
      trackEvent("safe_event");
      trackBookingStep(1, "Service Selection");
      trackStripeCheckoutRedirect("REF", 1);
      trackBookingConfirmed("REF", []);
    }).not.toThrow();
  });
});
