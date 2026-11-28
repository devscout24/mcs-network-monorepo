import Image from "next/image";
import Link from "next/link";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { FeatureIconCard } from "@/components/common/feature-icon-card";
import {
  HOMEPAGE_HERO,
  HOMEPAGE_FEATURES,
} from "@/constants/homepage";
import type { HeroContent, FeatureStripItem } from "@/interface/homepage";

/**
 * Props for the {@link HeroSection} component.
 */
export interface HeroSectionProps {
  /** Hero content data. Defaults to {@link HOMEPAGE_HERO}. */
  content?: HeroContent;
  /** Feature strip items. Defaults to {@link HOMEPAGE_FEATURES}. */
  features?: readonly FeatureStripItem[];
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the Homepage hero section with headline, CTAs,
 * scenic leisure vehicle photography, and the 4-feature dark bottom strip.
 * All feature strip items are dynamically driven by props / CMS data contracts.
 */
export function HeroSection({
  content = HOMEPAGE_HERO,
  features = HOMEPAGE_FEATURES,
  className,
}: HeroSectionProps) {
  // Helper to split headline and apply green highlight color
  const renderHeadline = () => {
    if (!content.highlightText || !content.title.includes(content.highlightText)) {
      return content.title;
    }
    const [before, after] = content.title.split(content.highlightText);
    return (
      <>
        {before}
        <span className="text-primary block sm:inline">{content.highlightText}</span>
        {after}
      </>
    );
  };

  const mobileImageSrc = content.mobileBackgroundImage || content.backgroundImage;

  return (
    <section
      className={cn(
        "relative w-full overflow-hidden bg-background min-h-[calc(100vh-5rem)] lg:h-[calc(100vh-5rem)] flex flex-col justify-between",
        className
      )}
    >
      {/* Full-width Hero Banner Area */}
      <div className="relative w-full flex-1 flex items-center overflow-hidden">
        {/* Full-bleed Background Image on Desktop (Hidden on mobile/tablet to ensure perfect image fit and text legibility) */}
        <div className="hidden lg:block absolute inset-0 z-0">
          <Image
            src={content.backgroundImage}
            alt="Motorhome and caravan on scenic road"
            fill
            className="object-cover object-right"
            priority
            sizes="100vw"
          />
        </div>

        {/* Content Container positioned over clean background on mobile, and left white fade on desktop */}
        <div className="relative z-10 w-full section-container px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-8">
          <div className="max-w-xl sm:max-w-2xl">
            <h1 className="text-3xl sm:text-4xl md:text-5xl lg:text-[50px] xl:text-[54px] font-black tracking-tight uppercase leading-[1.08] text-foreground">
              {renderHeadline()}
            </h1>

            <p className="mt-3 sm:mt-4 text-base sm:text-lg font-bold text-foreground">
              {content.tagline}
            </p>

            <p className="mt-2.5 sm:mt-3 text-sm sm:text-base font-semibold text-slate-800 leading-relaxed max-w-lg">
              {content.description}
            </p>

            <div className="mt-6 sm:mt-8 flex items-center gap-2.5 sm:gap-4 max-w-md sm:max-w-none">
              <Button
                asChild
                className="flex-1 sm:flex-initial rounded-full bg-primary hover:bg-primary/90 text-white font-bold px-3 min-[380px]:px-5 sm:px-8 py-3 h-11 sm:h-12 text-[11px] min-[380px]:text-xs uppercase tracking-wide sm:tracking-wider shadow-sm text-center justify-center"
              >
                <Link href={content.primaryCta.href}>
                  {content.primaryCta.label}
                </Link>
              </Button>
              <Button
                asChild
                variant="outline"
                className="flex-1 sm:flex-initial rounded-full border-border bg-white text-foreground hover:bg-muted font-bold px-3 min-[380px]:px-5 sm:px-8 py-3 h-11 sm:h-12 text-[11px] min-[380px]:text-xs uppercase tracking-wide sm:tracking-wider shadow-xs text-center justify-center"
              >
                <Link href={content.secondaryCta.href}>
                  {content.secondaryCta.label}
                </Link>
              </Button>
            </div>
          </div>

          {/* Dedicated Mobile & Tablet Vehicle Visual (< lg screens) - spans full width with zero right gap */}
          <div className="lg:hidden mt-8 sm:mt-10 w-full max-w-none">
            <div className="relative w-full aspect-[16/10] sm:aspect-[16/9] md:aspect-[2/1] overflow-hidden rounded-2xl shadow-md border border-slate-200/80 bg-slate-100">
              <Image
                src={mobileImageSrc}
                alt="Motorhome and caravan on scenic road"
                fill
                className="object-cover object-center"
                priority
                sizes="(max-width: 1024px) 100vw, 1200px"
              />
            </div>
          </div>
        </div>
      </div>

      {/* Feature Strip (Dark Navy Bar - Figma node 133:374) */}
      <div className="w-full bg-secondary py-6 lg:py-[35px] border-t border-secondary shrink-0">
        <div className="section-container px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-x-4 gap-y-8 sm:gap-6">
            {features.map((item) => (
              <FeatureIconCard
                key={item.id}
                iconSrc={item.iconSrc}
                iconAlt={item.iconAlt}
                title={item.title}
                description={item.description}
                variant="dark"
              />
            ))}
          </div>
        </div>
      </div>
    </section>
  );
}
