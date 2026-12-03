import type { Metadata } from "next";
import Script from "next/script";
import { ServicesGrid } from "@/components/services/services-grid";
import { WhyChooseBand } from "@/components/common/why-choose-band";
import { CtaBanner } from "@/components/common/cta-banner";
import { servicesService } from "@/lib/api/services/services.service";

export const metadata: Metadata = {
  title: "Our Services | MCS Network - Motorhome & Caravan Servicing UK",
  description:
    "Explore our complete range of certified motorhome and caravan services — launching across Scotland, coming soon UK-wide. Habitation checks, gas safety checks, electrical inspections, damp testing, and repairs.",
  alternates: {
    canonical: "/services",
  },
  openGraph: {
    title: "Our Services | MCS Network - Motorhome & Caravan Servicing UK",
    description:
      "Certified mobile engineers, transparent pricing — launching across Scotland, coming soon UK-wide.",
    url: "https://mcsnetwork.co.uk/services",
    siteName: "MCS Network",
    locale: "en_GB",
    type: "website",
  },
};

/**
 * Services page (Modern) implementing Figma node 440:386.
 * Features a dynamic header, 3+2 modern service card grid with dark featured tier,
 * full-width Why Choose band, and Engineer Training CTA banner.
 * Reuses synchronized Why Choose & Training CTA components across pages.
 */
export default async function ServicesPage() {
  const { header, services, whyChoose, trainingCta } =
    await servicesService.getServicesPage();

  const servicesSchema = {
    "@context": "https://schema.org",
    "@type": "Service",
    serviceType: "Motorhome & Caravan Servicing",
    provider: {
      "@type": "LocalBusiness",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
    areaServed: "United Kingdom",
    hasOfferCatalog: {
      "@type": "OfferCatalog",
      name: "MCS Leisure Vehicle Services",
      itemListElement: services.map((card, index) => ({
        "@type": "Offer",
        itemOffered: {
          "@type": "Service",
          name: card.title,
          description: card.subtitle,
        },
        position: index + 1,
      })),
    },
  };

  return (
    <>
      <Script id="mcs-services-schema" type="application/ld+json">
        {JSON.stringify(servicesSchema)}
      </Script>

      <main className="flex min-h-screen flex-col bg-background">
        {/* Header Section (Figma node 440:398) */}
        <section className="w-full pt-16 pb-12 sm:pt-20 sm:pb-16 text-center">
          <div className="section-container px-4 sm:px-6 lg:px-8 flex flex-col items-center">
            {/* Eyebrow Pill Badge */}
            <div className="inline-flex items-center rounded-full bg-[#EAF5EC] px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-[#1c7d2e]">
              {header.tag}
            </div>

            {/* Headline */}
            <h1 className="mt-4 text-3xl sm:text-4xl md:text-5xl lg:text-[50px] font-black text-foreground tracking-tight leading-[1.15] max-w-3xl">
              {header.title}
            </h1>

            {/* Subtitle */}
            <p className="mt-4 text-base sm:text-lg text-muted-foreground max-w-2xl leading-relaxed">
              {header.description}
            </p>
          </div>
        </section>

        {/* Services Cards Grid with Interactive Selection */}
        <section className="w-full pb-20 sm:pb-24 lg:pb-28">
          <div className="section-container px-4 sm:px-6 lg:px-8">
            <ServicesGrid services={services} />
          </div>
        </section>

        {/* Why Choose MCS Network Band (Figma node 440:531 - Reusable Shared Section) */}
        <WhyChooseBand
          tag={whyChoose.tag}
          title={whyChoose.title}
          benefits={whyChoose.benefits}
          buttonText={whyChoose.buttonText}
          buttonHref={whyChoose.buttonHref}
          imageSrc={whyChoose.imageSrc}
        />

        {/* Engineer Training CTA Banner (Figma node 440:566 - Reusable Shared Section) */}
        <CtaBanner
          title={trainingCta.title}
          highlight={trainingCta.highlight}
          description={trainingCta.description}
          buttonText={trainingCta.buttonText}
          buttonHref={trainingCta.buttonHref}
          imageSrc={trainingCta.imageSrc}
        />
      </main>
    </>
  );
}
