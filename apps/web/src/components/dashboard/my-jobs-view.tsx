/**
 * @file src/components/dashboard/my-jobs-view.tsx
 * @description My Jobs screen implementing Figma node-id=777-3243 (New) & node-id=777-3539 (Accepted) with live API dispatch actions.
 */

"use client";

import { useState, useEffect } from "react";
import { toast } from "sonner";
import { JobsTabNav, type JobTabType } from "./jobs-tab-nav";
import { JobActionCard } from "./job-action-card";
import { JobRowCard } from "./job-row-card";
import type { EngineerJob } from "@/interface/dashboard";
import { engineerDashboardService } from "@/lib/api/services/engineer-dashboard.service";
import { cn } from "@/lib/utils";

export interface MyJobsViewProps {
  jobs?: readonly EngineerJob[];
  initialTab?: JobTabType;
  onAcceptJob?: (jobId: string) => void;
  onDeclineJob?: (jobId: string) => void;
  onPassBackJob?: (jobId: string) => void;
  onViewJob?: (jobId: string) => void;
  onJobsChanged?: (updatedJobs: readonly EngineerJob[]) => void;
  className?: string;
}

export function MyJobsView({
  jobs = [],
  initialTab = "new",
  onAcceptJob,
  onDeclineJob,
  onPassBackJob,
  onViewJob,
  onJobsChanged,
  className,
}: MyJobsViewProps) {
  const [activeTab, setActiveTab] = useState<JobTabType>(initialTab);
  const [jobList, setJobList] = useState<EngineerJob[]>(() => [...jobs]);
  const [passedBackNotification, setPassedBackNotification] = useState<EngineerJob | null>(null);

  // Sync with prop updates when parent re-fetches
  useEffect(() => {
    setJobList([...jobs]);
    if (initialTab === "new") {
      const hasNew = jobs.some((j) => j.status === "new");
      const hasAccepted = jobs.some(
        (j) =>
          j.status === "accepted" ||
          j.status === "repair_booked" ||
          j.repairPhase === "repair_booked" ||
          j.repairPhase === "quote_paid"
      );
      if (!hasNew && hasAccepted) {
        setActiveTab("accepted");
      }
    }
  }, [jobs, initialTab]);

  const handleAccept = async (jobId: string) => {
    try {
      if (!jobId.startsWith("job-")) {
        await engineerDashboardService.acceptJob(jobId);
      }
      setJobList((prev) => {
        const updated = prev.map((j) => (j.id === jobId ? { ...j, status: "accepted" as const } : j));
        onJobsChanged?.(updated);
        return updated;
      });
      toast.success("Job accepted! Added to your schedule.");
      onAcceptJob?.(jobId);
    } catch {
      toast.error("Failed to accept job. Please try again.");
    }
  };

  const handleDecline = async (jobId: string) => {
    try {
      if (!jobId.startsWith("job-")) {
        await engineerDashboardService.declineJob(jobId);
      }
      setJobList((prev) => {
        const updated = prev.map((j) => (j.id === jobId ? { ...j, status: "declined" as const } : j));
        onJobsChanged?.(updated);
        return updated;
      });
      toast.success("Job declined and returned to dispatch pool.");
      onDeclineJob?.(jobId);
    } catch {
      toast.error("Failed to decline job. Please try again.");
    }
  };

  const handlePassBack = async (jobId: string) => {
    try {
      if (!jobId.startsWith("job-")) {
        await engineerDashboardService.declineJob(jobId, "Passed back by engineer referral");
      }
      const target = jobList.find((j) => j.id === jobId);
      setJobList((prev) =>
        prev.map((j) => (j.id === jobId ? { ...j, status: "declined" as const } : j))
      );
      if (target) {
        setPassedBackNotification(target);
      }
      toast.success("Referral job passed back to network.");
      onPassBackJob?.(jobId);
      onDeclineJob?.(jobId);
    } catch {
      toast.error("Failed to pass back job. Please try again.");
    }
  };

  const newJobsCount = jobList.filter((j) => j.status === "new").length;
  const filteredJobs = jobList.filter((j) => {
    if (activeTab === "new") {
      return j.status === "new";
    }
    if (activeTab === "accepted") {
      return (
        j.status === "accepted" ||
        j.status === "quote_sent" ||
        j.status === "quote_declined" ||
        j.status === "quote_paid" ||
        j.status === "repair_booked" ||
        j.repairPhase === "quote_draft" ||
        j.repairPhase === "quote_sent" ||
        j.repairPhase === "quote_declined" ||
        j.repairPhase === "quote_paid" ||
        j.repairPhase === "repair_booked"
      );
    }
    if (activeTab === "in_progress") {
      return (
        j.status === "in_progress" ||
        j.status === "awaiting_mcs_signoff" ||
        j.repairPhase === "awaiting_mcs_signoff"
      );
    }
    if (activeTab === "completed") {
      return (
        j.status === "completed" ||
        j.status === "signed_off" ||
        j.repairPhase === "signed_off"
      );
    }
    return j.status === activeTab;
  });

  return (
    <div className={cn("space-y-0 animate-in fade-in duration-200", className)}>
      {/* Screen Title matching Figma */}
      <h1 className="text-2xl sm:text-[30px] lg:text-[32px] font-extrabold tracking-tight text-[#111113] mb-6">
        My Jobs
      </h1>

      {/* Filter Tabs matching Figma 777:3251 */}
      <JobsTabNav
        activeTab={activeTab}
        onTabChange={setActiveTab}
        newCount={newJobsCount}
      />

      {/* Referral Pass Back Feedback State */}
      {passedBackNotification && (
        <div className="mt-4 rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 flex items-center justify-between gap-3 text-xs sm:text-sm text-[#111113] animate-in fade-in duration-150">
          <div className="flex items-center gap-2">
            <span className="w-2 h-2 rounded-full bg-[#1c7d2e] shrink-0" />
            <span>
              Referral job <span className="font-bold">{passedBackNotification.serviceTitle} — {passedBackNotification.customerName}</span> has been passed back to the network.
            </span>
          </div>
          <button
            type="button"
            onClick={() => setPassedBackNotification(null)}
            className="text-xs font-semibold text-[#6b7280] hover:text-[#111113] cursor-pointer shrink-0"
          >
            Dismiss
          </button>
        </div>
      )}

      {/* Unified Jobs Container Card matching Figma 777:3260 & 777:3556 */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl shadow-xs overflow-hidden divide-y divide-[#edf1f3] mt-6">
        {filteredJobs.length > 0 ? (
          filteredJobs.map((job) =>
            activeTab === "new" ? (
              <JobActionCard
                key={job.id}
                job={job}
                onAccept={handleAccept}
                onDecline={handleDecline}
                onPassBack={handlePassBack}
                onView={onViewJob}
              />
            ) : (
              <JobRowCard
                key={job.id}
                job={job}
                onView={onViewJob}
              />
            )
          )
        ) : (
          <div className="p-12 text-center">
            <p className="text-sm font-medium text-[#6b7280]">
              No {activeTab.replace("_", " ")} jobs at the moment.
            </p>
          </div>
        )}
      </div>
    </div>
  );
}
