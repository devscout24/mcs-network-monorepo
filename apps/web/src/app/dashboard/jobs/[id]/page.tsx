/**
 * @file src/app/dashboard/jobs/[id]/page.tsx
 * @description Job Detail page implementing Figma nodes 777:3275, 777:3457, 777:3498, and 777:3638 with live backend API integration.
 */

"use client";

import { useEffect, useState, use } from "react";
import Link from "next/link";
import { Loader2, ArrowLeft } from "lucide-react";
import { DashboardShell } from "@/components/dashboard/dashboard-shell";
import { JobDetailCard } from "@/components/dashboard/job-detail-card";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import {
  engineerDashboardService,
  mapJobDetailToEngineerJob,
} from "@/lib/api/services/engineer-dashboard.service";
import type { EngineerJob } from "@/interface/dashboard";

interface JobDetailPageProps {
  params: Promise<{ id: string }>;
}

export default function JobDetailPage({ params }: JobDetailPageProps) {
  const resolvedParams = use(params);
  const id = resolvedParams.id;

  const { profile: authProfile } = useEngineerAuth();
  const currentProfile = authProfile ?? undefined;

  const [job, setJob] = useState<EngineerJob | null>(null);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [notFoundState, setNotFoundState] = useState<boolean>(false);

  useEffect(() => {
    let mounted = true;

    async function fetchJobDetail() {
      try {
        const item = await engineerDashboardService.getJobById(id);
        if (mounted && item) {
          setJob(mapJobDetailToEngineerJob(item));
          setNotFoundState(false);
        }
      } catch {
        if (mounted) {
          setNotFoundState(true);
        }
      } finally {
        if (mounted) {
          setIsLoading(false);
        }
      }
    }

    fetchJobDetail();

    return () => {
      mounted = false;
    };
  }, [id]);

  return (
    <DashboardShell
      title="My Jobs"
      profile={currentProfile}
      activeRoute="/dashboard/jobs"
    >
      {isLoading ? (
        <div className="py-20 flex flex-col items-center justify-center gap-3">
          <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e]" />
          <p className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Loading job details...
          </p>
        </div>
      ) : notFoundState || !job ? (
        <div className="py-16 text-center">
          <h2 className="text-lg font-bold text-[#111113]">Job Not Found</h2>
          <p className="text-xs text-[#6b7280] mt-1 mb-6">
            The requested appointment was not found or is no longer assigned to your account.
          </p>
          <Link
            href="/dashboard/jobs"
            className="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition-colors"
          >
            <ArrowLeft className="w-3.5 h-3.5" />
            <span>Back to My Jobs</span>
          </Link>
        </div>
      ) : (
        <JobDetailCard job={job} />
      )}
    </DashboardShell>
  );
}
