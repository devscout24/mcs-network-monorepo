/**
 * @file src/interface/repair-quote.ts
 * @description TypeScript interface definitions for the complete Repair Quotation Flow.
 * Matches Laravel backend contracts across Engineer Dashboard, Public Guest Customer, and Admin sign-off.
 */

export interface RepairPartLine {
  id: string;
  description: string;
  cost: number; // Trade cost before VAT
  cost_price?: number;
  sell_price?: number;
  receipt_url?: string;
  receiptAdded?: boolean;
}

export type RepairPartItem = RepairPartLine;

export interface RepairLabourLine {
  id: string;
  description: string;
  hours: number; // In quarter-hours (e.g. 1.5)
  hourly_rate?: number;
  sell_price?: number;
}

export type RepairLabourItem = RepairLabourLine;

export interface RepairDeliveryLine {
  id?: string | number;
  description: string;
  cost: number; // Cost before VAT
  cost_price?: number;
  sell_price?: number;
  receipt_url?: string;
}

export type RepairDeliveryItem = RepairDeliveryLine;

export interface ApiRepairQuoteItem {
  id: number;
  type: "part" | "delivery" | "labour";
  description: string;
  cost_price?: number | null;
  markup_percentage?: number | null;
  sell_price: number;
  hours?: number | null;
  hourly_rate?: number | null;
  total_price: number;
  receipt_url?: string | null;
  sort_order?: number;
}

export interface ApiRepairQuote {
  id: number;
  job_id: number;
  version: number;
  quote_reference: string;
  token: string;
  status: "draft" | "sent" | "declined" | "paid" | "expired";
  customer_declined_reason?: string | null;
  parts_subtotal: number;
  parts_customer_subtotal: number;
  delivery_subtotal: number;
  labour_subtotal: number;
  subtotal: number;
  vat_amount: number;
  total_amount: number;
  engineer_earnings: number;
  valid_until?: string | null;
  sent_at?: string | null;
  declined_at?: string | null;
  accepted_at?: string | null;
  signed_name?: string | null;
  invoice_reference?: string | null;
  items?: ApiRepairQuoteItem[];
}

export interface ApiRepairQuoteCalculation {
  parts_trade_subtotal: number;
  parts_customer_subtotal: number;
  delivery_subtotal: number;
  labour_subtotal: number;
  total_hours: number;
  subtotal: number;
  vat_amount: number;
  total_amount: number;
  parts_share: number;
  labour_share: number;
  engineer_earnings: number;
  items: ApiRepairQuoteItem[];
}

export interface ApiRepairAppointment {
  id: number;
  job_id: number;
  repair_quote_id?: number | null;
  scheduled_date: string;
  time_slot: "morning" | "afternoon";
  status: "scheduled" | "completed" | "rescheduled";
  notes?: string | null;
}

export interface ApiRepairProof {
  id: number;
  job_id: number;
  video_url?: string | null;
  photos?: string[];
  customer_confirmed: boolean;
  engineer_notes?: string | null;
  admin_notes?: string | null;
  signed_off_at?: string | null;
}

export interface ApiPublicQuoteDetail {
  quote_reference: string;
  version: number;
  status: "sent" | "declined" | "paid" | "expired";
  is_expired: boolean;
  valid_until?: string | null;
  customer: {
    name: string;
    email: string;
    postcode: string;
  };
  engineer: {
    name: string;
    id: number;
  };
  vehicle: {
    make?: string;
    model?: string;
    year?: string | number;
    registration_number?: string;
    type?: string;
  };
  financials: {
    parts_subtotal: number;
    delivery_subtotal: number;
    labour_subtotal: number;
    subtotal: number;
    vat_amount: number;
    total_amount: number;
  };
  items: Array<{
    id: number;
    type: "part" | "delivery" | "labour";
    description: string;
    sell_price: number;
    hours?: number | null;
    hourly_rate?: number | null;
    total_price: number;
  }>;
  customer_declined_reason?: string | null;
  signed_name?: string | null;
  accepted_at?: string | null;
}

export interface ApiPublicInvoiceDetail {
  invoice_reference: string;
  quote_reference: string;
  status: string;
  paid_at?: string | null;
  customer: {
    name: string;
    email: string;
    address: string;
    postcode: string;
  };
  engineer: {
    name: string;
  };
  vehicle: {
    make?: string;
    model?: string;
    registration_number?: string;
  };
  financials: {
    subtotal: number;
    vat_amount: number;
    total_amount: number;
  };
  items: Array<{
    description: string;
    type: string;
    total_price: number;
    hours?: number | null;
  }>;
}

export interface RepairQuoteCalculations {
  partsCost: number;
  partsSell: number;
  partsMarkup: number;
  deliveryCost: number;
  labourHours: number;
  labourTotal: number;
  vatAmount: number;
  quoteTotal: number;
  calloutCharge: number;
  calloutCredit: number;
  amountDue: number;
  engineerPartsShare: number;
  engineerLabourShare: number;
  engineerTotalEarnings: number;
  supplierVat: number;
  mcsPlatformKeeps: number;
}

export type RepairQuoteTotals = RepairQuoteCalculations;

export interface RepairQuoteBooking {
  mode: "same" | "later";
  date: string;
  assignedEngineer: string;
  notes?: string;
  confirmedAt?: string;
}

export interface RepairProofData {
  videoUploaded: boolean;
  videoFileName?: string;
  photosCount: number;
  customerConfirmed: boolean;
  notes?: string;
  submittedAt?: string;
}

export type RepairQuoteStatus =
  | "Draft"
  | "Sent"
  | "Viewed"
  | "Accepted"
  | "Paid"
  | "Declined"
  | "Booked"
  | "Underway"
  | "Awaiting_MCS_Check"
  | "Completed";

export interface RepairQuoteFullState {
  jobReference: string;
  vehicleName: string;
  customerName: string;
  customerEmail: string;
  customerPhone: string;
  postcode: string;
  faultDescription: string;
  calloutPaid: boolean;
  calloutPaidAt?: string;
  version: number;
  source: "callout" | "inspection";
  assignedEngineer: string;
  parts: RepairPartLine[];
  delivery: RepairDeliveryLine[];
  labour: RepairLabourLine[];
  quoteSent: boolean;
  quoteSentAt?: string;
  quoteViewed?: boolean;
  status: RepairQuoteStatus;
  termsAccepted: boolean;
  signedName: string;
  quotePaid: boolean;
  quotePaidAt?: string;
  declinedReason?: string;
  booking: RepairQuoteBooking;
  proof: RepairProofData;
  approvedByMcs?: boolean;
}
