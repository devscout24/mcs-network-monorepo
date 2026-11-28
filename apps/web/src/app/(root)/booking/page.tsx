import { Suspense } from "react";
import type { Metadata } from "next";
import { BookingWizard } from "@/components/booking/booking-wizard";
import { bookingService } from "@/lib/api/services/booking.service";
import {
  BOOKING_DATES,
  BOOKING_TIME_SLOTS,
  BOOKING_WIZARD_CONTENT,
} from "@/constants/booking";

export const metadata: Metadata = {
  title: "Book a Service | MCS Network — Motorhome & Caravan Engineers",
  description:
    "Book certified motorhome and caravan engineers across the UK. Habitation checks, gas safety checks, electrical inspections, damp tests, and repairs with transparent pricing.",
  alternates: {
    canonical: "https://mcsnetwork.co.uk/booking",
  },
  openGraph: {
    title: "Book a Service | MCS Network",
    description:
      "Book certified motorhome and caravan engineers across the UK. Habitation checks, gas safety, and repairs with transparent upfront pricing.",
    url: "https://mcsnetwork.co.uk/booking",
    siteName: "MCS Network",
    locale: "en_GB",
    type: "website",
  },
};

export default async function BookingPage() {
  const services = await bookingService.getBookingServices();
  const jsonLd = {
    "@context": "https://schema.org",
    "@type": "Service",
    serviceType: "Motorhome and Caravan Servicing",
    provider: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
    areaServed: {
      "@type": "Country",
      name: "United Kingdom",
    },
    potentialAction: {
      "@type": "ReserveAction",
      target: "https://mcsnetwork.co.uk/booking",
      result: {
        "@type": "Reservation",
        name: "Motorhome or Caravan Engineer Booking",
      },
    },
  };

  return (
    <>
      <script type="application/ld+json">
        {JSON.stringify(jsonLd)}
      </script>
      <main className="min-h-screen bg-background">
        <Suspense
          fallback={
            <div className="py-20 text-center text-muted-foreground text-sm">
              Loading booking options...
            </div>
          }
        >
          <BookingWizard
            services={services}
            dates={BOOKING_DATES}
            timeSlots={BOOKING_TIME_SLOTS}
            content={BOOKING_WIZARD_CONTENT}
          />
        </Suspense>
      </main>
    </>
  );
}
