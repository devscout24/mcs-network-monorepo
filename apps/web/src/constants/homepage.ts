/**
 * @file Homepage content constants for MCS Network.
 * Holds typed data for the hero section, feature strip, service showcase, why choose band, and engineer CTA.
 */

import type {
  HeroContent,
  FeatureStripItem,
  HomepageServiceCardData,
  WhyChooseContent,
  EngineerCtaContent,
} from "@/interface/homepage";

export type {
  HeroContent,
  FeatureStripItem,
  HomepageServiceCardData,
  WhyChooseContent,
  EngineerCtaContent,
};

/** Homepage hero section copy. */
export const HOMEPAGE_HERO: HeroContent = {
  title: "MOBILE MOTORHOME & CARAVAN SERVICING",
  highlightText: "MOTORHOME & CARAVAN SERVICING",
  tagline: "Launching across Scotland, coming soon UK-wide.",
  description:
    "Book online with certified mobile engineers — you get a video of your whole service and a full digital habitation check report, carried out at your location.",
  primaryCta: {
    label: "Book a Service",
    href: "/booking",
  },
  secondaryCta: {
    label: "View Services",
    href: "/services",
  },
  backgroundImage: "/images/home-hero-bg.png",
  mobileBackgroundImage: "/images/hero-motorhome-mobile.png",
} as const;

/** Homepage 4-item dark feature strip fallback data (matches CMS schema). */
export const HOMEPAGE_FEATURES: readonly FeatureStripItem[] = [
  {
    id: "qualified-engineers",
    title: "QUALIFIED ENGINEERS",
    description: "Certified engineers working to Approved Workshop Scheme (AWS) standards.",
    iconSrc: "/assets/qualified-engineers.svg",
    iconAlt: "Qualified Engineers Shield Icon",
  },
  {
    id: "video-of-service",
    title: "VIDEO OF YOUR SERVICE",
    description: "You get a video of your whole service plus a digital habitation report.",
    iconSrc: "/assets/quality-assured.svg",
    iconAlt: "Video Walk-Through & Digital Report Icon",
  },
  {
    id: "scotland-coverage",
    title: "LAUNCHING IN SCOTLAND",
    description: "Mobile engineers across Scotland, expanding UK-wide soon.",
    iconSrc: "/assets/nationwide-coverage.svg",
    iconAlt: "Scotland Coverage Map Check Icon",
  },
  {
    id: "convenient-service",
    title: "ONLINE BOOKING",
    description: "Transparent pricing at your location when it suits you.",
    iconSrc: "/assets/convenient-service.svg",
    iconAlt: "Convenient Online Booking Icon",
  },
] as const;

/** Homepage services showcase section header. */
export const HOMEPAGE_SERVICES_HEADER = {
  tag: "OUR SERVICES",
  title: "COMPLETE CARE FOR YOUR LEISURE VEHICLE",
} as const;

export const HOMEPAGE_SERVICE_CARDS: readonly HomepageServiceCardData[] = [
  {
    id: "motorhome-habitation-check",
    title: "Motorhome Habitation Check",
    description:
      "Full habitation check carried out to industry standards for motorhomes & campervans.",
    imageSrc: "/images/service-habitation.png",
    href: "/booking?service=motorhome-habitation-check",
    ctaText: "Book this service",
  },
  {
    id: "caravan-servicing",
    title: "Caravan Servicing",
    description:
      "Comprehensive tourer annual service including chassis, running gear, damp, gas and electrical checks.",
    imageSrc: "/images/service-habitation.png",
    href: "/booking?service=caravan-servicing",
    ctaText: "Book this service",
  },
  {
    id: "gas",
    title: "Gas Safety Checks",
    description:
      "Gas appliance testing and certification for safety and compliance.",
    imageSrc: "/images/service-gas.png",
    href: "/booking?service=gas-safety-checks",
    ctaText: "Book this service",
  },
  {
    id: "electrical",
    title: "Electrical Checks",
    description:
      "Electrical system inspections and fault-finding by qualified engineers.",
    imageSrc: "/images/service-electrical.png",
    href: "/booking?service=electrical-checks",
    ctaText: "Book this service",
  },
  {
    id: "water-damp",
    title: "Water & Damp Checks",
    description:
      "Water system checks and damp testing to protect your investment.",
    imageSrc: "/images/service-damp.png",
    href: "/booking?service=water-damp-checks",
    ctaText: "Book this service",
  },
  {
    id: "repairs",
    title: "Repairs",
    description:
      "On-site repairs for structural, mechanical and appliance faults fixed properly first time.",
    imageSrc: "/images/service-repairs.png",
    href: "/booking?service=repairs",
    ctaText: "Book this service",
  },
] as const;

/** Homepage "Why Choose MCS Network?" block. */
export const HOMEPAGE_WHY_CHOOSE: WhyChooseContent = {
  tag: "WHY CHOOSE MCS NETWORK?",
  title: "EXPERTS YOU CAN TRUST",
  benefits: [
    "Network of fully trained and insured engineers",
    "High quality workmanship and attention to detail",
    "Transparent pricing with no hidden costs",
    "Convenient service at your location",
    "Support local businesses and independent engineers",
  ],
  buttonText: "ABOUT US",
  buttonHref: "/about-us",
  imageSrc: "/images/mcs-van.png",
} as const;

/** Homepage training CTA banner copy. */
export const HOMEPAGE_TRAINING_CTA: EngineerCtaContent = {
  title: "TRAIN TO BECOME A MCS NETWORK ENGINEER",
  highlight: "MCS NETWORK ENGINEER",
  description:
    "Start your own mobile business with hands-on training, business guidance and ongoing support.",
  buttonText: "FIND OUT MORE",
  buttonHref: "/engineer-training",
  imageSrc: "/images/engineer-training-panel.png",
} as const;
