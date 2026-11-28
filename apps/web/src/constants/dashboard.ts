/**
 * @file src/constants/dashboard.ts
 * @description Mock constants matching Figma Engineer Dashboard screens.
 */

import type {
  EngineerProfile,
  DashboardMetric,
  EarningsMetric,
  EngineerJob,
  DaySchedule,
  WorkingHoursDay,
  Transaction,
  PaymentMethod,
  BookingLinkConfig,
} from "@/interface/dashboard";

export const MOCK_ENGINEER_PROFILE: EngineerProfile = {
  name: "Certified Engineer",
  initials: "CE",
  email: "engineer@mcsnetwork.co.uk",
  phone: "07700 900000",
  serviceArea: "Regional Coverage Area (25 mile radius)",
  rating: 0,
  completedJobsCount: 0,
  acceptanceRate: 0,
  onTimeRate: 0,
  isAvailable: true,
  bio: "Certified mobile leisure vehicle engineer servicing motorhomes and caravans across the regional coverage area.",
  qualifications: [
    "Certified Mobile Leisure Vehicle Engineer",
    "Habitation & Safety Certified",
    "Full DBS check on file",
    "Comprehensive Public Liability Insurance",
  ],
};

export const MOCK_DASHBOARD_METRICS: readonly DashboardMetric[] = [
  { id: "metric-1", label: "Jobs Today", value: "3", iconType: "jobs" },
  { id: "metric-2", label: "This Week's Earnings", value: "£412", iconType: "earnings" },
  { id: "metric-3", label: "Jobs Completed", value: "47", iconType: "completed" },
  { id: "metric-4", label: "Customer Rating", value: "4.9★", iconType: "rating" },
];

export const MOCK_EARNINGS_METRICS: readonly EarningsMetric[] = [
  { id: "em-1", label: "This Week", value: "£412.00", iconType: "week" },
  { id: "em-2", label: "This Month", value: "£1,840.00", iconType: "month" },
  { id: "em-3", label: "Lifetime Earnings", value: "£18,240.00", iconType: "lifetime" },
];

export const MOCK_ENGINEER_JOBS: readonly EngineerJob[] = [
  {
    id: "job-1",
    referenceCode: "MCS-20487",
    serviceTitle: "Repairs",
    customerName: "Olivia Bennett",
    customerPhone: "07456 789012",
    customerInitials: "OB",
    address: "6 Ash Grove, Bradford, BD3 9LP",
    dateTime: "Wed 27 Aug, 9:00 AM · 6 Ash Grove, Bradford",
    timeSlot: "9:00 AM",
    price: 180.0,
    status: "new",
    isReferral: true,
    isFlyerBooking: true,
    checklist: [
      { id: "c1", label: "Inspect reported fault", completed: false },
      { id: "c2", label: "Structural / mechanical repair", completed: false },
      { id: "c3", label: "Function test after repair", completed: false },
      { id: "c4", label: "Parts used logged", completed: false },
      { id: "c5", label: "Safety notes & customer sign-off", completed: false },
    ],
  },
  {
    id: "job-2",
    referenceCode: "MCS-30193",
    serviceTitle: "Water & Damp Checks",
    customerName: "James Cole",
    customerPhone: "07700 900456",
    customerInitials: "JC",
    address: "3 Birch Road, Leeds",
    dateTime: "Fri 22 Aug, 10:00 AM · 3 Birch Road, Leeds",
    timeSlot: "10:00 AM",
    price: 195.0,
    status: "new",
  },
  {
    id: "job-3",
    referenceCode: "MCS-20487",
    serviceTitle: "Gas Safety Check",
    customerName: "Rachel Hughes",
    customerPhone: "07234 567890",
    customerInitials: "RH",
    address: "8 Elm Street, Leeds, LS2 7QW",
    dateTime: "Thu 21 Aug, 8:00 AM – 12:00 PM · MCS-20487",
    timeSlot: "11:00 AM",
    price: 130.0,
    status: "accepted",
    checklist: [
      { id: "c1", label: "Gas appliance test", completed: false },
      { id: "c2", label: "Regulator & pipework check", completed: false },
      { id: "c3", label: "Leak detection test", completed: false },
      { id: "c4", label: "Certificate issued", completed: false },
      { id: "c5", label: "Safety notes & customer sign-off", completed: false },
    ],
  },
  {
    id: "job-4",
    referenceCode: "MCS-30195",
    serviceTitle: "Electrical Checks",
    customerName: "Mark Davies",
    customerPhone: "07700 900321",
    customerInitials: "MD",
    address: "45 Oak Lane, Wakefield",
    dateTime: "Mon 25 Aug, 9:00 AM · 45 Oak Lane, Wakefield",
    timeSlot: "2:00 PM",
    price: 170.0,
    status: "accepted",
  },
  {
    id: "job-5",
    referenceCode: "MCS-20487",
    serviceTitle: "Habitation Checks",
    customerName: "Sarah Johnson",
    customerPhone: "07123 456789",
    customerInitials: "SJ",
    address: "12 Willow Grove, Leeds, LS1 2AB",
    dateTime: "Thu 21 Aug, 8:00 AM – 12:00 PM · MCS-20487",
    timeSlot: "8:00 AM",
    price: 221.0,
    status: "in_progress",
    vehicle: {
      makeModel: "Swift Bolero 684",
      registration: "LS21 ABC",
    },
    checklist: [
      { id: "c1", label: "Damp test", completed: false },
      { id: "c2", label: "Gas system check", completed: false },
      { id: "c3", label: "Electrical system check", completed: false },
      { id: "c4", label: "Water system check", completed: false },
      { id: "c5", label: "Safety notes & customer sign-off", completed: false },
    ],
  },
  {
    id: "job-6",
    referenceCode: "MCS-20487",
    serviceTitle: "Servicing",
    customerName: "Emma Clarke",
    customerPhone: "07345 678901",
    customerInitials: "EC",
    address: "21 Pine Close, Bradford, BD1 3RT",
    dateTime: "Thu 21 Aug, 8:00 AM – 12:00 PM · MCS-20487",
    timeSlot: "8:00 AM",
    price: 210.0,
    status: "completed",
    completedDate: "Tue 26 Aug 2026",
    customerReview: {
      rating: 5,
      quote:
        "Tom was brilliant — arrived on time, explained everything he checked, and left the van spotless. Wouldn't hesitate to book him again.",
      reviewerName: "Emma Clarke",
      reviewDate: "Reviewed 27 Aug 2026",
    },
    checklist: [
      { id: "c1", label: "Full service inspection", completed: true },
      { id: "c2", label: "Fluid levels checked", completed: true },
      { id: "c3", label: "Brakes & tyres checked", completed: true },
      { id: "c4", label: "Appliance function test", completed: true },
      { id: "c5", label: "Safety notes & customer sign-off", completed: true },
    ],
  },
];

export const MOCK_SCHEDULE_DAYS: readonly DaySchedule[] = [
  { id: "day-1", dayOfWeek: "Mon", dayNumber: 18 },
  { id: "day-2", dayOfWeek: "Tue", dayNumber: 19 },
  { id: "day-3", dayOfWeek: "Wed", dayNumber: 20 },
  {
    id: "day-4",
    dayOfWeek: "Thu",
    dayNumber: 21,
    isToday: true,
    jobs: [{ time: "8:00", title: "Habitation Checks", status: "in_progress" }],
  },
  {
    id: "day-5",
    dayOfWeek: "Fri",
    dayNumber: 22,
    jobs: [
      { time: "10:00", title: "Water & Damp", status: "accepted" },
      { time: "13:00", title: "Gas Safety", status: "accepted" },
    ],
  },
  { id: "day-6", dayOfWeek: "Sat", dayNumber: 23 },
  { id: "day-7", dayOfWeek: "Sun", dayNumber: 24, isUnavailable: true },
];

export const MOCK_WORKING_HOURS: readonly WorkingHoursDay[] = [
  { day: "Mon", start: "08:00", end: "18:00", isUnavailable: false },
  { day: "Tue", start: "08:00", end: "18:00", isUnavailable: false },
  { day: "Wed", start: "08:00", end: "18:00", isUnavailable: false },
  { day: "Thu", start: "08:00", end: "18:00", isUnavailable: false },
  { day: "Fri", start: "08:00", end: "18:00", isUnavailable: false },
  { day: "Sat", start: "09:00", end: "13:00", isUnavailable: false },
  { day: "Sun", start: "00:00", end: "00:00", isUnavailable: true },
];

export const MOCK_TRANSACTIONS: readonly Transaction[] = [
  {
    id: "tx-1",
    serviceTitle: "Habitation Checks",
    customerName: "Sarah Johnson",
    date: "21 Aug 2026",
    amount: 221.0,
    status: "pending",
  },
  {
    id: "tx-2",
    serviceTitle: "Gas Safety Check",
    customerName: "Rachel Hughes",
    date: "15 Jul 2026",
    amount: 130.0,
    status: "paid",
  },
  {
    id: "tx-3",
    serviceTitle: "Servicing",
    customerName: "Daniel Foster",
    date: "20 Jun 2026",
    amount: 210.0,
    status: "paid",
  },
  {
    id: "tx-4",
    serviceTitle: "Electrical Checks",
    customerName: "Priya Patel",
    date: "12 May 2026",
    amount: 0.0,
    status: "cancelled",
  },
];

export const MOCK_PAYMENT_METHODS: readonly PaymentMethod[] = [
  {
    id: "pm-1",
    name: "Business Bank Account",
    accountEnding: "4521",
    isDefault: true,
  },
  {
    id: "pm-2",
    name: "Personal Savings",
    accountEnding: "8890",
    isDefault: false,
  },
];

export const MOCK_BOOKING_LINK_CONFIG: BookingLinkConfig = {
  title: "Booking Link",
  urlPath: "mcsnetwork.co.uk/book/certified-engineer",
  fullUrl: "https://mcsnetwork.co.uk/book?qr=certified-engineer",
  linkDescription:
    "Share this link or QR code with customers. Bookings made through it are offered to you first.",
  qrHeading: "Scan to book with your Certified Engineer",
  qrDescription:
    "Print this on your flyers. Customers who scan it go straight to the booking flow, and the job is offered to you first.",
  qrNotice: "Print-ready, high resolution.",
  howItWorksHeading: "How it works",
  howItWorksSteps: [
    {
      stepNumber: 1,
      title: "Customer scans",
      description: "They land in the normal booking flow, already linked to you.",
    },
    {
      stepNumber: 2,
      title: "Booking comes to you",
      description: "The job appears in My Jobs as a new flyer booking.",
    },
    {
      stepNumber: 3,
      title: "Accept or pass back",
      description: "Accept it, or pass it back so another MCS engineer can take it.",
    },
  ],
  customerSeeHeading: "What customers see",
  customerSeeSubtitle:
    "This is how your name, photo and bio appear when a customer scans your QR code. Update them in Edit Profile.",
  customerPreview: {
    eyebrow: "YOU'RE BOOKING WITH",
    name: "Certified Engineer",
    initials: "CE",
    avatarUrl: "",
    bio: "Certified Gas Safe and habitation engineer covering regional coverage area with extensive experience servicing motorhomes and caravans.",
    fallbackNotice:
      "Your engineer will be offered this job first. If they can't take it, we'll arrange another certified MCS engineer for you.",
  },
};

