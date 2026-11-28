/**
 * @file src/components/booking/booking-engineer-card.tsx
 * @description Dedicated engineer callout card displayed at Step 1 when booking via QR code or direct link.
 * Matches Figma node-id=1186-9311.
 */

import Image from "next/image";
import type { BookingAssignedEngineer } from "@/interface/booking";
import { cn } from "@/lib/utils";

export interface BookingEngineerCardProps {
  engineer?: BookingAssignedEngineer | null;
  className?: string;
}

/**
 * Renders the "YOU'RE BOOKING WITH" engineer highlight banner on Step 1 of the booking wizard.
 * Displays engineer photo, name, credentials/bio, and the priority assignment guarantee notice.
 */
export function BookingEngineerCard({
  engineer,
  className,
}: BookingEngineerCardProps) {
  if (!engineer) return null;
  return (
    <aside
      aria-label="Assigned Engineer Profile"
      className={cn(
        "w-full bg-[#f8fdf9] dark:bg-emerald-950/20 border border-[#1c7d2e] dark:border-primary/60 rounded-2xl p-4 sm:p-5 mb-6 transition-all duration-200 shadow-sm",
        className
      )}
    >
      {/* Top Profile Row */}
      <div className="flex items-start sm:items-center gap-3.5 sm:gap-4">
        {/* Avatar */}
        <div className="relative w-12 h-12 sm:w-14 sm:h-14 rounded-full overflow-hidden shrink-0 border-2 border-primary/30 shadow-xs">
          <Image
            src={engineer.avatarUrl || "/images/tom-mitchell.png"}
            alt={engineer.name}
            width={56}
            height={56}
            className="w-full h-full object-cover"
            priority
          />
        </div>

        {/* Name and Credentials */}
        <div className="flex-1 min-w-0">
          <p className="text-[10px] sm:text-[11px] font-bold tracking-wider text-primary uppercase">
            {engineer.eyebrow}
          </p>
          <h2 className="text-base sm:text-lg font-extrabold text-foreground tracking-tight leading-tight mt-0.5">
            {engineer.name}
          </h2>
          <p className="text-xs sm:text-[13px] text-muted-foreground mt-0.5 leading-relaxed">
            {engineer.bio}
          </p>
        </div>
      </div>

      {/* Yellow/Amber Priority Fallback Notice */}
      <div className="mt-3 sm:mt-3.5 bg-[#fef9ec] dark:bg-amber-950/40 border border-[#fde68a] dark:border-amber-900/40 rounded-xl px-3.5 py-2">
        <p className="text-[11px] sm:text-xs text-[#92400e] dark:text-amber-200 font-medium leading-relaxed">
          {engineer.fallbackNotice}
        </p>
      </div>
    </aside>
  );
}
