/**
 * @file src/components/dashboard/job-action-card.tsx
 * @description Actionable job row for New Jobs queue matching Figma node-id=777-3243, 777-3261 & 777-3268.
 */

import Link from "next/link";
import { Button } from "@/components/ui/button";
import { ReferralBadge } from "./referral-badge";
import { cn } from "@/lib/utils";
import type { EngineerJob } from "@/interface/dashboard";

export interface JobActionCardProps {
  job: EngineerJob;
  onAccept?: (jobId: string) => void;
  onDecline?: (jobId: string) => void;
  onPassBack?: (jobId: string) => void;
  onView?: (jobId: string) => void;
  className?: string;
}

export function JobActionCard({
  job,
  onAccept,
  onDecline,
  onPassBack,
  onView,
  className,
}: JobActionCardProps) {
  const handleNegativeAction = () => {
    if (job.isReferral && onPassBack) {
      onPassBack(job.id);
    } else {
      onDecline?.(job.id);
    }
  };

  return (
    <div
      className={cn(
        "p-5 sm:px-6 sm:py-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 hover:bg-slate-50/50 transition-colors",
        className
      )}
    >
      {/* Job Details */}
      <div>
        <div className="flex items-center gap-2 flex-wrap">
          {onView ? (
            <button
              type="button"
              onClick={() => onView(job.id)}
              className="text-sm font-bold text-[#111113] hover:text-[#1c7d2e] transition-colors text-left cursor-pointer"
            >
              {job.serviceTitle} — {job.customerName}
            </button>
          ) : (
            <Link
              href={`/dashboard/jobs/${job.id}`}
              className="text-sm font-bold text-[#111113] hover:text-[#1c7d2e] transition-colors"
            >
              {job.serviceTitle} — {job.customerName}
            </Link>
          )}

          {job.isReferral && <ReferralBadge />}
        </div>

        <p className="text-xs text-[#6b7280] mt-0.5">
          {job.dateTime}
        </p>
      </div>

      {/* Pricing & Action Buttons matching Figma */}
      <div className="flex items-center justify-between sm:justify-end gap-3 sm:gap-4 shrink-0 pt-2 sm:pt-0">
        <span className="text-sm font-bold text-[#111113] mr-1 sm:mr-2">
          £{job.price.toFixed(2)}
        </span>

        <Button
          type="button"
          variant="outline"
          onClick={handleNegativeAction}
          className="rounded-full px-5 sm:px-6 h-9 text-xs sm:text-sm font-semibold border-slate-200 text-[#111113] hover:bg-slate-50 shadow-none cursor-pointer"
        >
          {job.isReferral ? "Pass Back" : "Decline"}
        </Button>

        <Button
          type="button"
          onClick={() => onAccept?.(job.id)}
          className="rounded-full px-5 sm:px-6 h-9 text-xs sm:text-sm font-semibold bg-[#1c7d2e] hover:bg-[#166524] text-white shadow-xs cursor-pointer"
        >
          Accept
        </Button>
      </div>
    </div>
  );
}
