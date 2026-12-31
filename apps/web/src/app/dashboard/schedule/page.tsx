/**
 * @file src/app/dashboard/schedule/page.tsx
 * @description Engineer Dashboard — Schedule screen implementing Figma node-id=777-3680 & node-id=777-3731 with live backend API integration.
 */

"use client";

import { useEffect, useState, useCallback } from "react";
import { useSearchParams } from "next/navigation";
import { DashboardShell } from "@/components/dashboard/dashboard-shell";
import { ScheduleView, mergeScheduleDays } from "@/components/dashboard/schedule-view";
import {
  MOCK_ENGINEER_PROFILE,
  MOCK_SCHEDULE_DAYS,
  MOCK_WORKING_HOURS,
} from "@/constants/dashboard";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import { engineerDashboardService } from "@/lib/api/services/engineer-dashboard.service";
import type { DaySchedule, WorkingHoursDay } from "@/interface/dashboard";
import { logger } from "@/lib/logger";
import { Loader2 } from "lucide-react";

export default function SchedulePage() {
  const searchParams = useSearchParams();
  const isModalOpen = searchParams?.get("modal") === "open";

  const { profile: authProfile } = useEngineerAuth();
  const currentProfile = authProfile || MOCK_ENGINEER_PROFILE;

  const [days, setDays] = useState<readonly DaySchedule[]>(MOCK_SCHEDULE_DAYS);
  const [workingHours, setWorkingHours] = useState<readonly WorkingHoursDay[]>(MOCK_WORKING_HOURS);
  const [isAvailable, setIsAvailable] = useState<boolean>(true);
  const [isLoading, setIsLoading] = useState<boolean>(true);

  const fetchSchedule = useCallback(async () => {
    try {
      // Load from the 1st of this month; 120 days still covers the 12 weeks engineers can plan ahead
      const now = new Date();
      const monthStart = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}-01`;
      const data = await engineerDashboardService.getSchedule({ start_date: monthStart, days: 120 });
      if (data) {
        if (data.days && Array.isArray(data.days)) {
          setDays(data.days);
        }
        if (data.workingHours && Array.isArray(data.workingHours)) {
          setWorkingHours(data.workingHours);
        }
        setIsAvailable(Boolean(data.is_available));
      }
    } catch (err) {
      logger.warn("[SchedulePage] Error loading schedule:", err);
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchSchedule();
  }, [fetchSchedule]);

  return (
    <DashboardShell
      title="Schedule"
      profile={currentProfile}
      activeRoute="/dashboard/schedule"
      hideBreadcrumb={true}
      onToggleAvailability={() => {
        fetchSchedule();
      }}
    >
      {isLoading ? (
        <div className="py-20 flex flex-col items-center justify-center gap-3">
          <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e]" />
          <p className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Loading schedule...
          </p>
        </div>
      ) : (
        <ScheduleView
          days={days}
          workingHours={workingHours}
          isAvailable={isAvailable}
          initialModalOpen={isModalOpen}
          onSaveHours={async (newHours) => {
            const res = await engineerDashboardService.updateSchedule(newHours);
            if (res?.days) setDays((prev) => mergeScheduleDays(prev, res.days));
            if (res?.workingHours) setWorkingHours(res.workingHours);
          }}
        />
      )}
    </DashboardShell>
  );
}
