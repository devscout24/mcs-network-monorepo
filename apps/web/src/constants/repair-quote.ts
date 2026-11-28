/**
 * @file src/constants/repair-quote.ts
 * @description Constant presets, initial demo data, and copy for Figma Flow 3: Repair Quote.
 */

import type { RepairQuoteFullState } from "@/interface/repair-quote";

export const INITIAL_REPAIR_QUOTE_STATE: RepairQuoteFullState = {
  // Screen 01 & 02: Customer Request
  jobReference: "MCS-20487",
  vehicleName: "Swift Bolero 684",
  customerName: "Sarah Johnson",
  customerEmail: "sarah.johnson@example.co.uk",
  customerPhone: "07700 900123",
  postcode: "BD1 1AA",
  faultDescription:
    "The water pump runs continuously when turned on, but there is no pressure at the kitchen tap and water is leaking near the filter housing.",
  calloutPaid: true,
  calloutPaidAt: "2026-10-18T10:30:00Z",

  // Screen 03: Engineer Quote Builder
  version: 1,
  source: "callout",
  assignedEngineer: "Tom Mitchell",
  parts: [
    {
      id: "part-1",
      description: "Whale Watermaster pump EP1612 (12V high flow)",
      cost: 52.0,
      receiptAdded: true,
    },
    {
      id: "part-2",
      description: "Replacement inline non-return valve & silicone hose clip set",
      cost: 16.0,
      receiptAdded: false,
    },
  ],
  delivery: [
    {
      description: "Next day courier delivery (Whale parts supplier)",
      cost: 8.5,
    },
  ],
  labour: [
    {
      id: "labour-1",
      description: "De-pressurise system, remove failed pump assembly and test wiring",
      hours: 0.75,
    },
    {
      id: "labour-2",
      description: "Fit new Whale EP1612, install new non-return valve, pressure test joints",
      hours: 1.0,
    },
  ],
  quoteSent: false,
  status: "Draft",

  // Screen 05: Customer Acceptance
  termsAccepted: true,
  signedName: "Sarah Johnson",
  quotePaid: false,

  // Screen 08: Booking
  booking: {
    mode: "later",
    date: "2026-10-22",
    assignedEngineer: "Tom Mitchell",
    notes: "Customer confirmed motorhome will be parked on front driveway. Key available in keybox.",
  },

  // Screen 09: Proof & Completion
  proof: {
    videoUploaded: true,
    videoFileName: "repair-water-pump-flow-test.mp4",
    photosCount: 3,
    customerConfirmed: true,
    notes: "Pump replaced and fully tested. Ran taps for 5 minutes with zero leak at joints.",
  },
  approvedByMcs: false,
};
