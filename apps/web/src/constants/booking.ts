/**
 * @file src/constants/booking.ts
 * @description Mock constants and configuration for the MCS Network booking wizard.
 */

import type {
  BookingServiceOption,
  BookingDateOption,
  BookingTimeSlotOption,
  BookingWizardContent,
  BookingFormData,
} from "@/interface/booking";

export const BOOKING_SERVICES: readonly BookingServiceOption[] = [
  {
    id: "motorhome-habitation-check",
    title: "Motorhome Habitation Check",
    description: "Full habitation checks carried out to industry standards for peace of mind.",
    priceLabel: "From £260",
    priceValue: 260,
    isTbc: false,
  },
  {
    id: "caravan-servicing",
    title: "Caravan Servicing",
    description: "Comprehensive annual servicing and full damp inspection for touring caravans.",
    priceLabel: "From £260",
    priceValue: 260,
    isTbc: false,
  },
  {
    id: "gas-safety-checks",
    title: "Gas Safety Checks",
    description: "Gas appliance testing and certification for safety and compliance.",
    priceLabel: "From £TBC",
    isTbc: true,
    clientDisclaimer: "Pricing calculated upon vehicle inspection",
  },
  {
    id: "electrical-checks",
    title: "Electrical Checks",
    description: "Electrical system inspections and fault finding by qualified engineers.",
    priceLabel: "From £TBC",
    isTbc: true,
    clientDisclaimer: "Pricing calculated upon vehicle inspection",
  },
  {
    id: "water-damp-checks",
    title: "Water & Damp Checks",
    description: "Water system checks and damp testing to protect your investment.",
    priceLabel: "From £TBC",
    isTbc: true,
    clientDisclaimer: "Pricing calculated upon vehicle inspection",
  },
  {
    id: "repairs",
    title: "Repairs",
    description: "On-site repairs for structural, mechanical and appliance faults fixed properly, first time.",
    priceLabel: "From £TBC",
    isTbc: true,
    clientDisclaimer: "Pricing calculated upon vehicle inspection",
  },
] as const;

/**
 * Generate rolling dynamic booking dates for the upcoming 7 business days.
 */
export function generateUpcomingBookingDates(): BookingDateOption[] {
  const dates: BookingDateOption[] = [];
  const now = new Date();
  for (let i = 2; i <= 9; i++) {
    const d = new Date(now);
    d.setDate(now.getDate() + i);
    if (d.getDay() === 0) continue; // Skip Sunday
    const dayOfWeek = d.toLocaleDateString("en-GB", { weekday: "short" }).toUpperCase();
    const dayNumber = String(d.getDate());
    const fullDateString = d.toLocaleDateString("en-GB", {
      weekday: "short",
      day: "numeric",
      month: "short",
      year: "numeric",
    });
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, "0");
    const dd = String(d.getDate()).padStart(2, "0");
    dates.push({
      id: `${yyyy}-${mm}-${dd}`,
      dayOfWeek,
      dayNumber,
      fullDateString,
    });
  }
  return dates;
}

export const BOOKING_DATES: readonly BookingDateOption[] = [];

export const BOOKING_TIME_SLOTS: readonly BookingTimeSlotOption[] = [
  { id: "morning", title: "Morning", timeRange: "8:00 AM – 12:00 PM" },
  { id: "afternoon", title: "Afternoon", timeRange: "12:00 PM – 4:00 PM" },
  { id: "evening", title: "Evening", timeRange: "4:00 PM – 7:00 PM" },
] as const;

export const BOOKING_WIZARD_CONTENT: BookingWizardContent = {
  steps: {
    1: {
      stepNumber: 1,
      eyebrow: "STEP 1 OF 5 — SELECT A SERVICE",
      title: "What services do you need?",
      subtitle: "Select as many services as you'd like — we'll do them all in one visit.",
    },
    2: {
      stepNumber: 2,
      eyebrow: "STEP 2 OF 5 — YOUR LOCATION",
      title: "Where do you need us?",
      subtitle: "Enter your address and we'll match you with a certified engineer in your area.",
    },
    3: {
      stepNumber: 3,
      eyebrow: "STEP 3 OF 5 — DATE & TIME",
      title: "When works best for you?",
      subtitle: "Pick a day and time that suits you — we'll confirm your engineer shortly after.",
    },
    4: {
      stepNumber: 4,
      eyebrow: "STEP 4 OF 5 — VEHICLE DETAILS",
      title: "Tell us about your vehicle",
      subtitle: "Just the vehicle details so your engineer knows what they're working on.",
    },
    5: {
      stepNumber: 5,
      eyebrow: "STEP 5 OF 5 — YOUR DETAILS",
      title: "Who are we booking this for?",
      subtitle: "Please provide your contact details so your engineer can confirm arrival and send job updates.",
    },
    6: {
      stepNumber: 6,
      eyebrow: "FINAL STEP — REVIEW & CONFIRM",
      title: "Review your booking",
      subtitle: "Check everything looks right before you confirm.",
    },
  },
  privacyHelperText:
    "We use your details to send the right engineer to the right place — we never share your data beyond arranging your job.",
  paymentHeading: "Payment",
  paymentDisclaimer:
    "You won't be charged until your booking is confirmed. Your payment is processed securely via Stripe and held safely until the job is complete and you've confirmed everything's right.",
  addAnotherServiceText: "+ Add Another Service",
  qrBannerFallbackNotice:
    "Your engineer will be offered this job first. If they can't take it, we'll arrange another certified MCS engineer for you.",
};

export const INITIAL_BOOKING_FORM_DATA: BookingFormData = {
  selectedServiceIds: [],
  location: {
    addressLine1: "",
    addressLine2: "",
    townCity: "",
    postcode: "",
  },
  selectedDateId: "",
  selectedTimeSlotId: "morning",
  vehicle: {
    vehicle_type: undefined,
    makeModel: "",
    registration: "",
    notes: "",
  },
  customer: {
    fullName: "",
    phone: "",
    email: "",
    notes: "",
  },
  isLoggedIn: false,
  isQrBooking: false,
  assignedEngineer: null,
};
