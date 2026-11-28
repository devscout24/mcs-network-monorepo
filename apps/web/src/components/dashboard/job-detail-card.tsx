/**
 * @file src/components/dashboard/job-detail-card.tsx
 * @description Job detail view matching Figma node-id=777-3275 (In Progress), 777-3457 (Accepted), 777-3498 (Completed), 777-3638 (New), and 777-3243 (Referral pass back).
 */

"use client";

import { useState, useEffect } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import {
  ChevronLeft,
  FileSpreadsheet,
  Download,
  Loader2,
  Wrench,
} from "lucide-react";
import { toast } from "sonner";
import { JobActionButtons } from "./job-action-buttons";
import { JobPassBackCard } from "./jobs/job-pass-back-card";
import { JobOverviewCard } from "./jobs/job-overview-card";
import { ReportIssueModal } from "./report-issue-modal";
import { cn } from "@/lib/utils";
import type { EngineerJob } from "@/interface/dashboard";
import { engineerDashboardService } from "@/lib/api/services/engineer-dashboard.service";
import { inspectionService } from "@/lib/api/services/inspection.service";
import { RepairJobFlowCard } from "./repair/repair-job-flow-card";

export interface JobDetailCardProps {
  job: EngineerJob;
  onBack?: () => void;
  onAcceptJob?: (jobId: string) => void;
  onDeclineJob?: (jobId: string) => void;
  onPassBackJob?: (jobId: string) => void;
  onStartJob?: (jobId: string) => void;
  onCompleteJob?: (jobId: string) => void;
  onReportIssue?: (jobId: string) => void;
  className?: string;
}

export function JobDetailCard({
  job: initialJob,
  onBack,
  onAcceptJob,
  onDeclineJob,
  onPassBackJob,
  onStartJob,
  onCompleteJob,
  onReportIssue,
  className,
}: JobDetailCardProps) {
  const router = useRouter();

  const [currentJob, setCurrentJob] = useState<EngineerJob>(initialJob);
  const [isPassedBack, setIsPassedBack] = useState(false);
  const [isCompleting, setIsCompleting] = useState(false);
  const [isStartingInspection, setIsStartingInspection] = useState(false);
  const [isIssueModalOpen, setIsIssueModalOpen] = useState(false);
  const [isDownloadingPdf, setIsDownloadingPdf] = useState(false);

  const handleDownloadInspectionPdf = async () => {
    try {
      setIsDownloadingPdf(true);
      await inspectionService.downloadInspectionPdf(currentJob.id);
      toast.success("Inspection report downloaded successfully.");
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to download PDF";
      toast.error(msg);
    } finally {
      setIsDownloadingPdf(false);
    }
  };

  useEffect(() => {
    setCurrentJob(initialJob);
  }, [initialJob]);

  const handleBack = () => {
    if (onBack) {
      onBack();
    } else if (currentJob.status === "completed" || currentJob.repairPhase === "signed_off") {
      router.push("/dashboard/jobs?tab=completed");
    } else if (currentJob.status === "in_progress" || currentJob.repairPhase === "awaiting_mcs_signoff") {
      router.push("/dashboard/jobs?tab=in_progress");
    } else if (currentJob.status !== "new") {
      router.push("/dashboard/jobs?tab=accepted");
    } else {
      router.push("/dashboard/jobs");
    }
  };

  const handleAccept = async () => {
    try {
      if (!currentJob.id.startsWith("job-")) {
        await engineerDashboardService.acceptJob(currentJob.id);
      }
      setCurrentJob((prev) => ({ ...prev, status: "accepted" }));
      toast.success("Job accepted! Added to your schedule.");
      onAcceptJob?.(currentJob.id);
    } catch {
      toast.error("Failed to accept job. Please try again.");
    }
  };

  const handleDecline = async () => {
    try {
      if (!currentJob.id.startsWith("job-")) {
        await engineerDashboardService.declineJob(currentJob.id);
      }
      setCurrentJob((prev) => ({ ...prev, status: "declined" }));
      toast.success("Job declined and released back to network.");
      onDeclineJob?.(currentJob.id);
      router.push("/dashboard/jobs");
    } catch {
      toast.error("Failed to decline job. Please try again.");
    }
  };

  const handlePassBack = async () => {
    try {
      if (!currentJob.id.startsWith("job-")) {
        await engineerDashboardService.declineJob(currentJob.id, "Passed back by engineer referral");
      }
      setCurrentJob((prev) => ({ ...prev, status: "declined" }));
      setIsPassedBack(true);
      toast.success("Referral job passed back to network.");
      onPassBackJob?.(currentJob.id);
      onDeclineJob?.(currentJob.id);
    } catch {
      toast.error("Failed to pass back job. Please try again.");
    }
  };

  const handleStart = async () => {
    try {
      if (!currentJob.id.startsWith("job-")) {
        await engineerDashboardService.startJob(currentJob.id);
      }
      setCurrentJob((prev) => ({ ...prev, status: "in_progress" }));
      toast.success("Job started! You can now proceed with the inspection checklist.");
      onStartJob?.(currentJob.id);
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to start job. Please try again.";
      toast.error(msg);
    }
  };

  const handleStartAndInspect = async () => {
    try {
      setIsStartingInspection(true);
      if (currentJob.status === "accepted") {
        if (!currentJob.id.startsWith("job-")) {
          await engineerDashboardService.startJob(currentJob.id);
        }
        setCurrentJob((prev) => ({ ...prev, status: "in_progress" }));
        toast.success("Job started! Entering inspection form.");
        onStartJob?.(currentJob.id);
      }
      router.push(`/dashboard/jobs/${currentJob.id}/inspection`);
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to start job";
      toast.error(msg);
    } finally {
      setIsStartingInspection(false);
    }
  };

  const handleComplete = async () => {
    const isRepair = currentJob.serviceTitle?.toLowerCase().includes("repair");
    if (!isRepair && currentJob.status === "in_progress") {
      router.push(`/dashboard/jobs/${currentJob.id}/inspection`);
      return;
    }

    try {
      setIsCompleting(true);
      if (!currentJob.id.startsWith("job-")) {
        await engineerDashboardService.completeJob(currentJob.id);
      }
      setCurrentJob((prev) => ({
        ...prev,
        status: "completed",
        completedDate: new Date().toLocaleDateString("en-GB", {
          day: "numeric",
          month: "short",
          year: "numeric",
        }),
      }));
      toast.success("Job marked as complete! Customer review link dispatched.");
      onCompleteJob?.(currentJob.id);
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to complete job. Please try again.";
      toast.error(msg);
    } finally {
      setIsCompleting(false);
    }
  };

  const statusConfig = {
    new: {
      badgeBg: "bg-[#eaf3ff] text-[#2563eb]",
      label: "New",
    },
    accepted: {
      badgeBg: "bg-[#fef3c7] text-[#b45309]",
      label: "Accepted",
    },
    in_progress: {
      badgeBg: "bg-[#e6f9ed] text-[#16a34a]",
      label: "In Progress",
    },
    completed: {
      badgeBg: "bg-[#e6f9ed] text-[#16a34a]",
      label: "Completed",
    },
    declined: {
      badgeBg: "bg-red-50 text-red-700",
      label: "Declined",
    },
    quote_sent: {
      badgeBg: "bg-blue-50 text-blue-700",
      label: "Quote sent",
    },
    quote_declined: {
      badgeBg: "bg-rose-50 text-rose-700",
      label: "Quote declined",
    },
    quote_paid: {
      badgeBg: "bg-[#eaf8ee] text-[#1c7d2e]",
      label: "Quote paid",
    },
    repair_booked: {
      badgeBg: "bg-slate-100 text-slate-800",
      label: "Scheduled",
    },
    awaiting_mcs_signoff: {
      badgeBg: "bg-amber-50 text-amber-800",
      label: "MCS check",
    },
    signed_off: {
      badgeBg: "bg-emerald-50 text-emerald-800",
      label: "Signed off",
    },
  }[currentJob.repairPhase && currentJob.repairPhase !== "none" ? currentJob.repairPhase : currentJob.status] || {
    badgeBg: "bg-slate-100 text-slate-700",
    label: currentJob.status,
  };

  if (isPassedBack) {
    return <JobPassBackCard job={currentJob} onBack={handleBack} className={className} />;
  }

  return (
    <div className={cn("space-y-6 w-full max-w-[1110px]", className)}>
      {/* Top Header Breadcrumb matching Figma */}
      <div className="flex items-center gap-3">
        <button
          type="button"
          onClick={handleBack}
          className="w-10 h-10 rounded-full border border-slate-200 bg-white flex items-center justify-center text-[#111113] hover:bg-slate-50 transition-colors shadow-xs cursor-pointer"
          aria-label="Back to My Jobs"
        >
          <ChevronLeft className="w-4 h-4" />
        </button>
        <span className="text-sm font-medium text-[#44444a]">
          My Jobs / {currentJob.serviceTitle}
        </span>
      </div>

      {/* Card 1 & 2: Overview & Customer Cards */}
      <JobOverviewCard job={currentJob} statusBadge={statusConfig} />

      {/* Card 3: Dedicated Repair Flow Card (Figma R0 / S4) OR Digital Inspection & Damp Report */}
      {currentJob.isRepair ? (
        <RepairJobFlowCard job={currentJob} />
      ) : (
        <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 shadow-xs">
          <div className="flex items-center justify-between mb-2">
            <div className="flex items-center gap-2">
              <h3 className="text-base font-bold text-[#111113]">
                Digital Inspection & Damp Report
              </h3>
              <span
                className={cn(
                  "text-xs font-semibold px-2.5 py-0.5 rounded-full border",
                  currentJob.status === "completed"
                    ? "bg-[#e6f9ed] text-[#16a34a] border-emerald-200"
                    : currentJob.status === "in_progress"
                      ? "bg-amber-50 text-amber-700 border-amber-200"
                      : "bg-slate-100 text-slate-700 border-slate-200"
                )}
              >
                {currentJob.status === "completed"
                  ? "Inspection Complete"
                  : currentJob.status === "in_progress"
                    ? "In Progress"
                    : "Not Started"}
              </span>
            </div>
          </div>

          {/* Launch Digital Inspection Form Banner (Figma 1366-137) */}
          <div className="my-3 p-4 rounded-xl bg-[#dff0e2]/60 border border-[#15511f]/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div className="flex items-start gap-3">
              <div className="w-10 h-10 rounded-xl bg-[#1c7d2e] text-white flex items-center justify-center shrink-0 shadow-xs">
                <FileSpreadsheet className="w-5 h-5" />
              </div>
              <div>
                <p className="text-sm font-bold text-[#0d3f16]">
                  {currentJob.serviceTitle?.toLowerCase().includes("caravan")
                    ? "Caravan Service & Damp Report"
                    : currentJob.serviceTitle || "Digital Habitation Inspection & Damp Report"}
                </p>
                <p className="text-xs text-[#1c7d2e]/80 mt-0.5">
                  Interactive digital inspection form (Checklist, Readings, Damp Survey, Sign-off).
                </p>
              </div>
            </div>
            <div className="flex items-center gap-2 shrink-0">
              {currentJob.status === "completed" && (
                <button
                  type="button"
                  onClick={handleDownloadInspectionPdf}
                  disabled={isDownloadingPdf}
                  className="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-[#1c7d2e] bg-white text-[#1c7d2e] hover:bg-[#dff0e2]/40 text-xs font-bold transition-all shadow-xs cursor-pointer disabled:opacity-70"
                >
                  {isDownloadingPdf ? (
                    <Loader2 className="w-3.5 h-3.5 animate-spin" />
                  ) : (
                    <Download className="w-3.5 h-3.5" />
                  )}
                  <span>{isDownloadingPdf ? "PDF..." : "Download PDF"}</span>
                </button>
              )}
              {currentJob.status === "completed" ? (
                <Link
                  href={`/dashboard/jobs/${currentJob.id}/inspection`}
                  className="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#1c7d2e] hover:bg-[#15511f] text-white text-xs font-bold transition-all shadow-xs cursor-pointer"
                >
                  <span>View Report</span>
                </Link>
              ) : currentJob.status === "in_progress" ? (
                <Link
                  href={`/dashboard/jobs/${currentJob.id}/inspection`}
                  className="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#1c7d2e] hover:bg-[#15511f] text-white text-xs font-bold transition-all shadow-xs cursor-pointer"
                >
                  <span>Resume Inspection</span>
                </Link>
              ) : currentJob.status === "accepted" ? (
                <button
                  type="button"
                  onClick={handleStartAndInspect}
                  disabled={isStartingInspection}
                  className="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#1c7d2e] hover:bg-[#15511f] text-white text-xs font-bold transition-all shadow-xs cursor-pointer disabled:opacity-70"
                >
                  {isStartingInspection && <Loader2 className="w-3.5 h-3.5 animate-spin" />}
                  <span>Start Inspection</span>
                </button>
              ) : (
                <span className="text-xs font-semibold text-[#64748B] px-3 py-1.5 bg-slate-100 rounded-lg">
                  Accept Job First
                </span>
              )}
            </div>
          </div>

          {currentJob.status === "new" && (
            <p className="text-xs text-[#6b7280] mb-2">
              Available once you accept this job.
            </p>
          )}

          {currentJob.status === "in_progress" && (
            <p className="text-xs text-[#64748B] mb-2">
              Complete the digital checklist, enter test readings, and capture customer signature to finalize the job.
            </p>
          )}
        </div>
      )}

      {/* Action Footers */}
      <div className="pt-2">
        <JobActionButtons
          job={currentJob}
          isCompleting={isCompleting}
          onAccept={handleAccept}
          onDecline={handleDecline}
          onPassBack={handlePassBack}
          onStart={handleStartAndInspect}
          onComplete={handleComplete}
          onReportIssue={onReportIssue || (() => setIsIssueModalOpen(true))}
        />
      </div>

      <ReportIssueModal
        isOpen={isIssueModalOpen}
        onClose={() => setIsIssueModalOpen(false)}
        jobId={currentJob.id}
        jobReference={currentJob.referenceCode}
      />
    </div>
  );
}
