/**
 * @file src/interface/dashboard.ts
 * @description Type definitions for the MCS Network Engineer Dashboard.
 */

/**
 * Engineer profile information, verified qualifications, and performance metrics.
 */
export interface EngineerProfile {
  name: string;
  initials: string;
  email: string;
  phone: string;
  serviceArea: string;
  rating: number;
  completedJobsCount: number;
  acceptanceRate: number;
  onTimeRate: number;
  qualifications: readonly string[];
  isAvailable: boolean;
  avatarUrl?: string;
  /** Short engineer bio displayed on profile and shown to customers who book through QR code. */
  bio?: string;
}

/**
 * Stat / KPI metric card displayed on the dashboard home.
 */
export interface DashboardMetric {
  id: string;
  label: string;
  value: string | number;
  iconType: "jobs" | "earnings" | "completed" | "rating";
}

/**
 * Metric card displayed in the Engineer Dashboard Earnings tab.
 */
export interface EarningsMetric {
  id: string;
  label: string;
  value: string;
  iconType: "week" | "month" | "lifetime";
}

/**
 * Checklist item for engineer inspection.
 */
export interface JobChecklistItem {
  id: string | number;
  label: string;
  completed: boolean;
  status?: "pass" | "fail" | "advisory" | "na" | "rectified" | "yes" | "no" | "pending" | string;
  notes?: string | null;
  photo_url?: string | null;
}

/**
 * Customer review left on a completed job.
 */
export interface JobCustomerReview {
  rating: number;
  quote: string;
  reviewerName: string;
  reviewDate: string;
}

export type RepairJobPhase =
  | "none"
  | "quote_draft"
  | "quote_sent"
  | "quote_declined"
  | "quote_paid"
  | "repair_booked"
  | "awaiting_mcs_signoff"
  | "signed_off";

/**
 * Job appointment record in the engineer's queue.
 */
export interface EngineerJob {
  id: string;
  referenceCode: string;
  serviceTitle: string;
  customerName: string;
  customerPhone: string;
  customerInitials?: string;
  address: string;
  dateTime: string;
  scheduledDate?: string;
  timeSlot: string;
  price: number;
  status: "new" | "accepted" | "in_progress" | "completed" | "declined" | "quote_sent" | "quote_declined" | "quote_paid" | "repair_booked" | "awaiting_mcs_signoff" | string;
  isRepair?: boolean;
  repairPhase?: RepairJobPhase;
  calloutChargePaid?: number;
  latestRepairQuote?: any;
  repairAppointment?: any;
  repairProof?: any;
  /**
   * Whether this job was originated as an engineer referral.
   * When true, displays the REFERRAL badge and replaces the 'Decline' action with 'Pass Back'.
   */
  isReferral?: boolean;
  /**
   * Whether this job was booked via the engineer's QR flyer link (Figma node-id=1186-2596).
   */
  isFlyerBooking?: boolean;
  vehicle?: {
    makeModel: string;
    registration: string;
  };
  checklist?: JobChecklistItem[];
  completedDate?: string;
  /** Customer review left after job sign-off (Figma node-id=777-3498) */
  customerReview?: JobCustomerReview;
  photos?: Array<{ id: number; photo_url: string; caption?: string | null }>;
  notes?: string;
}

/**
 * Daily schedule item in the weekly calendar grid.
 */
export interface ScheduleJobItem {
  id?: string;
  reference?: string;
  time: string;
  title: string;
  customer?: string;
  vehicle?: string | null;
  location?: string | null;
  status?: "new" | "in_progress" | "accepted" | "completed" | "declined";
}

export interface DaySchedule {
  id: string;
  date?: string;
  dayOfWeek: string;
  dayNumber: number;
  isToday?: boolean;
  isUnavailable?: boolean;
  isOverride?: boolean;
  startTime?: string;
  endTime?: string;
  jobs?: readonly ScheduleJobItem[];
}

/**
 * Engineer working hours configuration per day.
 */
export interface WorkingHoursDay {
  day: string;
  start: string;
  end: string;
  isUnavailable: boolean;
}

/**
 * Transaction history record for engineer earnings.
 */
export interface Transaction {
  id: string;
  serviceTitle: string;
  customerName: string;
  date: string;
  amount: number;
  status: "paid" | "pending" | "cancelled";
}

/**
 * Payment method record for receiving payouts.
 */
export interface PaymentMethod {
  id: string;
  name: string;
  accountEnding: string;
  isDefault: boolean;
}

/**
 * Step item in the "How it works" section of the Booking Link screen.
 */
export interface BookingLinkStep {
  stepNumber: number;
  title: string;
  description: string;
}

/**
 * Preview data for how the customer sees the engineer on QR scan.
 */
export interface BookingLinkCustomerPreview {
  eyebrow: string;
  name: string;
  initials: string;
  avatarUrl?: string;
  bio: string;
  fallbackNotice: string;
}

/**
 * Configuration and copy for the Engineer Dashboard Booking Link screen matching Figma node-id=1185-2523.
 */
export interface BookingLinkConfig {
  title: string;
  urlPath: string;
  fullUrl: string;
  linkDescription: string;
  qrHeading: string;
  qrDescription: string;
  qrNotice: string;
  howItWorksHeading: string;
  howItWorksSteps: readonly BookingLinkStep[];
  customerSeeHeading: string;
  customerSeeSubtitle: string;
  customerPreview: BookingLinkCustomerPreview;
}

/** Raw job detail returned from the backend API. */
export interface JobDetailApiItem {
  id: number;
  status: "new" | "accepted" | "in_progress" | "completed" | "declined";
  booking_reference?: string;
  preferred_date?: string | null;
  preferred_time_slot?: string | null;
  customer?: {
    name?: string;
    email?: string;
    phone?: string;
    address?: string;
    city?: string;
    postcode?: string;
    notes?: string;
  };
  vehicle?: {
    id?: number;
    vehicle_type?: string;
    make?: string;
    model?: string;
    registration?: string;
    year?: number;
  } | null;
  services?: Array<{
    id?: number;
    service_id?: number;
    service_name?: string;
    price?: number;
    price_at_booking?: number;
  }>;
  earning?: {
    gross_amount?: number;
    net_amount?: number;
    status?: string;
  } | null;
  photos?: Array<{
    id: number;
    photo_url: string;
    caption?: string | null;
    file_size?: number;
    created_at?: string;
  }>;
  checklists?: Array<{
    id: number;
    inspection_item_id?: number | null;
    section: string;
    item_name: string;
    status: "pass" | "fail" | "advisory" | "na" | "rectified" | "yes" | "no" | "pending";
    notes?: string | null;
    photo_url?: string | null;
  }>;
  review?: {
    id: number;
    rating: number;
    comment?: string | null;
    reviewer_name?: string | null;
    date?: string | null;
    is_published: boolean;
  } | null;
  created_at?: string;
  is_repair?: boolean;
  repair_phase?: RepairJobPhase;
  callout_charge_paid?: number;
  latest_repair_quote?: any;
  repair_appointment?: any;
  repair_proof?: any;
}

/** Dashboard metrics and upcoming job response from GET /api/engineer/dashboard. */
export interface EngineerDashboardData {
  engineer: {
    id: number;
    name: string;
    is_available: boolean;
    average_rating: number;
    jobs_completed: number;
    acceptance_rate: number;
  };
  kpis: {
    new_jobs: number;
    active_jobs: number;
    completed_this_month: number;
    available_earnings: number;
    pending_earnings: number;
  };
  upcoming_job: JobDetailApiItem | null;
  action_needed_repair_job?: JobDetailApiItem | null;
}

