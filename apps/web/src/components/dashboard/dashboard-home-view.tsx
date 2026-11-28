/**
 * @file src/components/dashboard/dashboard-home-view.tsx
 * @description Main dashboard home screen matching Figma node-id=777-3178 with theme-aligned new dispatch offer card and live metrics.
 */

import Link from "next/link";
import { Calendar, Wrench } from "lucide-react";
import { Button } from "@/components/ui/button";
import { ReferralBadge } from "./referral-badge";
import { StatMetricCard } from "./stat-metric-card";
import { TodayJobsList } from "./today-jobs-list";
import type {
  EngineerProfile,
  DashboardMetric,
  EngineerJob,
} from "@/interface/dashboard";
import {
  MOCK_ENGINEER_PROFILE,
  MOCK_DASHBOARD_METRICS,
} from "@/constants/dashboard";
import { cn } from "@/lib/utils";

export interface DashboardHomeViewProps {
  profile?: EngineerProfile;
  metrics?: readonly DashboardMetric[];
  jobs?: readonly EngineerJob[];
  newJobs?: readonly EngineerJob[];
  actionNeededRepair?: EngineerJob | null;
  onAcceptJob?: (jobId: string) => Promise<void> | void;
  onDeclineJob?: (jobId: string) => Promise<void> | void;
  onViewJob?: (jobId: string) => void;
  className?: string;
}

export function DashboardHomeView({
  profile = MOCK_ENGINEER_PROFILE,
  metrics = MOCK_DASHBOARD_METRICS,
  jobs = [],
  newJobs,
  actionNeededRepair,
  onAcceptJob,
  onDeclineJob,
  onViewJob,
  className,
}: DashboardHomeViewProps) {
  const isMock = jobs.some((j) => j.id.startsWith("job-"));
  const todayStr = new Date().toISOString().split("T")[0];

  const todayJobs = isMock
    ? jobs.filter((j) => ["job-5", "job-3", "job-4"].includes(j.id))
    : jobs.filter((j) => {
      const jobDate = j.scheduledDate || j.repairAppointment?.scheduled_date || "";
      const isToday = jobDate === todayStr || (j.dateTime ? j.dateTime.includes(todayStr) : false);
      const isActiveStatus =
        j.status === "accepted" ||
        j.status === "in_progress" ||
        j.status === "repair_booked" ||
        j.repairPhase === "repair_booked";
      return isToday && isActiveStatus;
    });

  const scheduledJobs = isMock
    ? []
    : jobs.filter(
      (j) =>
        j.status === "accepted" ||
        j.status === "in_progress" ||
        j.status === "repair_booked" ||
        j.repairPhase === "repair_booked"
    );

  const pendingDispatched = newJobs ?? jobs.filter((j) => j.status === "new");

  const firstName = profile?.name ? profile.name.split(" ")[0] : "Engineer";

  return (
    <div className={cn("space-y-0", className)}>
      {/* Welcome Greeting Header */}
      <div>
        <h1 className="text-2xl sm:text-[30px] lg:text-[32px] font-extrabold tracking-tight text-[#111113]">
          Good morning, {firstName}
        </h1>
        <p className="text-sm text-[#44444a] mt-2 mb-6">
          You have {todayJobs.length} job{todayJobs.length === 1 ? "" : "s"} scheduled today.
          {pendingDispatched.length > 0 && (
            <span className="font-semibold text-[#1c7d2e] ml-1.5">
              • {pendingDispatched.length} new dispatch offer{pendingDispatched.length === 1 ? "" : "s"} awaiting your confirmation.
            </span>
          )}
        </p>
      </div>

      {/* Action Required — New Dispatched Jobs Card (Light Theme) */}
      {pendingDispatched.length > 0 && (
        <div className="mb-8 bg-white border border-[#edf1f3] rounded-2xl shadow-xs overflow-hidden">
          {/* Top Header Bar */}
          <div className="px-5 py-3.5 sm:px-6 bg-[#fbfdfc] border-b border-[#edf1f3] flex items-center justify-between gap-3 flex-wrap">
            <div className="flex items-center gap-2.5">
              <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#eaf8ee] text-[#1c7d2e] border border-[#1c7d2e]/20">
                <span className="w-2 h-2 rounded-full bg-[#1c7d2e] animate-pulse" />
                Action Required — {pendingDispatched.length} New Job Offer{pendingDispatched.length > 1 ? "s" : ""}
              </span>
              <span className="hidden sm:inline text-xs text-[#6b7280]">
                Review dispatch details and confirm your availability
              </span>
            </div>

            <Link
              href="/dashboard/jobs?tab=new"
              className="text-xs font-semibold text-[#1c7d2e] hover:underline inline-flex items-center gap-1 transition-colors"
            >
              View all in My Jobs &rarr;
            </Link>
          </div>

          {/* Job Rows */}
          <div className="divide-y divide-[#edf1f3]">
            {pendingDispatched.map((job) => (
              <div
                key={job.id}
                className="p-5 sm:px-6 sm:py-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 hover:bg-slate-50/50 transition-colors"
              >
                {/* Left: Job Meta & Customer info */}
                <div className="space-y-1 min-w-0">
                  <div className="flex items-center gap-2.5 flex-wrap">
                    <span className="px-2.5 py-0.5 rounded-md text-[11px] font-mono font-bold bg-[#f1f5f9] text-[#111113] border border-slate-200/80">
                      {job.referenceCode}
                    </span>
                    <h3 className="text-sm sm:text-base font-bold text-[#111113]">
                      {job.serviceTitle} — {job.customerName}
                    </h3>
                    {job.isReferral && <ReferralBadge />}
                  </div>

                  <p className="text-xs text-[#6b7280]">
                    {job.address}
                  </p>

                  <div className="flex items-center gap-4 text-xs text-[#44444a] pt-1 flex-wrap">
                    <span className="inline-flex items-center gap-1.5">
                      <Calendar className="w-3.5 h-3.5 text-[#6b7280]" />
                      {job.dateTime}
                    </span>
                    {job.vehicle && (
                      <span className="text-[#6b7280]">
                        🚐 {job.vehicle.makeModel} ({job.vehicle.registration})
                      </span>
                    )}
                  </div>
                </div>

                {/* Right: Price & Action Buttons */}
                <div className="flex items-center justify-between lg:justify-end gap-3 sm:gap-4 shrink-0 pt-2 lg:pt-0">
                  <span className="text-base sm:text-lg font-extrabold text-[#111113] mr-1 sm:mr-2">
                    £{Number(job.price).toFixed(2)}
                  </span>

                  <Button
                    type="button"
                    variant="outline"
                    onClick={() => onDeclineJob?.(job.id)}
                    className="rounded-full px-5 h-9 text-xs sm:text-sm font-semibold border-slate-200 text-[#111113] hover:bg-slate-50 shadow-none cursor-pointer"
                  >
                    Decline
                  </Button>

                  <Button
                    type="button"
                    onClick={() => onAcceptJob?.(job.id)}
                    className="rounded-full px-5 h-9 text-xs sm:text-sm font-semibold bg-[#1c7d2e] hover:bg-[#166524] text-white shadow-xs cursor-pointer"
                  >
                    Accept
                  </Button>

                  <Link
                    href={`/dashboard/jobs/${job.id}`}
                    className="text-xs font-semibold text-[#6b7280] hover:text-[#111113] px-2 py-1 transition-colors hidden sm:inline-block"
                  >
                    Details &rarr;
                  </Link>
                </div>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* 4 Stat Metric Cards Grid */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        {metrics.map((metric) => (
          <StatMetricCard key={metric.id} metric={metric} />
        ))}
      </div>

      {/* Figma Frame S2: Action Needed — Book a Repair (node-id=1555-5375) */}
      {actionNeededRepair && (
        <div className="mb-8 p-5 sm:p-6 rounded-2xl bg-[#EAF8EE] border border-[#BDE7C7] flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
          <div className="flex items-start gap-3.5">
            <div className="w-10 h-10 rounded-xl bg-[#1C7D2E] text-white flex items-center justify-center shrink-0 mt-0.5">
              <Wrench className="w-5 h-5" />
            </div>
            <div>
              <h3 className="text-base font-extrabold text-[#111113]">
                Action needed: book a repair
              </h3>
              <p className="text-sm text-[#44444A] mt-1">
                {actionNeededRepair.customerName} accepted and paid quote{" "}
                <span className="font-semibold text-[#111113]">
                  {actionNeededRepair.latestRepairQuote?.quote_reference || "Q-1"}
                </span>{" "}
                (£{Number(actionNeededRepair.latestRepairQuote?.total_amount || actionNeededRepair.price || 0).toFixed(2)}). Choose a date and time frame for the repair.
              </p>
            </div>
          </div>
          <Link
            href={`/dashboard/jobs/${actionNeededRepair.id}/book-repair`}
            className="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-[#1C7D2E] hover:bg-[#166524] text-white text-sm font-bold transition-all shadow-xs shrink-0 cursor-pointer"
          >
            Book the repair
          </Link>
        </div>
      )}

      {/* Today's Jobs or Upcoming Schedule Section */}
      <div>
        <div className="flex items-center justify-between mb-4">
          <h2 className="text-lg font-bold text-[#111113]">
            {todayJobs.length > 0
              ? "Today's Jobs"
              : scheduledJobs.length > 0
                ? "Upcoming Schedule"
                : "Today's Jobs"}
          </h2>
          {scheduledJobs.length > 0 && todayJobs.length === 0 && (
            <span className="text-xs font-semibold text-[#6b7280]">
              Next scheduled appointments
            </span>
          )}
        </div>

        <TodayJobsList
          jobs={todayJobs.length > 0 ? todayJobs : scheduledJobs.length > 0 ? scheduledJobs : []}
          onViewJob={onViewJob}
        />
      </div>
    </div>
  );
}
