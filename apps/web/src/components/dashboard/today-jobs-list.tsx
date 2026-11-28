/**
 * @file src/components/dashboard/today-jobs-list.tsx
 * @description Today's Jobs list card matching Figma node-id=777-3178.
 */

import Link from "next/link";
import { Calendar } from "lucide-react";
import { ReferralBadge } from "./referral-badge";
import { cn } from "@/lib/utils";
import type { EngineerJob } from "@/interface/dashboard";

export interface TodayJobsListProps {
  jobs: readonly EngineerJob[];
  onViewJob?: (jobId: string) => void;
  className?: string;
}

function getStatusBadge(status?: string) {
  switch (status) {
    case "new":
      return {
        label: "New Offer",
        className: "bg-blue-50 text-blue-700 border border-blue-200/80",
      };
    case "accepted":
      return {
        label: "Accepted",
        className: "bg-amber-50 text-amber-700 border border-amber-200/80",
      };
    case "in_progress":
      return {
        label: "In Progress",
        className: "bg-[#e6f9ed] text-[#16a34a] border border-[#16a34a]/20",
      };
    case "completed":
      return {
        label: "Completed",
        className: "bg-slate-100 text-slate-700 border border-slate-200",
      };
    case "declined":
      return {
        label: "Declined",
        className: "bg-rose-50 text-rose-700 border border-rose-200",
      };
    case "cancelled":
      return {
        label: "Cancelled",
        className: "bg-slate-100 text-slate-500 border border-slate-200",
      };
    default:
      return {
        label: "Scheduled",
        className: "bg-slate-100 text-slate-700 border border-slate-200",
      };
  }
}

export function TodayJobsList({ jobs, onViewJob, className }: TodayJobsListProps) {
  if (jobs.length === 0) {
    return (
      <div
        className={cn(
          "bg-white border border-[#edf1f3] rounded-2xl p-8 text-center shadow-xs flex flex-col items-center justify-center",
          className
        )}
      >
        <div className="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 mb-3">
          <Calendar className="w-6 h-6" />
        </div>
        <h3 className="text-sm font-bold text-[#111113]">No jobs scheduled for today</h3>
        <p className="text-xs text-[#6b7280] mt-1 max-w-sm">
          When new motorhome and caravan appointments are dispatched to your area, they will appear here.
        </p>
      </div>
    );
  }

  return (
    <div className={cn("bg-white border border-[#edf1f3] rounded-2xl shadow-xs overflow-hidden", className)}>
      <div className="divide-y divide-[#edf1f3]">
        {jobs.map((job) => {
          const badge = getStatusBadge(job.status);

          return (
            <div
              key={job.id}
              className="p-5 sm:px-6 sm:py-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 hover:bg-slate-50/50 transition-colors"
            >
              {/* Time and details */}
              <div className="flex items-start sm:items-center gap-4 sm:gap-6">
                <span className="text-sm font-bold text-[#111113] w-24 shrink-0">
                  {job.timeSlot}
                </span>

                <div>
                  <div className="flex items-center gap-2 flex-wrap">
                    <h3 className="text-sm font-bold text-[#111113]">
                      {job.serviceTitle} — {job.customerName}
                    </h3>
                    {job.isReferral && <ReferralBadge />}
                  </div>
                  <p className="text-xs text-[#6b7280] mt-0.5">
                    {job.address}
                  </p>
                </div>
              </div>

              {/* Status pill and View action */}
              <div className="flex items-center justify-between sm:justify-end gap-5 shrink-0 pt-2 sm:pt-0">
                <span
                  className={cn(
                    "px-3 py-1 rounded-full text-xs font-semibold",
                    badge.className
                  )}
                >
                  {badge.label}
                </span>

                {onViewJob ? (
                  <button
                    type="button"
                    onClick={() => onViewJob(job.id)}
                    className="inline-flex items-center gap-1 text-sm font-semibold text-[#16a34a] hover:underline cursor-pointer"
                  >
                    View &rarr;
                  </button>
                ) : (
                  <Link
                    href={`/dashboard/jobs/${job.id}`}
                    className="inline-flex items-center gap-1 text-sm font-semibold text-[#16a34a] hover:underline"
                  >
                    View &rarr;
                  </Link>
                )}
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}
