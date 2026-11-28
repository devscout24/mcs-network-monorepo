/**
 * @file src/app/dashboard/jobs/page.tsx
 * @description Engineer Dashboard — My Jobs screen implementing Figma node-id=777-3243 & node-id=777-3539 with live backend API data.
 */

"use client";

import { useEffect, useState, use } from "react";
import { Loader2 } from "lucide-react";
import { DashboardShell } from "@/components/dashboard/dashboard-shell";
import { MyJobsView } from "@/components/dashboard/my-jobs-view";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import {
  engineerDashboardService,
  mapJobDetailToEngineerJob,
} from "@/lib/api/services/engineer-dashboard.service";
import type { JobTabType } from "@/components/dashboard/jobs-tab-nav";
import type { EngineerJob } from "@/interface/dashboard";
import { logger } from "@/lib/logger";

interface JobsPageProps {
  searchParams: Promise<{ tab?: string }>;
}

export default function JobsPage({ searchParams }: JobsPageProps) {
  const resolvedSearchParams = use(searchParams);
  const tab = resolvedSearchParams?.tab;
  const initialTab: JobTabType =
    tab === "accepted" || tab === "in_progress" || tab === "completed"
      ? tab
      : "new";

  const { profile: authProfile } = useEngineerAuth();
  const currentProfile = authProfile ?? undefined;

  const [jobs, setJobs] = useState<readonly EngineerJob[]>([]);
  const [isLoading, setIsLoading] = useState<boolean>(true);

  useEffect(() => {
    let mounted = true;
    async function loadJobs() {
      try {
        const res = await engineerDashboardService.getJobs({ per_page: 50 });
        const rawItems = Array.isArray(res)
          ? res
          : res?.data && Array.isArray(res.data)
          ? res.data
          : [];

        if (mounted) {
          setJobs(rawItems.map(mapJobDetailToEngineerJob));
        }
      } catch (err) {
        logger.warn("[JobsPage] Error loading live jobs:", err);
        if (mounted) setJobs([]);
      } finally {
        if (mounted) setIsLoading(false);
      }
    }
    loadJobs();
    return () => {
      mounted = false;
    };
  }, []);

  const newJobsCount = jobs.filter((j) => j.status === "new").length;

  return (
    <DashboardShell
      title="My Jobs"
      profile={currentProfile}
      activeRoute="/dashboard/jobs"
      newJobsCount={newJobsCount}
    >
      {isLoading ? (
        <div className="py-16 flex flex-col items-center justify-center gap-3">
          <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e]" />
          <p className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Loading assigned jobs...
          </p>
        </div>
      ) : (
        <MyJobsView
          jobs={jobs}
          initialTab={initialTab}
          onJobsChanged={(updatedJobs) => setJobs(updatedJobs)}
        />
      )}
    </DashboardShell>
  );
}
