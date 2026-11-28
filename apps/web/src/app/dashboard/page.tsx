/**
 * @file src/app/dashboard/page.tsx
 * @description Engineer Dashboard Home screen implementing Figma node-id=777-3178 with live backend API data, new job notifications, and instant actions.
 */

"use client";

import { useEffect, useState, useCallback } from "react";
import { toast } from "sonner";
import { DashboardShell } from "@/components/dashboard/dashboard-shell";
import { DashboardHomeView } from "@/components/dashboard/dashboard-home-view";
import {
  MOCK_ENGINEER_PROFILE,
} from "@/constants/dashboard";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import {
  engineerDashboardService,
  mapKpisToDashboardMetrics,
  mapJobDetailToEngineerJob,
} from "@/lib/api/services/engineer-dashboard.service";
import type { DashboardMetric, EngineerJob } from "@/interface/dashboard";
import { logger } from "@/lib/logger";
import { Loader2 } from "lucide-react";

const INITIAL_DASHBOARD_METRICS: readonly DashboardMetric[] = [
  { id: "metric-1", label: "Active / Today's Jobs", value: "0", iconType: "jobs" },
  { id: "metric-2", label: "Available Earnings", value: "£0.00", iconType: "earnings" },
  { id: "metric-3", label: "Completed This Month", value: "0", iconType: "completed" },
  { id: "metric-4", label: "Customer Rating", value: "—", iconType: "rating" },
];

export default function DashboardHomePage() {
  const { profile: authProfile } = useEngineerAuth();
  const currentProfile = authProfile || MOCK_ENGINEER_PROFILE;

  const [metrics, setMetrics] = useState<readonly DashboardMetric[]>(INITIAL_DASHBOARD_METRICS);
  const [jobs, setJobs] = useState<readonly EngineerJob[]>([]);
  const [actionNeededRepair, setActionNeededRepair] = useState<EngineerJob | null>(null);
  const [isLoading, setIsLoading] = useState<boolean>(true);

  const fetchDashboardData = useCallback(async () => {
    try {
      // 1. Fetch live KPIs and action needed repair job
      const dashboardData = await engineerDashboardService.getDashboard();
      if (dashboardData?.kpis) {
        const liveMetrics = mapKpisToDashboardMetrics(dashboardData);
        setMetrics(liveMetrics);
      }

      let actionRepair: EngineerJob | null = null;
      if (dashboardData?.action_needed_repair_job) {
        actionRepair = mapJobDetailToEngineerJob(dashboardData.action_needed_repair_job);
      }

      // 2. Fetch active and today's jobs (up to 20 jobs to ensure we catch new offers and today's work)
      const jobsRes = await engineerDashboardService.getJobs({ per_page: 20 });
      const rawJobs = Array.isArray(jobsRes)
        ? jobsRes
        : jobsRes?.data && Array.isArray(jobsRes.data)
        ? jobsRes.data
        : [];

      if (rawJobs.length > 0) {
        const mappedJobs = rawJobs.map(mapJobDetailToEngineerJob);
        setJobs(mappedJobs);
        if (!actionRepair) {
          actionRepair = mappedJobs.find((j) => j.isRepair && j.repairPhase === "quote_paid") || null;
        }
      } else if (dashboardData?.upcoming_job) {
        setJobs([mapJobDetailToEngineerJob(dashboardData.upcoming_job)]);
      } else {
        setJobs([]);
      }

      setActionNeededRepair(actionRepair);
    } catch (err) {
      logger.warn("[DashboardHomePage] Error loading dashboard data:", err);
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchDashboardData();
  }, [fetchDashboardData]);

  const handleAcceptJob = async (jobId: string) => {
    try {
      if (!jobId.startsWith("job-")) {
        await engineerDashboardService.acceptJob(jobId);
      }
      setJobs((prev) =>
        prev.map((j) => (j.id === jobId ? { ...j, status: "accepted" as const } : j))
      );
      toast.success("Job accepted! Added to your schedule.");
      await fetchDashboardData();
    } catch {
      toast.error("Failed to accept job. Please try again.");
    }
  };

  const handleDeclineJob = async (jobId: string) => {
    try {
      if (!jobId.startsWith("job-")) {
        await engineerDashboardService.declineJob(jobId, "Declined from Dashboard Home");
      }
      setJobs((prev) =>
        prev.map((j) => (j.id === jobId ? { ...j, status: "declined" as const } : j))
      );
      toast.success("Job declined and returned to dispatch pool.");
      await fetchDashboardData();
    } catch {
      toast.error("Failed to decline job. Please try again.");
    }
  };

  const newJobs = jobs.filter((j) => j.status === "new");

  return (
    <DashboardShell
      title="Dashboard"
      profile={currentProfile}
      activeRoute="/dashboard"
      newJobsCount={newJobs.length}
      onToggleAvailability={() => {
        // Refresh dashboard statistics on availability toggle
        fetchDashboardData();
      }}
    >
      {isLoading ? (
        <div className="py-16 flex flex-col items-center justify-center gap-3">
          <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e]" />
          <p className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Loading dashboard data...
          </p>
        </div>
      ) : (
        <DashboardHomeView
          profile={currentProfile}
          metrics={metrics}
          jobs={jobs}
          newJobs={newJobs}
          actionNeededRepair={actionNeededRepair}
          onAcceptJob={handleAcceptJob}
          onDeclineJob={handleDeclineJob}
        />
      )}
    </DashboardShell>
  );
}
