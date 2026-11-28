/**
 * @file src/components/dashboard/referral-badge.tsx
 * @description Referral pill badge displayed on engineer job rows and detail screens matching Figma node-id=777-3243.
 */

import { cn } from "@/lib/utils";

export interface ReferralBadgeProps {
  /** Optional label text; defaults to "REFERRAL". */
  label?: string;
  /** Optional additional CSS classes. */
  className?: string;
}

/**
 * Renders a green pill badge indicating an engineer referral job.
 */
export function ReferralBadge({
  label = "REFERRAL",
  className,
}: ReferralBadgeProps) {
  return (
    <span
      className={cn(
        "inline-flex items-center justify-center rounded-full border border-[#1c7d2e] bg-[#eef7ee] px-2.5 py-0.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#1c7d2e] shrink-0 leading-tight select-none",
        className
      )}
    >
      {label}
    </span>
  );
}
