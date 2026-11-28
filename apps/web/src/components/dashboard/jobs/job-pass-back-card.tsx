/**
 * @file src/components/dashboard/jobs/job-pass-back-card.tsx
 * @description Referral job pass back confirmation card matching Figma node-id=777-3243.
 */

"use client";

import React from "react";
import { ChevronLeft, Check } from "lucide-react";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import type { EngineerJob } from "@/interface/dashboard";

export interface JobPassBackCardProps {
  job: EngineerJob;
  onBack: () => void;
  className?: string;
}

export function JobPassBackCard({ job, onBack, className }: JobPassBackCardProps) {
  return (
    <div className={cn("space-y-6 w-full max-w-[1110px] animate-in fade-in duration-200", className)}>
      {/* Top Header Breadcrumb matching Figma */}
      <div className="flex items-center gap-3">
        <button
          type="button"
          onClick={onBack}
          className="w-10 h-10 rounded-full border border-slate-200 bg-white flex items-center justify-center text-[#111113] hover:bg-slate-50 transition-colors shadow-xs cursor-pointer"
          aria-label="Back to My Jobs"
        >
          <ChevronLeft className="w-4 h-4" />
        </button>
        <span className="text-sm font-medium text-[#44444a]">
          My Jobs / {job.serviceTitle}
        </span>
      </div>

      {/* Pass Back Confirmation State matching Figma wiring */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-8 sm:p-12 text-center shadow-xs">
        <div className="w-12 h-12 rounded-full bg-[#eef7ee] text-[#1c7d2e] flex items-center justify-center mx-auto mb-4">
          <Check className="w-6 h-6 stroke-[2.5]" />
        </div>
        <h2 className="text-xl sm:text-2xl font-bold text-[#111113]">
          Referral Job Passed Back
        </h2>
        <p className="text-sm text-[#6b7280] max-w-md mx-auto mt-2 leading-relaxed">
          The referral job for <span className="font-semibold text-[#111113]">{job.customerName}</span> has been passed back to the MCS Network and will be reassigned to another certified engineer.
        </p>
        <div className="mt-6 flex items-center justify-center gap-3">
          <Button
            type="button"
            onClick={onBack}
            className="rounded-full bg-[#1c7d2e] hover:bg-[#166524] text-white font-semibold text-sm px-8 h-11 shadow-xs cursor-pointer"
          >
            Back to My Jobs
          </Button>
        </div>
      </div>
    </div>
  );
}
