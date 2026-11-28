import Image from "next/image";
import Link from "next/link";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";

/**
 * Props for the {@link CtaBanner} component.
 */
export interface CtaBannerProps {
  /** Main headline text. */
  title: string;
  /** Optional word or phrase within title to highlight in emerald green. */
  highlight?: string;
  /** Explanatory description. */
  description?: string;
  /** Action button text. */
  buttonText: string;
  /** Destination link for the action button. */
  buttonHref: string;
  /** Image source path. */
  imageSrc?: string;
  /** Alt text for the banner image. */
  imageAlt?: string;
  /**
   * Presentation variant:
   * - `card`: Light card with side photo (used on Homepage, Services, About Us)
   * - `solid-green`: Solid primary green card with centered text (used on Engineer Training)
   * @default "card"
   */
  variant?: "card" | "solid-green";
  /** Additional custom class names. */
  className?: string;
}

/**
 * Server component that renders the high-impact Call To Action banner.
 * Used across the Homepage, Services, About Us, and Engineer Training pages.
 */
export function CtaBanner({
  title,
  highlight,
  description,
  buttonText,
  buttonHref,
  imageSrc,
  imageAlt = "MCS Network Engineer",
  variant = "card",
  className,
}: CtaBannerProps) {
  if (variant === "solid-green") {
    return (
      <section className={cn("w-full py-12 md:py-16", className)}>
        <div className="section-container px-4 sm:px-6 lg:px-8">
          <div className="relative overflow-hidden rounded-3xl bg-primary px-6 py-16 sm:px-12 sm:py-20 text-center text-white shadow-md">
            <h2 className="mx-auto max-w-3xl text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight">
              {title}
            </h2>
            {description && (
              <p className="mx-auto mt-4 max-w-xl text-sm sm:text-base text-white/90 leading-relaxed">
                {description}
              </p>
            )}
            <div className="mt-8 flex justify-center">
              <Button
                asChild
                variant="secondary"
                className="rounded-full bg-white text-foreground hover:text-foreground hover:bg-white/90 font-bold px-8 py-3 h-12 text-sm shadow-md"
              >
                <Link href={buttonHref}>{buttonText}</Link>
              </Button>
            </div>
          </div>
        </div>
      </section>
    );
  }

  // Split title if highlight is specified
  const renderTitle = () => {
    if (!highlight || !title.includes(highlight)) {
      return title;
    }
    const parts = title.split(highlight);
    return (
      <>
        {parts[0]}
        <span className="text-primary block">{highlight}</span>
        {parts[1]}
      </>
    );
  };

  return (
    <section className={cn("w-full py-8 md:py-12 lg:py-16", className)}>
      <div className="section-container px-4 sm:px-6 lg:px-8">
        <div className="relative overflow-hidden rounded-[28px] sm:rounded-[36px] bg-white border border-border/50 grid grid-cols-1 lg:grid-cols-12 items-stretch shadow-md min-h-[420px] lg:min-h-[463px]">
          {/* Left Side: Photo flush to card borders */}
          {imageSrc && (
            <div className="relative w-full h-[280px] sm:h-[360px] lg:h-full lg:min-h-[463px] lg:col-span-5 overflow-hidden">
              <Image
                src={imageSrc}
                alt={imageAlt}
                fill
                className="object-cover object-left"
                sizes="(max-width: 1024px) 100vw, 42vw"
                priority
              />
            </div>
          )}

          {/* Right Side: Headline, Description & Button */}
          <div
            className={cn(
              "flex flex-col justify-center px-6 py-8 sm:px-10 sm:py-12 lg:px-12 xl:px-16",
              imageSrc ? "lg:col-span-7" : "lg:col-span-12 text-center items-center"
            )}
          >
            <h2 className="text-2xl sm:text-3xl lg:text-[38px] xl:text-[44px] font-black tracking-tight text-foreground uppercase leading-[1.08]">
              {renderTitle()}
            </h2>
            {description && (
              <p className="mt-4 text-sm sm:text-base lg:text-lg text-foreground/80 leading-relaxed max-w-xl">
                {description}
              </p>
            )}
            <div className="pt-6 sm:pt-8">
              <Button
                asChild
                className="rounded-full bg-primary hover:bg-primary/90 text-white font-semibold px-9 py-3.5 h-[52px] text-xs uppercase tracking-wider shadow-sm"
              >
                <Link href={buttonHref}>{buttonText}</Link>
              </Button>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
