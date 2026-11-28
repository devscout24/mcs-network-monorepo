import type { Metadata } from "next";
import Script from "next/script";
import { HeroSection } from "@/components/homepage/hero-section";
import { ServicesCarousel } from "@/components/homepage/services-carousel";
import { SectionTitle } from "@/components/common/section-title";
import { WhyChooseBand } from "@/components/common/why-choose-band";
import { CtaBanner } from "@/components/common/cta-banner";
import { homepageService } from "@/lib/api";

export async function generateMetadata(): Promise<Metadata> {
  const { meta } = await homepageService.getHomePage();
  if (!meta.title && !meta.description) return {};

  return {
    ...(meta.title && { title: meta.title }),
    ...(meta.description && { description: meta.description }),
  };
}

/**
 * Homepage (Live/Final) for MCS Network.
 * Dynamic data loaded from Laravel /api/content/pages/home with seamless
 * fallback to Figma constants, Manrope typography, and original Figma imagery.
 */
export default async function Home() {
  const {
    hero,
    features,
    servicesHeader,
    services,
    whyChoose,
    trainingCta,
  } = await homepageService.getHomePage();

  const businessSchema = {
    "@context": "https://schema.org",
    "@type": "LocalBusiness",
    name: "MCS Network",
    url: "https://mcsnetwork.co.uk",
    areaServed: "United Kingdom",
    description:
      "Certified motorhome and caravan engineers across the UK for habitation checks, gas safety, electrical checks, and repairs.",
  };

  const faqSchema = {
    "@context": "https://schema.org",
    "@type": "FAQPage",
    mainEntity: [
      {
        "@type": "Question",
        name: "What services do you offer?",
        acceptedAnswer: {
          "@type": "Answer",
          text: "We provide habitation checks, gas safety checks, electrical checks, water and damp checks, and repairs.",
        },
      },
    ],
  };

  return (
    <>
      <Script id="mcs-business-schema" type="application/ld+json">
        {JSON.stringify(businessSchema)}
      </Script>

      <Script id="mcs-faq-schema" type="application/ld+json">
        {JSON.stringify(faqSchema)}
      </Script>

      <main className="flex min-h-screen flex-col">
        {/* 1. Hero Section + Feature Strip */}
        <HeroSection content={hero} features={features} />

        {/* 2. Our Services Section */}
        <section className="w-full py-16 lg:py-24 bg-background">
          <div className="section-container px-4 sm:px-6 lg:px-8">
            <SectionTitle
              tag={servicesHeader.tag}
              title={servicesHeader.title}
              align="center"
              className="mb-12 lg:mb-16"
            />

            <ServicesCarousel services={services} />
          </div>
        </section>

        {/* 3. Why Choose MCS Network Band */}
        <WhyChooseBand
          tag={whyChoose.tag}
          title={whyChoose.title}
          benefits={whyChoose.benefits}
          buttonText={whyChoose.buttonText}
          buttonHref={whyChoose.buttonHref}
          imageSrc={whyChoose.imageSrc}
        />

        {/* 4. Engineer Training CTA Banner */}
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
