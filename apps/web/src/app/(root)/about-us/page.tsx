import type { Metadata } from "next";
import Script from "next/script";
import { StorySection } from "@/components/about/story-section";
import { StatsRow } from "@/components/about/stats-row";
import { ValuesGrid } from "@/components/about/values-grid";
import { WhyChooseBand } from "@/components/common/why-choose-band";
import { CtaBanner } from "@/components/common/cta-banner";
import { aboutService } from "@/lib/api";

export async function generateMetadata(): Promise<Metadata> {
  const { meta } = await aboutService.getAboutPage();
  const title =
    meta.title || "About Us | MCS Network - UK Leisure Vehicle Specialists";
  const description =
    meta.description ||
    "Learn about MCS Network. Founded to connect UK motorhome and caravan owners with certified, insured mobile engineers.";

  return {
    title,
    description,
    alternates: {
      canonical: "/about-us",
    },
    openGraph: {
      title,
      description,
      url: "https://mcsnetwork.co.uk/about-us",
      siteName: "MCS Network",
      locale: "en_GB",
      type: "website",
    },
  };
}

/**
 * About Us Page implementing Figma node 502:6620.
 * Dynamic and CMS-ready per SKILL.md conventions:
 * - 1. Hero Header Banner (bg-secondary dark navy with centered white typography)
 * - 2. Our Story Section (High-res team photo + narrative mission)
 * - 3. Stats Strip (Full-bleed mint-green band with 4 metrics)
 * - 4. What We Stand For Section (3 core values with green checkmarks)
 * - 5. Experts You Can Trust Section (WhyChooseBand component)
 * - 6. Engineer Training CTA Banner (CtaBanner component)
 */
export default async function AboutUsPage() {
  const {
    header,
    story,
    stats,
    values,
    whyChoose,
    trainingCta,
  } = await aboutService.getAboutPage();

  const aboutSchema = {
    "@context": "https://schema.org",
    "@type": "AboutPage",
    name: "About MCS Network",
    description:
      "MCS Network connects motorhome and caravan owners with certified, insured engineers across the UK.",
    mainEntity: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
      logo: "https://mcsnetwork.co.uk/logo.png",
      sameAs: [],
      knowsAbout: [
        "Motorhome Habitation Checks",
        "Caravan Servicing",
        "Gas Safety Inspections",
        "Electrical Safety Checks",
        "Damp & Water Ingress Checks",
      ],
    },
  };

  return (
    <>
      <Script id="mcs-about-schema" type="application/ld+json">
        {JSON.stringify(aboutSchema)}
      </Script>

      <main className="flex min-h-screen flex-col bg-background">
        {/* 1. Hero Header Banner (Figma node 502:6622 - Dark Navy bg-secondary) */}
        <section className="w-full bg-secondary py-16 sm:py-20 md:py-24 text-center">
          <div className="section-container px-4 sm:px-6 lg:px-8">
            <div className="max-w-3xl mx-auto">
              <span className="text-xs font-bold uppercase tracking-widest text-emerald-400">
                {header.tag}
              </span>

              <h1 className="mt-3 text-3xl sm:text-4xl md:text-5xl lg:text-[48px] font-black text-white tracking-tight leading-[1.12]">
                {header.title}
              </h1>

              <p className="mt-4 text-base sm:text-lg text-white/80 max-w-2xl mx-auto leading-relaxed">
                {header.description}
              </p>
            </div>
          </div>
        </section>

        {/* 2. Our Story Section (Figma node 502:6626) */}
        <StorySection story={story} />

        {/* 3. Stats Strip (Figma node 502:6635 - Full-bleed mint-green band) */}
        <StatsRow stats={stats} />

        {/* 4. What We Stand For Section (Figma node 502:6646) */}
        <ValuesGrid values={values} />

        {/* 5. Why Choose MCS Network? (Figma node 502:6654 - Reuses WhyChooseBand) */}
        <WhyChooseBand
          tag={whyChoose.tag}
          title={whyChoose.title}
          benefits={whyChoose.benefits}
          buttonText={whyChoose.buttonText}
          buttonHref={whyChoose.buttonHref}
          imageSrc={whyChoose.imageSrc}
          imageAlt="MCS Network Service Van"
        />

        {/* 6. Engineer Training CTA Card (Figma node 502:6683 - Reuses CtaBanner) */}
        <CtaBanner
          variant="card"
          title={trainingCta.title}
          highlight={trainingCta.highlight}
          description={trainingCta.description}
          buttonText={trainingCta.buttonText}
          buttonHref={trainingCta.buttonHref}
          imageSrc={trainingCta.imageSrc}
          imageAlt="MCS Network Engineer training on electrical panel"
        />
      </main>
    </>
  );
}
