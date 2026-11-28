/**
 * @file src/app/dashboard/jobs/[id]/repair-quote/page.tsx
 * @description Dedicated route for Figma Flow 3: Repair Quote (9 screens) in the Certified Engineer Dashboard.
 */

"use client";

import React, { use } from "react";
import Link from "next/link";
import { ArrowLeft } from "lucide-react";
import { DashboardShell } from "@/components/dashboard/dashboard-shell";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import { MOCK_ENGINEER_PROFILE } from "@/constants/dashboard";
import { RealQuoteBuilder } from "@/components/dashboard/repair-quote/real-quote-builder";

interface RepairQuotePageProps {
  params: Promise<{ id: string }>;
}

export default function RepairQuotePage({ params }: RepairQuotePageProps) {
  const resolvedParams = use(params);
  const jobId = resolvedParams.id;
  const { profile: authProfile } = useEngineerAuth();
  const currentProfile = authProfile || MOCK_ENGINEER_PROFILE;

  return (
    <DashboardShell
      title={`Job ${jobId} / Build Repair Quote`}
      profile={currentProfile}
      activeRoute="/dashboard/jobs"
    >
      <div className="space-y-6">
        {/* Top Breadcrumb & Return Link */}
        <div className="flex items-center justify-between pb-3 border-b border-[#E2E8F0]">
          <Link
            href={`/dashboard/jobs/${jobId}`}
            className="inline-flex items-center gap-2 text-xs font-bold text-[#64748B] hover:text-[#0F172A] transition-colors"
          >
            <ArrowLeft className="w-4 h-4" />
            <span>Back to Job Details</span>
          </Link>
        </div>

        {/* Real Quote Builder Component (Figma Frame R1: node 1533-9840) */}
        <RealQuoteBuilder jobId={jobId} />
      </div>
    </DashboardShell>
  );
}
