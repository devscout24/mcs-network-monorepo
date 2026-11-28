/**
 * @file src/components/dashboard/earnings-overview-banner.tsx
 * @description Payout balance card matching Figma node-id=777-3316.
 */

import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

export interface EarningsOverviewBannerProps {
  availableAmount?: number;
  onRequestPayout?: () => void;
  className?: string;
}

export function EarningsOverviewBanner({
  availableAmount = 412.0,
  onRequestPayout,
  className,
}: EarningsOverviewBannerProps) {
  return (
    <div
      className={cn(
        "bg-[#0b1f3a] text-white rounded-2xl p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-xs",
        className
      )}
    >
      <div>
        <p className="text-xs font-bold text-[#4ade80] uppercase tracking-wider">
          AVAILABLE FOR PAYOUT
        </p>
        <p className="text-3xl sm:text-[36px] font-extrabold tracking-tight text-white mt-1.5 leading-tight">
          £{availableAmount.toFixed(2)}
        </p>
      </div>

      <Button
        type="button"
        onClick={onRequestPayout}
        className="rounded-full bg-[#1c7d2e] hover:bg-[#166524] text-white font-semibold text-sm h-12 px-8 shadow-xs shrink-0 w-full sm:w-auto transition-colors"
      >
        Request Payout
      </Button>
    </div>
  );
}
