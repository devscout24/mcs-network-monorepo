/**
 * @file src/components/dashboard/job-row-card.tsx
 * @description Job row card for Accepted, In Progress, and Completed tabs matching Figma node-id=777-3557 & 777-3566.
 */

import { useState } from "react";
import Link from "next/link";
import { FileDown, Loader2 } from "lucide-react";
import { toast } from "sonner";
import { ReferralBadge } from "./referral-badge";
import { cn } from "@/lib/utils";
import type { EngineerJob } from "@/interface/dashboard";
import { inspectionService } from "@/lib/api/services/inspection.service";

export interface JobRowCardProps {
  job: EngineerJob;
  onView?: (jobId: string) => void;
  className?: string;
}

export function JobRowCard({ job, onView, className }: JobRowCardProps) {
  const [isDownloading, setIsDownloading] = useState(false);

  const handleDownloadPdf = async (e: React.MouseEvent) => {
    e.stopPropagation();
    try {
      setIsDownloading(true);
      await inspectionService.downloadInspectionPdf(job.id);
      toast.success("Inspection report downloaded successfully.");
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to download PDF";
      toast.error(msg);
    } finally {
      setIsDownloading(false);
    }
  };

  const statusConfig = {
    new: {
      bg: "bg-blue-50 text-blue-700",
      label: "New",
    },
    accepted: {
      bg: "bg-[#fef3c7] text-[#b45309]",
      label: "Accepted",
    },
    in_progress: {
      bg: "bg-[#e6f9ed] text-[#16a34a]",
      label: "In Progress",
    },
    completed: {
      bg: "bg-slate-100 text-slate-700",
      label: "Completed",
    },
    declined: {
      bg: "bg-red-50 text-red-700",
      label: "Declined",
    },
    quote_sent: {
      bg: "bg-blue-50 text-blue-700 border border-blue-200",
      label: "Quote sent",
    },
    quote_declined: {
      bg: "bg-rose-50 text-rose-700 border border-rose-200",
      label: "Quote declined",
    },
    quote_paid: {
      bg: "bg-[#e6f9ed] text-[#16a34a] border border-[#bde7c7]",
      label: "Book the repair",
    },
    repair_booked: {
      bg: "bg-slate-100 text-slate-800 border border-slate-200",
      label: "Booked",
    },
    awaiting_mcs_signoff: {
      bg: "bg-amber-50 text-amber-800 border border-amber-200",
      label: "MCS check",
    },
    signed_off: {
      bg: "bg-emerald-50 text-emerald-800 border border-emerald-200",
      label: "Signed off",
    },
  }[job.repairPhase && job.repairPhase !== "none" ? job.repairPhase : job.status] || {
    bg: "bg-slate-100 text-slate-700",
    label: job.status,
  };

  // Determine subtitle based on repair phase (Figma S1, S3, Figure 14)
  let displaySubtitle = job.dateTime;
  if (job.isRepair && job.repairPhase) {
    const qRef = job.latestRepairQuote?.quote_reference || "Q-1";
    if (job.repairPhase === "quote_paid") {
      displaySubtitle = `Quote ${qRef} paid • Choose a date and time frame`;
    } else if (job.repairPhase === "quote_sent") {
      displaySubtitle = `Quote ${qRef} sent • Waiting for the customer to accept and pay`;
    } else if (job.repairPhase === "quote_declined") {
      displaySubtitle = `${job.customerName} declined quote ${qRef} • Send a new version if you want to`;
    } else if (job.repairPhase === "repair_booked") {
      displaySubtitle = `Repair booked • ${job.dateTime}`;
    } else if (job.repairPhase === "awaiting_mcs_signoff") {
      displaySubtitle = "Proof submitted • MCS Network is checking the repair";
    }
  }

  return (
    <div
      className={cn(
        "p-5 sm:px-6 sm:py-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 hover:bg-slate-50/50 transition-colors",
        className
      )}
    >
      {/* Job Details */}
      <div>
        <div className="flex items-center gap-2 flex-wrap">
          <h3 className="text-sm font-bold text-[#111113]">
            {job.serviceTitle} — {job.customerName}
          </h3>
          {job.isReferral && <ReferralBadge />}
        </div>
        <p className="text-xs text-[#6b7280] mt-0.5">
          {displaySubtitle}
        </p>
      </div>

      {/* Price, Badge, and Action Link */}
      <div className="flex items-center justify-between sm:justify-end gap-4 sm:gap-5 shrink-0 pt-2 sm:pt-0">
        <span className="text-sm font-bold text-[#111113]">
          £{job.price.toFixed(2)}
        </span>

        <span className={cn("px-3 py-1 rounded-full text-xs font-semibold", statusConfig.bg)}>
          {statusConfig.label}
        </span>

        {job.status === "completed" && (
          <button
            type="button"
            onClick={handleDownloadPdf}
            disabled={isDownloading}
            className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors cursor-pointer disabled:opacity-50"
            title="Download Inspection Certificate (PDF)"
          >
            {isDownloading ? (
              <Loader2 className="w-3 h-3 animate-spin text-[#16a34a]" />
            ) : (
              <FileDown className="w-3 h-3 text-[#16a34a]" />
            )}
            <span>PDF</span>
          </button>
        )}

        {/* Dynamic Action Link (Figma S1, S3, Figure 14) */}
        {job.isRepair && job.repairPhase === "quote_paid" ? (
          <Link
            href={`/dashboard/jobs/${job.id}/book-repair`}
            className="inline-flex items-center gap-1 text-sm font-bold text-[#16a34a] hover:underline"
          >
            Book the repair &rarr;
          </Link>
        ) : job.isRepair && job.repairPhase === "quote_declined" ? (
          <Link
            href={`/dashboard/jobs/${job.id}/repair-quote`}
            className="inline-flex items-center gap-1 text-sm font-bold text-rose-700 hover:underline"
          >
            Edit quote &rarr;
          </Link>
        ) : job.isRepair && job.repairPhase === "repair_booked" ? (
          <Link
            href={`/dashboard/jobs/${job.id}/repair-proof`}
            className="inline-flex items-center gap-1 text-sm font-bold text-[#16a34a] hover:underline"
          >
            Submit proof &rarr;
          </Link>
        ) : onView ? (
          <button
            type="button"
            onClick={() => onView(job.id)}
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
}
