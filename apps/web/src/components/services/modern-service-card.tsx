import Image from "next/image";
import Link from "next/link";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { ChecklistItem } from "@/components/common/checklist-item";
import type { ModernServiceCardData } from "@/interface/services";

/**
 * Props for the {@link ModernServiceCard} component.
 */
export interface ModernServiceCardProps {
  /** Service data object received dynamically from CMS. */
  service: ModernServiceCardData;
  /** Whether this card is currently selected by the user. */
  isSelected?: boolean;
  /** Callback triggered when the card is clicked or selected. */
  onSelect?: () => void;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Component that renders a detailed service tier card for the Services page.
 * Implements Figma node 440:405 (featured dark active) and 440:432 (standard light).
 * Data-driven and CMS-ready: supports interactive single-card selection highlighting.
 */
export function ModernServiceCard({
  service,
  isSelected,
  onSelect,
  className,
}: ModernServiceCardProps) {
  // If isSelected prop is provided, determine theme from selection; otherwise fallback to isFeatured.
  const isDark = isSelected !== undefined ? isSelected : (service.isFeatured ?? false);

  return (
    <div
      id={service.id}
      onClick={onSelect}
      className={cn(
        "relative flex flex-col justify-between overflow-hidden rounded-2xl border transition-all duration-300 scroll-mt-24 cursor-pointer select-none",
        isDark
          ? "bg-[#121214] border-gray-800 text-white shadow-xl ring-2 ring-[#1c7d2e]/30 scale-[1.01]"
          : "bg-white border-gray-200/80 text-gray-900 shadow-xs hover:shadow-md hover:border-gray-300",
        className
      )}
    >
      {/* Anchor aliases so both legacy (#habitation, #gas, #electrical, #damp) and slug links scroll cleanly */}
      {service.id === "motorhome-habitation-check" && <span id="habitation" className="scroll-mt-24 sr-only" />}
      {service.id === "gas-safety-checks" && <span id="gas" className="scroll-mt-24 sr-only" />}
      {service.id === "electrical-checks" && <span id="electrical" className="scroll-mt-24 sr-only" />}
      {(service.id === "water-damp" || service.id === "water-damp-checks") && (
        <span id="damp" className="scroll-mt-24 sr-only" />
      )}

      {/* Top Green Accent Bar (Figma node 440:406: 4px height inset) */}
      <div className="px-6 sm:px-7 pt-3">
        <div className="h-1 w-full rounded-full bg-[#1c7d2e]" />
      </div>

      <div className="flex flex-col justify-between flex-1 p-6 sm:p-7 pt-5">
        <div>
          {/* Header: Icon + Title & Subtitle */}
          <div className="flex items-start gap-4">
            <div
              className={cn(
                "flex h-[52px] w-[52px] shrink-0 items-center justify-center rounded-2xl",
                isDark ? "bg-white/10" : "bg-[#EAF5EC]"
              )}
            >
              <Image
                src={service.iconSrc}
                alt={service.iconAlt || service.title}
                width={26}
                height={26}
                unoptimized
                className="h-[26px] w-[26px] object-contain"
              />
            </div>

            <div className="flex flex-col">
              <h3
                className={cn(
                  "text-xl sm:text-2xl font-bold tracking-tight leading-snug",
                  isDark ? "text-white" : "text-gray-900"
                )}
              >
                {service.title}
              </h3>
              <p
                className={cn(
                  "mt-1 text-xs sm:text-sm",
                  isDark ? "text-white/60" : "text-gray-500"
                )}
              >
                {service.subtitle}
              </p>
            </div>
          </div>

          {/* Feature Checklist */}
          <ul className="mt-6 flex flex-col gap-2.5 py-4 border-t border-border/10">
            {service.features.map((feature) => (
              <ChecklistItem
                key={feature}
                label={feature}
                variant="simple"
                inverted={isDark}
              />
            ))}
          </ul>
        </div>

        <div>
          {/* Pricing Block */}
          <div className="mt-4 pt-2">
            <span
              className={cn(
                "text-2xl sm:text-3xl font-extrabold tracking-tight",
                isDark ? "text-white" : "text-gray-900"
              )}
            >
              {service.price}
            </span>
          </div>

          {/* Action Button */}
          <div className="mt-6">
            <Button
              asChild
              className={cn(
                "w-full rounded-full py-3 h-12 text-xs font-semibold uppercase tracking-wider transition-all",
                isDark
                  ? "bg-[#1c7d2e] text-white hover:bg-[#1c7d2e]/90 shadow-sm"
                  : "bg-[#121214] text-white hover:bg-black shadow-xs"
              )}
            >
              <Link href={service.buttonHref}>{service.buttonText}</Link>
            </Button>
          </div>
        </div>
      </div>
    </div>
  );
}
