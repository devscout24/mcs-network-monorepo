/**
 * @file src/interface/booking.ts
 * @description Type interfaces for the MCS Network service booking flow.
 */

/**
 * Represents a service that can be booked online.
 */
export interface BookingServiceOption {
  readonly id: string;
  readonly title: string;
  readonly description: string;
  readonly priceLabel: string;
  readonly priceValue?: number;
  readonly isTbc?: boolean;
  readonly clientDisclaimer?: string;
}

/**
 * Location and address details for where the engineer should attend.
 */
export interface PostcodeAddressOption {
  line1: string;
  line2: string;
  town: string;
  label: string;
}

export interface PostcodeLookupResult {
  postcode: string;
  town: string | null;
  county: string | null;
  country: string | null;
  addresses: PostcodeAddressOption[];
}

export interface BookingLocation {
  addressLine1: string;
  addressLine2?: string;
  townCity: string;
  postcode: string;
}

/**
 * Calendar date option available for engineer booking.
 */
export interface BookingDateOption {
  readonly id: string;
  readonly dayOfWeek: string;
  readonly dayNumber: string;
  readonly fullDateString: string;
  readonly time_slots?: readonly BookingTimeSlotOption[];
  readonly timeSlots?: readonly BookingTimeSlotOption[];
}

/**
 * Time window slot available for engineer attendance.
 */
export interface BookingTimeSlotOption {
  readonly id: string;
  readonly title: string;
  readonly timeRange: string;
}

/**
 * Details of the customer's motorhome or caravan.
 */
export interface BookingVehicle {
  vehicle_type?: "motorhome" | "caravan" | "campervan";
  makeModel: string;
  registration: string;
  notes?: string;
}

/**
 * Contact and personal details of the customer booking the service.
 */
export interface BookingCustomer {
  fullName: string;
  phone: string;
  email: string;
  notes?: string;
}

/**
 * Full state representation of an in-progress or completed booking wizard.
 */
export interface BookingFormData {
  selectedServiceIds: string[];
  location: BookingLocation;
  selectedDateId: string;
  selectedTimeSlotId: string;
  selectedDate?: BookingDateOption;
  selectedTimeSlot?: BookingTimeSlotOption;
  vehicle: BookingVehicle;
  customer: BookingCustomer;
  isLoggedIn?: boolean;
  isQrBooking?: boolean;
  assignedEngineer?: BookingAssignedEngineer | null;
}

/**
 * Details of an engineer assigned to a booking via QR code or direct link.
 */
export interface BookingAssignedEngineer {
  readonly id: string;
  readonly name: string;
  readonly avatarUrl?: string;
  readonly eyebrow?: string;
  readonly bio?: string;
  readonly fallbackNotice?: string;
  readonly badgeText?: string;
  readonly rating?: number;
  readonly ratingCount?: number;
}

/**
 * Text and metadata for a single step in the booking wizard.
 */
export interface BookingStepHeader {
  readonly stepNumber: number;
  readonly eyebrow: string;
  readonly title: string;
  readonly subtitle: string;
}

/**
 * Static configuration content for the entire booking wizard experience.
 */
export interface BookingWizardContent {
  readonly steps: Record<number, BookingStepHeader>;
  readonly privacyHelperText: string;
  readonly paymentHeading: string;
  readonly paymentDisclaimer: string;
  readonly addAnotherServiceText: string;
  readonly qrBannerFallbackNotice?: string;
}

/** Result of checking engineer availability and coverage for a UK postcode. */
export interface CoverageCheckResult {
  covered: boolean;
  is_nationwide_dispatch?: boolean;
  is_qr_scoped?: boolean;
  /** True when the requested engineer has no free dates and nearby engineers' dates are returned instead. */
  is_nearby_fallback?: boolean;
  /** Days the chosen engineer is off or fully booked; displayed but not selectable. */
  unavailable_dates?: readonly BookingDateOption[];
  postcode?: string;
  message?: string;
  engineers_count?: number;
  dates?: readonly BookingDateOption[];
  time_slots?: readonly BookingTimeSlotOption[];
}

/** Result returned after submitting draft booking to POST /api/bookings. */
export interface BookingCreationResult {
  booking: {
    id: number;
    reference: string;
    status: string;
    total_amount: number;
    deposit_amount: number;
  };
  payment?: {
    payment_url?: string;
    session_id?: string;
    client_secret?: string;
    payment_intent_id?: string;
    amount?: number;
    currency?: string;
    mode?: string;
    status?: string;
  };
}

/** Confirmed booking data with assigned certified engineer. */
export interface ConfirmedBookingDetail {
  id: number;
  reference: string;
  status: string;
  payment_status: string;
  customer_name: string;
  customer_email?: string;
  customer_phone?: string;
  customer_address?: string;
  customer_city?: string;
  customer_postcode?: string;
  preferred_date: string;
  preferred_time_slot: string;
  total_amount: number;
  deposit_amount: number;
  engineer_assigned?: boolean;
  assigned_engineer?: {
    id: number;
    name: string;
    phone?: string | null;
    average_rating?: number;
  };
  job?: {
    id: number;
    status: string;
    engineer?: {
      id: number;
      name: string;
      avatar?: string | null;
      service_area?: string | null;
      phone?: string | null;
    };
  };
  vehicle?: {
    vehicle_type: string;
    make?: string;
    model?: string;
    registration_number?: string;
  };
  items?: Array<{
    service?: {
      id: number;
      name: string;
      price_from?: number;
    };
  }>;
}

