import Image from "next/image";
import { cn } from "@/lib/utils";
import type { TrainingBenefitItem } from "@/interface/training";

/**
 * Props for the {@link TrainingBenefitCard} component.
 */
export interface TrainingBenefitCardProps {
  /** Benefit data item received dynamically from CMS. */
  item: TrainingBenefitItem;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders a single benefit highlight on the Engineer Training page.
 * Implements Figma node 502:6406 with 56x56 SVG icon, bold headline, and descriptive copy.
 */
export function TrainingBenefitCard({
  item,
  className,
}: TrainingBenefitCardProps) {
  return (
    <div className={cn("flex flex-col items-start text-left", className)}>
      {/* 56x56 Rounded Icon Container (Figma node 502:6407: light green rounded box) */}
      <div className="h-14 w-14 rounded-2xl bg-primary/10 flex items-center justify-center shrink-0 mb-5">
        <Image
          src={item.iconSrc}
          alt={item.iconAlt || item.title}
          width={32}
          height={32}
          unoptimized
          className="h-7 w-7 object-contain"
        />
      </div>

      {/* Headline (Figma node 502:6409) */}
      <h3 className="text-xl font-bold text-foreground leading-snug">
        {item.title}
      </h3>

      {/* Description (Figma node 502:6410) */}
      <p className="mt-2.5 text-sm sm:text-base text-muted-foreground leading-relaxed">
        {item.description}
      </p>
    </div>
  );
}
