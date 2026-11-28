"use client";

import React from "react";
import Link from "next/link";
import { Loader2, FileSpreadsheet, Wrench } from "lucide-react";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import type { EngineerJob } from "@/interface/dashboard";
import { JobCustomerReviewCard } from "./job-customer-review-card";

interface JobActionButtonsProps {
  job: EngineerJob;
  isCompleting: boolean;
  onAccept: () => void;
  onDecline: () => void;
  onPassBack: () => void;
  onStart: () => void;
  onComplete: () => void;
  onReportIssue?: (jobId: string) => void;
}

export function JobActionButtons({
  job,
  isCompleting,
  onAccept,
  onDecline,
  onPassBack,
  onStart,
  onComplete,
  onReportIssue,
}: JobActionButtonsProps) {
  if (job.status === "new") {
    return (
      <div className="flex items-center gap-3">
        <Button
          type="button"
          variant="outline"
          onClick={job.isReferral ? onPassBack : onDecline}
          className="rounded-full border border-slate-200 text-[#111113] font-semibold text-sm px-8 h-12 hover:bg-slate-50 shadow-none cursor-pointer"
        >
          {job.isReferral ? "Pass Back" : "Decline"}
        </Button>
        <Button
          type="button"
          onClick={onAccept}
          className="rounded-full bg-[#1c7d2e] hover:bg-[#166524] text-white font-semibold text-sm px-8 h-12 shadow-xs cursor-pointer"
        >
          Accept Job
        </Button>
      </div>
    );
  }

  if (job.isRepair) {
    const phase = job.repairPhase || job.status;

    if (phase === "completed" || phase === "signed_off") {
      return (
        <div className="space-y-6">
          <div className="bg-[#F0FDF4] border border-[#86EFAC] text-[#15803D] rounded-2xl px-5 py-4 text-sm font-semibold flex items-center justify-between flex-wrap gap-3 shadow-xs">
            <span>
              Repair verified & signed off by senior MCS admin. Funds released to earnings ledger.
            </span>
          </div>
          <JobCustomerReviewCard
            customerName={job.customerName}
            customerReview={job.customerReview}
          />
        </div>
      );
    }

    if (phase === "awaiting_mcs_signoff") {
      return (
        <div className="flex items-center gap-3 flex-wrap">
          <div className="px-5 py-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
            Video & photo proof submitted • Awaiting Senior MCS Admin check & sign-off
          </div>
          <Button
            type="button"
            variant="outline"
            onClick={() => onReportIssue?.(job.id)}
            className="rounded-full border border-slate-200 text-[#111113] font-semibold text-sm px-8 h-12 hover:bg-slate-50 shadow-none cursor-pointer"
          >
            Report an Issue
          </Button>
        </div>
      );
    }

    if (phase === "repair_booked") {
      return (
        <div className="flex items-center gap-3 flex-wrap">
          <Link
            href={`/dashboard/jobs/${job.id}/repair-proof`}
            className="inline-flex items-center justify-center gap-2 rounded-full bg-[#1c7d2e] hover:bg-[#166524] text-white font-bold text-sm px-8 h-12 shadow-xs cursor-pointer transition-colors"
          >
            <Wrench className="w-4 h-4 text-white" />
            <span>Repair done: submit proof</span>
          </Link>
          <Button
            type="button"
            variant="outline"
            onClick={() => onReportIssue?.(job.id)}
            className="rounded-full border border-slate-200 text-[#111113] font-semibold text-sm px-8 h-12 hover:bg-slate-50 shadow-none cursor-pointer"
          >
            Report an Issue
          </Button>
        </div>
      );
    }

    if (phase === "quote_paid") {
      return (
        <div className="flex items-center gap-3 flex-wrap">
          <Link
            href={`/dashboard/jobs/${job.id}/book-repair`}
            className="inline-flex items-center justify-center gap-2 rounded-full bg-[#1c7d2e] hover:bg-[#166524] text-white font-bold text-sm px-8 h-12 shadow-xs cursor-pointer transition-colors"
          >
            <span>Book the repair</span>
          </Link>
          <Button
            type="button"
            variant="outline"
            onClick={() => onReportIssue?.(job.id)}
            className="rounded-full border border-slate-200 text-[#111113] font-semibold text-sm px-8 h-12 hover:bg-slate-50 shadow-none cursor-pointer"
          >
            Report an Issue
          </Button>
        </div>
      );
    }

    if (phase === "quote_declined") {
      return (
        <div className="flex items-center gap-3 flex-wrap">
          <Link
            href={`/dashboard/jobs/${job.id}/repair-quote`}
            className="inline-flex items-center justify-center gap-2 rounded-full bg-[#DC2626] hover:bg-[#B91C1C] text-white font-bold text-sm px-8 h-12 shadow-xs cursor-pointer transition-colors"
          >
            <span>Edit Quote as Version 2</span>
          </Link>
          <Button
            type="button"
            variant="outline"
            onClick={() => onReportIssue?.(job.id)}
            className="rounded-full border border-slate-200 text-[#111113] font-semibold text-sm px-8 h-12 hover:bg-slate-50 shadow-none cursor-pointer"
          >
            Report an Issue
          </Button>
        </div>
      );
    }

    if (phase === "quote_sent") {
      return (
        <div className="flex items-center gap-3 flex-wrap">
          <Link
            href={`/dashboard/jobs/${job.id}/repair-quote`}
            className="inline-flex items-center justify-center gap-2 rounded-full bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-sm px-8 h-12 shadow-xs cursor-pointer transition-colors"
          >
            <span>Review Sent Quote</span>
          </Link>
          <Button
            type="button"
            variant="outline"
            onClick={() => onReportIssue?.(job.id)}
            className="rounded-full border border-slate-200 text-[#111113] font-semibold text-sm px-8 h-12 hover:bg-slate-50 shadow-none cursor-pointer"
          >
            Report an Issue
          </Button>
        </div>
      );
    }

    // Default / quote_draft: Make a quote
    return (
      <div className="flex items-center gap-3 flex-wrap">
        <Link
          href={`/dashboard/jobs/${job.id}/repair-quote`}
          className="inline-flex items-center justify-center gap-2 rounded-full bg-[#1c7d2e] hover:bg-[#166524] text-white font-bold text-sm px-8 h-12 shadow-xs cursor-pointer transition-colors"
        >
          <Wrench className="w-4 h-4 text-white" />
          <span>Make a quote</span>
        </Link>
        <Button
          type="button"
          variant="outline"
          onClick={() => onReportIssue?.(job.id)}
          className="rounded-full border border-slate-200 text-[#111113] font-semibold text-sm px-8 h-12 hover:bg-slate-50 shadow-none cursor-pointer"
        >
          Report an Issue
        </Button>
      </div>
    );
  }

  if (job.status === "accepted") {
    const isRepair = job.serviceTitle?.toLowerCase().includes("repair");
    return (
      <div className="flex items-center gap-3">
        <Button
          type="button"
          onClick={onStart}
          className="rounded-full bg-[#1c7d2e] hover:bg-[#166524] text-white font-semibold text-sm px-8 h-12 shadow-xs cursor-pointer flex items-center gap-2"
        >
          {!isRepair && <FileSpreadsheet className="w-4 h-4" />}
          <span>{isRepair ? "Start Job" : "Start Inspection"}</span>
        </Button>
        <Button
          type="button"
          variant="outline"
          onClick={() => onReportIssue?.(job.id)}
          className="rounded-full border border-slate-200 text-[#111113] font-semibold text-sm px-8 h-12 hover:bg-slate-50 shadow-none cursor-pointer"
        >
          Report an Issue
        </Button>
      </div>
    );
  }

  const isRepair = job.serviceTitle?.toLowerCase().includes("repair");

  return (
    <div className="flex flex-col sm:flex-row sm:items-center gap-3 flex-wrap">
      {!isRepair && (
        <Link
          href={`/dashboard/jobs/${job.id}/inspection`}
          className="inline-flex items-center justify-center gap-2 rounded-full bg-[#1c7d2e] hover:bg-[#166524] text-white font-bold text-sm px-8 h-12 shadow-xs cursor-pointer transition-colors"
        >
          <FileSpreadsheet className="w-4 h-4" />
          <span>Resume Inspection</span>
        </Link>
      )}
      <Link
        href={`/dashboard/jobs/${job.id}/repair-quote`}
        className={cn(
          "inline-flex items-center justify-center gap-2 rounded-full font-bold text-sm px-6 h-12 shadow-xs cursor-pointer transition-colors",
          isRepair
            ? "bg-[#1c7d2e] hover:bg-[#166524] text-white"
            : "border border-[#CBD5E1] bg-white text-[#0F172A] hover:bg-slate-50"
        )}
      >
        <Wrench className={cn("w-4 h-4", isRepair ? "text-white" : "text-[#15803D]")} />
        <span>{isRepair ? "Open Repair Form" : "Repair Quote"}</span>
      </Link>
      {isRepair && (
        <Button
          type="button"
          onClick={onComplete}
          disabled={isCompleting}
          className="rounded-full bg-[#1c7d2e] hover:bg-[#166524] text-white font-semibold text-sm px-8 h-12 shadow-xs cursor-pointer disabled:opacity-50 flex items-center gap-2"
        >
          {isCompleting ? (
            <>
              <Loader2 className="w-4 h-4 animate-spin" />
              <span>Completing...</span>
            </>
          ) : (
            <span>Mark as Complete</span>
          )}
        </Button>
      )}
      <Button
        type="button"
        variant="outline"
        onClick={() => onReportIssue?.(job.id)}
        className="rounded-full border border-slate-200 text-[#111113] font-semibold text-sm px-8 h-12 hover:bg-slate-50 shadow-none cursor-pointer"
      >
        Report an Issue
      </Button>
    </div>
  );
}
