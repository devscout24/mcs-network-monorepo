/**
 * @file Services page constants for MCS Network.
 * Holds typed data for the page header and all 6 locked service cards in the catalog.
 */

import type {
  ModernServiceCardData,
  ServicesHeaderContent,
} from "@/interface/services";

export type { ModernServiceCardData, ServicesHeaderContent };

/** Services page header content. */
export const SERVICES_PAGE_HEADER: ServicesHeaderContent = {
  tag: "OUR SERVICES",
  title: "Complete Care for Your Leisure Vehicle",
  description:
    "Certified mobile engineers, transparent pricing — launching across Scotland, coming soon UK-wide.",
} as const;

/** All 6 locked service cards rendered on the Services page (INSPECTION_BUILD_SPEC §5.12). */
export const MODERN_SERVICE_CARDS: readonly ModernServiceCardData[] = [
  {
    id: "motorhome-habitation-check",
    title: "Motorhome Habitation Check",
    subtitle: "Complete peace-of-mind inspection for motorhomes & campervans",
    iconSrc: "/assets/services/habitation.svg",
    iconAlt: "Motorhome Habitation Check Icon",
    features: [
      "Damp, gas & electrical checks",
      "Water system inspection",
      "Full condition report",
    ],
    price: "From £260",
    isFeatured: true,
    buttonText: "Book This Service",
    buttonHref: "/booking?service=motorhome-habitation-check",
  },
  {
    id: "caravan-servicing",
    title: "Caravan Servicing",
    subtitle: "Tourer annual service & damp inspection",
    iconSrc: "/assets/services/habitation.svg",
    iconAlt: "Caravan Servicing Icon",
    features: [
      "Chassis & running gear inspection",
      "Damp, gas & electrical checks",
      "Full condition report",
    ],
    price: "From £260",
    isFeatured: true,
    buttonText: "Book This Service",
    buttonHref: "/booking?service=caravan-servicing",
  },
  {
    id: "gas-safety-checks",
    title: "Gas Safety Checks",
    subtitle: "Certified appliance testing",
    iconSrc: "/assets/services/gas-safety.svg",
    iconAlt: "Gas Safety Checks Icon",
    features: [
      "Gas Safe registered engineer",
      "Appliance inspection",
      "Safety certificate",
    ],
    price: "Price TBC",
    isFeatured: false,
    buttonText: "Book This Service",
    buttonHref: "/booking?service=gas-safety-checks",
  },
  {
    id: "electrical-checks",
    title: "Electrical Checks",
    subtitle: "Full system inspection",
    iconSrc: "/assets/services/electrical.svg",
    iconAlt: "Electrical System Checks Icon",
    features: [
      "Wiring inspection",
      "Appliance safety testing",
      "Fault diagnosis",
    ],
    price: "Price TBC",
    isFeatured: false,
    buttonText: "Book This Service",
    buttonHref: "/booking?service=electrical-checks",
  },
  {
    id: "water-damp-checks",
    title: "Water & Damp Checks",
    subtitle: "Protect your investment",
    iconSrc: "/assets/services/water-damp.svg",
    iconAlt: "Water & Damp Checks Icon",
    features: [
      "Damp meter testing",
      "Pressure check",
      "Leak detection",
    ],
    price: "Price TBC",
    isFeatured: false,
    buttonText: "Book This Service",
    buttonHref: "/booking?service=water-damp-checks",
  },
  {
    id: "repairs",
    title: "Repairs",
    subtitle: "Fixed properly, first time",
    iconSrc: "/assets/services/repairs.svg",
    iconAlt: "Repairs and Maintenance Icon",
    features: [
      "Structural repairs",
      "Appliance fixes",
      "Genuine parts",
    ],
    price: "Price TBC",
    isFeatured: false,
    buttonText: "Book This Service",
    buttonHref: "/booking?service=repairs",
  },
] as const;
