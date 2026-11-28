/**
 * @file src/components/booking/booking-header.tsx
 * @description Standardized header for each step in the booking wizard.
 */

import { cn } from "@/lib/utils";

export interface BookingHeaderProps {
  eyebrow: string;
  title: string;
  subtitle: string;
  className?: string;
}

/**
 * Centered step header with eyebrow badge, bold title, and descriptive subtitle.
 */
export function BookingHeader({
  eyebrow,
  title,
  subtitle,
  className,
}: BookingHeaderProps) {
  return (
    <header className={cn("text-center max-w-2xl mx-auto px-4 pt-6 pb-2", className)}>
      <p className="text-[11px] sm:text-xs font-bold tracking-widest text-primary uppercase">
        {eyebrow}
      </p>
      <h1 className="text-3xl sm:text-4xl lg:text-[40px] font-extrabold tracking-tight text-foreground mt-2">
        {title}
      </h1>
      <p className="text-sm sm:text-base text-muted-foreground mt-2 leading-relaxed max-w-xl mx-auto">
        {subtitle}
      </p>
    </header>
  );
}
