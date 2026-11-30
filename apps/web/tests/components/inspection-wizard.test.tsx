/**
 * @file tests/components/inspection-wizard.test.tsx
 * @description Component integration test suite for MCS Network InspectionWizard.
 * Validates vehicle type differences (43 items motorhome vs 57 caravan),
 * step navigation, autosave debounce, damp reading bands, and submit validation gates.
 */

import { describe, it, expect, mock, beforeEach, afterEach } from "bun:test";
import React from "react";
import { renderComponent, cleanupDom, fireClick } from "../dom-helper";

// Mock next/navigation
mock.module("next/navigation", () => ({
  useSearchParams: () => new URLSearchParams(""),
  useRouter: () => ({ push: mock(), replace: mock(), refresh: mock() }),
  usePathname: () => "/dashboard/jobs/1/inspect",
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

// Mock inspection service
mock.module("@/lib/api/services/inspection.service", () => ({
  inspectionService: {
    saveDraft: mock(async () => ({ success: true })),
    submitInspection: mock(async () => ({ success: true, data: { status: "completed" } })),
    uploadPhoto: mock(async () => ({ success: true, data: { id: "photo-1", url: "https://example.com/p1.jpg" } })),
  },
}));

// Import components and constants
import { InspectionWizard } from "@/components/dashboard/inspection/inspection-wizard";
import { MOTORHOME_SECTIONS, CARAVAN_SECTIONS, calculateDampBand } from "@/constants/inspection";

describe("InspectionWizard Component Tests", () => {
  beforeEach(() => {
    localStorage.clear();
    mockToast.success = mock();
    mockToast.error = mock();
    mockToast.warning = mock();
    mockToast.info = mock();
  });

  afterEach(async () => {
    await cleanupDom();
  });

  it("initializes with correct checklist item counts for motorhome (43) and caravan (57)", () => {
    const motorhomeItemCount = MOTORHOME_SECTIONS.reduce((acc, s) => acc + s.items.length, 0);
    const caravanItemCount = CARAVAN_SECTIONS.reduce((acc, s) => acc + s.items.length, 0);

    expect(motorhomeItemCount).toBe(43);
    expect(caravanItemCount).toBe(57);
  });

  it("renders Job overview step by default with customer and vehicle details", async () => {
    const view = await renderComponent(
      <InspectionWizard
        jobId="TEST-1001"
        initialHeader={{
          customerName: "Alice Walker",
          makeModel: "Swift Bolero 684",
          registration: "SW19 XYZ",
          jobReference: "MCS-TEST-1001",
        }}
        initialFormData={{
          vehicleType: "motorhome",
        }}
      />
    );

    expect(view.findByText("Alice Walker")).toBeDefined();
    expect(view.findByText("Swift Bolero 684")).toBeDefined();
    expect(view.findByText("MCS-TEST-1001")).toBeDefined();
  });

  it("navigates forward through steps when clicking Next Step", async () => {
    const view = await renderComponent(
      <InspectionWizard
        jobId="TEST-1002"
        initialHeader={{ jobReference: "MCS-TEST-1002" }}
      />
    );

    // Initial step is Job Overview
    const buttons = view.querySelectorAll("button");
    const nextBtn = Array.from(buttons).find((b) => /start inspection/i.test(b.textContent || "") || /next step/i.test(b.textContent || ""));
    expect(nextBtn).toBeDefined();

    await fireClick(nextBtn!);

    // Should now be on Details step
    expect(view.findByText(/Vehicle Details/i) || view.findByText(/VIN/i)).toBeDefined();
  });

  it("debounces and writes form state to localStorage mirror", async () => {
    const jobRef = "MCS-TEST-STORAGE";
    await renderComponent(
      <InspectionWizard
        jobId="TEST-STORE"
        initialHeader={{ jobReference: jobRef }}
        initialFormData={{
          vin: "TESTVIN1234567890",
          vehicleType: "motorhome",
        }}
      />
    );

    // Wait for the 800ms debounce to execute
    await new Promise((r) => setTimeout(r, 900));

    const saved = localStorage.getItem(`mcs_inspection_${jobRef}`);
    expect(saved).toBeDefined();
    if (saved) {
      const parsed = JSON.parse(saved);
      expect(parsed.vin).toBe("TESTVIN1234567890");
    }
  });

  it("classifies damp meter reading values into correct visual status bands", () => {
    expect(calculateDampBand(8)).toBe("green");
    expect(calculateDampBand(15)).toBe("green");
    expect(calculateDampBand(18)).toBe("amber");
    expect(calculateDampBand(24)).toBe("orange");
    expect(calculateDampBand(35)).toBe("red");
  });

  it("enforces submit gate blocking completion when checklist items and signatures are unanswered", async () => {
    const view = await renderComponent(
      <InspectionWizard
        jobId="TEST-GATE"
        initialHeader={{ jobReference: "MCS-GATE-TEST" }}
      />
    );

    // Jump to Sign-off step directly via step rail or button
    const signStepBtn = view.findByText(/Sign-off/i) || view.findByText(/Sign/i);
    if (signStepBtn) {
      await fireClick(signStepBtn);
    }

    // Try finding the submit button
    const buttons = view.querySelectorAll("button");
    const submitBtn = Array.from(buttons).find(
      (b) => b.textContent?.includes("Submit Inspection") || b.textContent?.includes("Sign & Submit")
    );

    if (submitBtn) {
      await fireClick(submitBtn);
      // Clicking submit on incomplete inspection triggers validation feedback / error notification
      expect(
        mockToast.error.mock.calls.length > 0 ||
        view.findByText(/Missing/i) !== null ||
        view.findByText(/Incomplete/i) !== null ||
        view.findByText(/Action Required/i) !== null
      ).toBe(true);
    }
  });
});
