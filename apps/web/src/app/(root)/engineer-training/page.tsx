import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import Script from "next/script";
import { Button } from "@/components/ui/button";
import { TrainingBenefitCard } from "@/components/training/training-benefit-card";
import { HowToStepCard } from "@/components/training/how-to-step-card";
import { trainingService } from "@/lib/api";

export async function generateMetadata(): Promise<Metadata> {
  const { meta } = await trainingService.getTrainingPage();
  const title =
    meta.title || "Engineer Training | MCS Network - Become a Certified Engineer UK";
  const description =
    meta.description ||
    "Train to become a certified motorhome and caravan engineer with MCS Network. Flexible schedule, full training provided, ongoing support, and guaranteed local bookings.";

  return {
    title,
    description,
    alternates: {
      canonical: "/engineer-training",
    },
    openGraph: {
      title,
      description,
      url: "https://mcsnetwork.co.uk/engineer-training",
      siteName: "MCS Network",
      locale: "en_GB",
      type: "website",
    },
  };
}

/**
 * Engineer Training page implementing Figma node 502:6393.
 * Dynamic and CMS-ready:
 * - 1. Hero: Dark navy (bg-secondary) with white text and full-bleed photography.
 * - 2. Why Join: Pure white (bg-background) with light green square icons.
 * - 3. How to Get Started: Light gray (bg-slate-100/70) with white cards and solid black step badges.
 * - 4. Bottom CTA: Green (bg-primary) banner with pure white action button.
 */
export default async function EngineerTrainingPage() {
  const {
    hero,
    benefitsTitle,
    benefits,
    stepsTitle,
    steps,
    bottomCta,
  } = await trainingService.getTrainingPage();

  const courseSchema = {
    "@context": "https://schema.org",
    "@type": "Course",
    name: "MCS Network Certified Leisure Vehicle Engineer Training",
    description:
      "Comprehensive hands-on training for mobile motorhome and caravan habitation checks, gas safety, electrical inspections, and repairs.",
    provider: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
  };

  return (
    <>
      <Script id="mcs-training-schema" type="application/ld+json">
        {JSON.stringify(courseSchema)}
      </Script>

      <main className="flex min-h-screen flex-col bg-background">
        {/* 1. Hero Section (Figma node 502:6395 - Dark Navy bg-secondary) */}
        <section className="relative w-full bg-secondary overflow-hidden">
          {/* Right Column Photography: Bleeds to the right edge on desktop */}
          <div className="hidden lg:block absolute top-0 bottom-0 right-0 w-1/2 z-0 bg-secondary">
            <Image
              src={hero.imageSrc}
              alt="MCS Network Engineer in uniform in front of service van"
              fill
              className="object-cover object-center"
              sizes="50vw"
              priority
            />
          </div>

          <div className="section-container px-4 sm:px-6 lg:px-8 relative z-10">
            <div className="grid grid-cols-1 lg:grid-cols-2 min-h-[520px] lg:min-h-[600px] items-center">
              {/* Left Column Content: White typography on navy panel (follows .section-container rule) */}
              <div className="flex flex-col justify-center py-16 sm:py-20 lg:py-24 lg:pr-12 xl:pr-16 max-w-xl">
                {/* Eyebrow Tag */}
                <span className="text-xs font-bold uppercase tracking-widest text-emerald-400">
                  {hero.tag}
                </span>

                {/* Headline */}
                <h1 className="mt-4 text-3xl sm:text-4xl md:text-5xl lg:text-[48px] font-black text-white tracking-tight leading-[1.12]">
                  {hero.title}
                </h1>

                {/* Description */}
                <p className="mt-4 text-base sm:text-lg text-white/80 leading-relaxed">
                  {hero.description}
                </p>

                {/* Primary Action Button */}
                <div className="mt-8">
                  <Button
                    asChild
                    className="rounded-full bg-primary hover:bg-primary/90 text-white font-semibold px-8 py-3.5 h-12 text-sm shadow-sm"
                  >
                    <Link href={hero.buttonHref}>
                      {hero.buttonText}
                    </Link>
                  </Button>
                </div>
              </div>
            </div>
          </div>

          {/* Mobile Full-Bleed Image (< lg screens) */}
          <div className="lg:hidden relative min-h-[340px] sm:min-h-[420px] w-full bg-secondary">
            <Image
              src={hero.imageSrc}
              alt="MCS Network Engineer in uniform in front of service van"
              fill
              className="object-cover object-center"
              sizes="100vw"
              priority
            />
          </div>
        </section>

        {/* 2. Why Join MCS Network? Section (Figma node 502:6403 - Pure White bg-background) */}
        <section className="w-full py-16 sm:py-24 bg-background">
          <div className="section-container px-4 sm:px-6 lg:px-8">
            <div className="text-center max-w-2xl mx-auto">
              <h2 className="text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-foreground tracking-tight">
                {benefitsTitle}
              </h2>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-3 gap-8 lg:gap-12 mt-12 sm:mt-16">
              {benefits.map((item) => (
                <TrainingBenefitCard key={item.id} item={item} />
              ))}
            </div>
          </div>
        </section>

        {/* 3. How to Get Started Section (Figma node 502:6426 - Light Gray bg-slate-100/70) */}
        <section className="w-full py-16 sm:py-24 bg-slate-100/70 border-t border-border/40">
          <div className="section-container px-4 sm:px-6 lg:px-8">
            <div className="text-center max-w-2xl mx-auto">
              <h2 className="text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-foreground tracking-tight">
                {stepsTitle}
              </h2>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 mt-12 sm:mt-16 items-stretch">
              {steps.map((step) => (
                <HowToStepCard key={step.stepNumber} step={step} />
              ))}
            </div>
          </div>
        </section>

        {/* 4. Bottom CTA Card (Figma node 502:6510 - Brand Green bg-primary with White Button) */}
        <section className="w-full py-16 sm:py-20 lg:py-24 bg-background">
          <div className="section-container px-4 sm:px-6 lg:px-8">
            <div className="rounded-3xl bg-primary p-12 sm:p-16 lg:p-20 text-center text-white flex flex-col items-center justify-center shadow-xl">
              <h2 className="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-black max-w-3xl leading-tight text-white">
                {bottomCta.title}
              </h2>

              <div className="mt-8">
                <Button
                  asChild
                  className="rounded-full bg-white hover:bg-white/95 text-foreground hover:text-foreground font-bold px-10 py-3.5 h-12 text-sm shadow-md"
                >
                  <Link href={bottomCta.buttonHref}>
                    {bottomCta.buttonText}
                  </Link>
                </Button>
              </div>
            </div>
          </div>
        </section>
      </main>
    </>
  );
}
