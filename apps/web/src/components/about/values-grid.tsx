import { Check } from "lucide-react";
import { cn } from "@/lib/utils";
import { ABOUT_VALUES } from "@/constants/about";
import type { BrandValueItem } from "@/interface/about";

/**
 * Props for the {@link ValuesGrid} component.
 */
export interface ValuesGridProps {
  /** Optional section title. Defaults to "What We Stand For". */
  title?: string;
  /** Core brand values list. Defaults to {@link ABOUT_VALUES}. */
  values?: readonly BrandValueItem[];
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the 3-column "What We Stand For" values section.
 * Implements Figma node 502:6646.
 */
export function ValuesGrid({
  title = "What We Stand For",
  values = ABOUT_VALUES,
  className,
}: ValuesGridProps) {
  return (
    <section className={cn("w-full py-16 sm:py-24 bg-background", className)}>
      <div className="section-container px-4 sm:px-6 lg:px-8">
        <h2 className="text-center text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-foreground tracking-tight">
          {title}
        </h2>

        <div className="mt-12 sm:mt-16 grid grid-cols-1 md:grid-cols-3 gap-8 sm:gap-10 lg:gap-12">
          {values.map((val) => (
            <div key={val.id} className="flex flex-col items-start">
              <div className="flex h-7 w-7 items-center justify-center text-primary mb-3">
                <Check className="h-6 w-6 stroke-[2.5]" />
              </div>
              <h3 className="text-xl font-bold text-foreground leading-snug">
                {val.title}
              </h3>
              <p className="mt-2.5 text-sm sm:text-base text-muted-foreground leading-relaxed">
                {val.description}
              </p>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
}
