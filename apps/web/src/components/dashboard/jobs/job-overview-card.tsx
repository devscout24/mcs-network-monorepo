/**
 * @file src/components/dashboard/jobs/job-overview-card.tsx
 * @description Job overview, referral flyer banner, and customer contact card matching Figma.
 */

"use client";

import React from "react";
import { MapPin } from "lucide-react";
import { ReferralBadge } from "../referral-badge";
import { cn } from "@/lib/utils";
import type { EngineerJob } from "@/interface/dashboard";

export interface JobOverviewCardProps {
  job: EngineerJob;
  statusBadge: {
    badgeBg: string;
    label: string;
  };
}

export function JobOverviewCard({ job, statusBadge }: JobOverviewCardProps) {
  return (
    <>
      {/* Card 1: Job Overview with Green Outline Border matching Figma */}
      <div className="bg-white border border-[#1c7d2e] rounded-2xl p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div className="flex items-center gap-2.5 flex-wrap">
            <h2 className="text-xl sm:text-2xl font-bold text-[#111113]">
              {job.serviceTitle}
            </h2>
            {job.isReferral && <ReferralBadge />}
          </div>
          <p className="text-xs sm:text-sm text-[#6b7280] mt-1">
            {job.dateTime}
          </p>
        </div>

        <span className={cn("px-3.5 py-1 rounded-full text-xs font-semibold w-fit", statusBadge.badgeBg)}>
          {statusBadge.label}
        </span>
      </div>

      {/* Flyer Booking Banner matching Figma node-id=1186-2596 */}
      {(job.isFlyerBooking || job.isReferral) && (
        <div className="bg-[#eef7ee] border border-[#1c7d2e] rounded-2xl p-6 shadow-xs space-y-1.5 animate-in fade-in duration-150">
          <span className="inline-block rounded-full bg-[#1c7d2e] px-2.5 py-0.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-white select-none">
            FLYER BOOKING
          </span>
          <h3 className="text-sm sm:text-base font-bold text-[#111113]">
            This customer booked through your QR link
          </h3>
          <p className="text-xs sm:text-sm text-[#44444a] leading-relaxed">
            The job is offered to you first. Accept it, or pass it back so another MCS engineer can take it. Nothing changes to your payout.
          </p>
        </div>
      )}

      {/* Card 2: Customer Card matching Figma */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 shadow-xs">
        <h3 className="text-base font-bold text-[#111113] mb-4">
          Customer
        </h3>

        <div className="flex items-start gap-4">
          <div className="w-11 h-11 rounded-full bg-[#0b1f3a] text-white font-bold text-sm flex items-center justify-center shrink-0">
            {job.customerInitials || "CU"}
          </div>

          <div className="space-y-0.5">
            <p className="text-sm font-bold text-[#111113] leading-tight">
              {job.customerName}
            </p>
            <p className="text-xs text-[#6b7280]">
              {job.customerPhone}
            </p>
          </div>
        </div>

        <div className="mt-4 pt-1 flex items-center gap-1.5 text-xs text-[#6b7280]">
          <MapPin className="w-4 h-4 text-[#6b7280] shrink-0" />
          <span>{job.address}</span>
        </div>
      </div>
    </>
  );
}
