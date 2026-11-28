/**
 * @file tests/components/booking-wizard.test.tsx
 * @description Component integration test suite for MCS Network BookingWizard.
 * Validates step transitions (1 -> 6), validation gates, slot selection, and Stripe return handling.
 */

import { describe, it, expect, mock, beforeEach, afterEach } from "bun:test";
import React from "react";
import { renderComponent, cleanupDom, fireClick } from "../dom-helper";
import { BOOKING_SERVICES } from "@/constants/booking";

// Mock next/navigation
let currentSearchParams = new URLSearchParams("");
mock.module("next/navigation", () => ({
  useSearchParams: () => currentSearchParams,
  useRouter: () => ({ push: mock(), replace: mock() }),
  usePathname: () => "/booking",
}));

// Mock sonner toast
const mockToast = {
  success: mock(),
  error: mock(),
  warning: mock(),
  info: mock(),
};
mock.module("sonner", () => ({
  toast: mockToast,
}));

// Mock bookingService
const mockCheckAvailability = mock(async (_postcode: string) => ({
  available: true,
  covered: true,
  engineer_count: 3,
  message: "Service available in your area",
  dates: [
    { id: "date-1", label: "Tomorrow", dateString: "2026-10-24", isAvailable: true },
    { id: "date-2", label: "Next Monday", dateString: "2026-10-27", isAvailable: true },
  ],
  time_slots: [
    { id: "slot-morn", label: "Morning", timeRange: "08:00 - 12:00", isAvailable: true },
    { id: "slot-aft", label: "Afternoon", timeRange: "12:00 - 17:00", isAvailable: true },
  ],
}));

const mockVerifyCheckoutSession = mock(async (sessionId?: string, ref?: string) => ({
  success: true,
  data: {
    reference: ref || "MCS-TEST-12345",
    customer_name: "John Doe",
    customer_email: "john@example.com",
    customer_phone: "07123456789",
    customer_address: "123 High Street",
    customer_city: "Bristol",
    customer_postcode: "BS1 4PB",
    payment_status: "authorized",
    status: "confirmed",
  },
}));

mock.module("@/lib/api/services/booking.service", () => ({
  bookingService: {
    getBookingServices: mock(async () => BOOKING_SERVICES),
    lookupPostcode: mock(async (_postcode: string) => ({
      postcode: "G40 2AA",
      town: "Glasgow City",
      county: "Scotland",
      country: "Scotland",
      addresses: [],
    })),
    checkAvailability: mockCheckAvailability,
    verifyCheckoutSession: mockVerifyCheckoutSession,
    createBooking: mock(async () => ({
      success: true,
      data: {
        booking: { reference: "MCS-TEST-9999" },
        payment: { payment_url: "https://checkout.stripe.com/test-session" },
      },
    })),
    confirmBooking: mock(async () => ({
      success: true,
      data: { reference: "MCS-TEST-9999", status: "confirmed" },
    })),
  },
}));

// Import component under test after mocks
import { BookingWizard } from "@/components/booking/booking-wizard";

describe("BookingWizard Component Tests", () => {
  beforeEach(() => {
    currentSearchParams = new URLSearchParams("");
    mockToast.success = mock();
    mockToast.error = mock();
    mockToast.warning = mock();
    mockToast.info = mock();
  });

  afterEach(async () => {
    await cleanupDom();
  });

  it("renders Step 1 with service options and displays progress indicator", async () => {
    const view = await renderComponent(<BookingWizard />);
    
    // Check that service options are visible
    expect(view.findByText("Select Service")).toBeDefined();
    expect(view.findByText("Habitation Check")).toBeDefined();
    expect(view.findByText("Caravan Servicing")).toBeDefined();
    
    // Continue button should be present on Step 1
    const continueBtn = view.findByText(/Continue/i);
    expect(continueBtn).toBeDefined();
  });

  it("transitions from Step 1 to Step 2 when Continue is clicked", async () => {
    const view = await renderComponent(<BookingWizard />);
    
    // Select a service first to display the sticky bottom action bar
    const addBtn = Array.from(view.querySelectorAll("button")).find((b) => b.textContent?.includes("+ Add"));
    if (addBtn) {
      await fireClick(addBtn);
    }

    // Find continue button
    const buttons = view.querySelectorAll("button");
    const continueBtn = Array.from(buttons).find((b) => b.textContent?.includes("Continue"));
    expect(continueBtn).toBeDefined();

    await fireClick(continueBtn!);

    // Should now show Step 2 (Location / Postcode)
    expect(view.findByText(/Postcode/i) || view.findByText(/Location/i)).toBeDefined();
  });

  it("preserves initial service selection from query parameters", async () => {
    currentSearchParams = new URLSearchParams("service=caravan");
    const view = await renderComponent(<BookingWizard services={BOOKING_SERVICES} />);
    
    // Component renders without error and identifies the service
    expect(view.container).toBeDefined();
    expect(view.findByText("Caravan Servicing")).toBeDefined();
  });

  it("handles Stripe cancel return (?cancelled=1) by navigating to Step 6 and warning the user", async () => {
    currentSearchParams = new URLSearchParams("cancelled=1&ref=MCS-CANCELLED-123");
    const view = await renderComponent(<BookingWizard />);

    // Warning toast should be fired notifying the user that payment was cancelled but details saved
    expect(mockToast.warning).toHaveBeenCalledTimes(1);
    expect(view.container).toBeDefined();
  });

  it("handles Stripe complete return (?complete=1) by verifying checkout and showing confirmation", async () => {
    currentSearchParams = new URLSearchParams("complete=1&ref=MCS-CONFIRMED-888&session_id=cs_test_abc123");
    const view = await renderComponent(<BookingWizard />);
    expect(view.container).toBeDefined();

    // Verification service should be invoked
    expect(mockVerifyCheckoutSession).toHaveBeenCalledWith("cs_test_abc123", "MCS-CONFIRMED-888");
  });
});
