import Image from "next/image";
import Link from "next/link";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { ChecklistItem } from "@/components/common/checklist-item";

/**
 * Props for the {@link WhyChooseBand} component.
 */
export interface WhyChooseBandProps {
  /** Small green eyebrow tag (e.g. "WHY CHOOSE MCS NETWORK?"). */
  tag?: string;
  /** Primary headline (e.g. "EXPERTS YOU CAN TRUST"). */
  title: string;
  /** Array of benefit bullet points. */
  benefits: readonly string[];
  /** Optional button label (e.g. "ABOUT US"). */
  buttonText?: string;
  /** Optional button destination href. */
  buttonHref?: string;
  /** Image source path for the right column van photography. */
  imageSrc?: string;
  /** Alt text for the van image. */
  imageAlt?: string;
  /** Optional additional class names. */
  className?: string;
}

/**
 * Server component that renders the full-width "Why Choose MCS Network" section.
 * Features a navy info panel with checklist items on the left and branded photography on the right.
 * Reused on Homepage, Services, and About Us pages.
 */
export function WhyChooseBand({
  tag = "WHY CHOOSE MCS NETWORK?",
  title,
  benefits,
  buttonText,
  buttonHref,
  imageSrc = "/images/mcs-van.png",
  imageAlt = "MCS Network Service Van on the road",
  className,
}: WhyChooseBandProps) {
  return (
    <section className={cn("relative w-full bg-secondary overflow-hidden", className)}>
      {/* Right Column: Branded Van Image (Bleeds to the right edge of viewport on lg screens) */}
      <div className="hidden lg:block absolute top-0 bottom-0 right-0 w-1/2 z-0 bg-slate-800">
        <Image
          src={imageSrc}
          alt={imageAlt}
          fill
          className="object-cover"
          sizes="50vw"
          priority={false}
        />
      </div>

      <div className="section-container px-4 sm:px-6 lg:px-8 relative z-10">
        <div className="grid grid-cols-1 lg:grid-cols-2 min-h-0 lg:min-h-[680px]">
          {/* Left Column: Navy Panel with Benefits (follows .section-container rule) */}
          <div className="flex flex-col justify-center py-12 sm:py-16 lg:py-20 lg:pr-12 xl:pr-16">
            <div className="max-w-xl">
              {tag && (
                <span className="text-xs font-bold tracking-widest uppercase text-emerald-400">
                  {tag}
                </span>
              )}
              <h2 className="mt-3 text-3xl sm:text-4xl lg:text-5xl font-extrabold uppercase tracking-tight text-white leading-tight">
                {title}
              </h2>

              <ul className="mt-8 flex flex-col gap-4">
                {benefits.map((benefit) => (
                  <ChecklistItem
                    key={benefit}
                    label={benefit}
                    variant="circle"
                    inverted
                    className="text-base"
                  />
                ))}
              </ul>

              {buttonText && buttonHref && (
                <div className="mt-10">
                  <Button
                    asChild
                    className="rounded-full bg-primary hover:bg-primary/90 text-white font-semibold px-8 py-3 h-12 text-xs uppercase tracking-wider shadow-sm"
                  >
                    <Link href={buttonHref}>{buttonText}</Link>
                  </Button>
                </div>
              )}
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
