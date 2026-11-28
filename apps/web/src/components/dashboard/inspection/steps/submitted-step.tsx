/**
 * @file src/components/dashboard/inspection/steps/submitted-step.tsx
 * @description Screen 21: Confirmation & What Happens Next timeline matching Figma node 1366-137.
 */

import React, { useState } from "react";
import Link from "next/link";
import { CheckCircle2, Mail, CreditCard, RotateCcw, ArrowRight, Download, Loader2 } from "lucide-react";
import { toast } from "sonner";
import { inspectionService } from "@/lib/api/services/inspection.service";
import type { InspectionHeaderData } from "@/interface/inspection";

interface SubmittedStepProps {
  jobId?: number | string;
  header: InspectionHeaderData;
  onRestartDemo: () => void;
}

export function SubmittedStep({
  jobId,
  header,
  onRestartDemo,
}: SubmittedStepProps) {
  const [isDownloading, setIsDownloading] = useState(false);

  const handleDownloadPdf = async () => {
    if (!jobId) {
      toast.error("Job ID unavailable. Please download the report from your Jobs list.");
      return;
    }
    try {
      setIsDownloading(true);
      await inspectionService.downloadInspectionPdf(jobId);
      toast.success("Inspection report downloaded successfully.");
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to download PDF";
      toast.error(msg);
    } finally {
      setIsDownloading(false);
    }
  };

  const customerName = header.customerName || "Customer";
  const timelineSteps = [
    {
      title: "Report submitted & certified",
      description: "Signed by technician and customer. All safety checks and damp readings certified.",
      done: true,
      icon: CheckCircle2,
    },
    {
      title: "Payment captured & earning credited",
      description: "Stripe pre-authorization captured and your earning ledger has been credited.",
      done: true,
      icon: CreditCard,
    },
    {
      title: "Official PDF report emailed to customer",
      description: `Comprehensive inspection certificate attached and emailed to ${customerName}.`,
      done: true,
      icon: Mail,
    },
    {
      title: "Customer review invitation issued",
      description: `Single-use review link sent to ${customerName} to leave a verified rating.`,
      done: true,
      icon: CheckCircle2,
    },
  ];

  return (
    <div className="space-y-6 animate-in fade-in duration-300">
      {/* Banner */}
      <div className="p-6 rounded-2xl bg-[#F0FDF4] border border-[#86EFAC] text-[#15803D]">
        <div className="flex items-center gap-3 mb-2">
          <CheckCircle2 className="w-6 h-6 text-[#15803D] shrink-0" />
          <h2 className="text-xl sm:text-2xl font-extrabold text-[#15803D]">
            Report submitted & certified successfully
          </h2>
        </div>
        <p className="text-xs sm:text-sm text-[#166534] leading-relaxed">
          The digital inspection report for <strong>{header.makeModel}</strong> is stored against job reference{" "}
          <strong>{header.jobReference}</strong>. The job is now marked{" "}
          <span className="font-bold px-2 py-0.5 rounded-full bg-[#15803D] text-white text-xs">
            Completed & Certified
          </span>
          .
        </p>
      </div>

      {/* What happens next timeline card */}
      <div className="p-6 sm:p-7 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-6">
        <div>
          <h3 className="text-base font-extrabold text-[#0F172A]">
            Inspection & Job Lifecycle Complete
          </h3>
          <p className="text-xs text-[#64748B] mt-0.5">
            Overview of completed dispatch, payment capture, certificate generation, and customer dispatch.
          </p>
        </div>

        <div className="space-y-4">
          {timelineSteps.map((s, idx) => {
            const Icon = s.icon;
            return (
              <div key={idx} className="flex items-start gap-4">
                <div
                  className={`w-9 h-9 rounded-full flex items-center justify-center shrink-0 mt-0.5 ${
                    s.done
                      ? "bg-[#15803D] text-white"
                      : "bg-[#F8FAFC] border border-[#E2E8F0] text-[#64748B]"
                  }`}
                >
                  <Icon className="w-4 h-4" />
                </div>
                <div className="flex-1 pt-0.5">
                  <div className="flex items-center gap-2">
                    <p className="text-sm font-bold text-[#0F172A]">{s.title}</p>
                    {s.done && (
                      <span className="text-[10px] font-extrabold px-2 py-0.2 rounded-full bg-[#DCFCE7] text-[#15803D]">
                        DONE
                      </span>
                    )}
                  </div>
                  <p className="text-xs text-[#64748B] mt-0.5 leading-relaxed">
                    {s.description}
                  </p>
                </div>
              </div>
            );
          })}
        </div>

        {/* Action Buttons */}
        <div className="pt-6 border-t border-[#E2E8F0] flex flex-wrap gap-3">
          <button
            type="button"
            onClick={handleDownloadPdf}
            disabled={isDownloading}
            className="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#1c7d2e] hover:bg-[#15511f] text-white text-xs font-bold transition-colors shadow-xs cursor-pointer disabled:opacity-70"
          >
            {isDownloading ? (
              <Loader2 className="w-3.5 h-3.5 animate-spin" />
            ) : (
              <Download className="w-3.5 h-3.5" />
            )}
            <span>{isDownloading ? "Downloading PDF..." : "Download Official PDF"}</span>
          </button>

          <Link
            href="/dashboard/jobs"
            className="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#0F172A] hover:bg-[#1E293B] text-white text-xs font-bold transition-colors shadow-xs cursor-pointer"
          >
            <span>Back to My Jobs</span>
            <ArrowRight className="w-3.5 h-3.5" />
          </Link>

          <button
            type="button"
            onClick={onRestartDemo}
            className="inline-flex items-center gap-2 px-5 py-3 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-bold text-[#0F172A] transition-colors cursor-pointer"
          >
            <RotateCcw className="w-3.5 h-3.5" />
            <span>Restart the inspection demo</span>
          </button>
        </div>
      </div>
    </div>
  );
}
