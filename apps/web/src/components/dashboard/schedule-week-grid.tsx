/**
 * @file src/components/dashboard/schedule-week-grid.tsx
 * @description Weekly schedule calendar view matching Figma node-id=777-3680 with live jobs and availability indicators.
 * Extended with week-by-week pagination allowing engineers to browse up to 2 months into the future.
 */

"use client";

import { useState } from "react";
import Link from "next/link";
import { Calendar, ChevronLeft, ChevronRight, Pencil } from "lucide-react";
import { cn } from "@/lib/utils";
import type { DaySchedule } from "@/interface/dashboard";
import { MOCK_SCHEDULE_DAYS } from "@/constants/dashboard";

export interface ScheduleWeekGridProps {
  days?: readonly DaySchedule[];
  isAvailableThisWeek?: boolean;
  onEditDay?: (day: DaySchedule) => void;
  className?: string;
}

function getStatusBadgeClass(status?: string): string {
  switch (status) {
    case "in_progress":
      return "bg-blue-50 text-blue-700 border-blue-200";
    case "accepted":
      return "bg-[#e6f9ed] text-[#16a34a] border-emerald-200";
    case "new":
      return "bg-amber-50 text-amber-700 border-amber-200";
    case "completed":
      return "bg-slate-100 text-slate-700 border-slate-200";
    default:
      return "bg-[#e6f9ed] text-[#16a34a] border-emerald-200";
  }
}

export function ScheduleWeekGrid({
  days = MOCK_SCHEDULE_DAYS,
  isAvailableThisWeek = true,
  onEditDay,
  className,
}: ScheduleWeekGridProps) {
  const [currentWeekIndex, setCurrentWeekIndex] = useState(0);

  // Group all days into 7-day chunks (weeks)
  const weeks: DaySchedule[][] = [];
  if (days && days.length > 0) {
    for (let i = 0; i < days.length; i += 7) {
      weeks.push([...days.slice(i, i + 7)]);
    }
  }

  const totalWeeks = Math.max(weeks.length, 1);
  const safeWeekIndex = Math.min(Math.max(currentWeekIndex, 0), totalWeeks - 1);
  const currentWeekDays = weeks[safeWeekIndex] || days.slice(0, 7);

  // Format week range label (e.g. "26 Oct – 01 Nov 2026")
  const firstDay = currentWeekDays[0];
  const lastDay = currentWeekDays[currentWeekDays.length - 1];

  const formatWeekRange = () => {
    if (!firstDay?.date || !lastDay?.date) {
      return `Week ${safeWeekIndex + 1}`;
    }
    const d1 = new Date(firstDay.date);
    const d2 = new Date(lastDay.date);
    const options1: Intl.DateTimeFormatOptions = { day: "numeric", month: "short" };
    const options2: Intl.DateTimeFormatOptions = { day: "numeric", month: "short", year: "numeric" };
    return `${d1.toLocaleDateString("en-GB", options1)} – ${d2.toLocaleDateString("en-GB", options2)}`;
  };

  return (
    <div className={cn("space-y-0", className)}>
      {/* Availability Status Header matching Figma 777:3687 */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div>
          <h1 className="text-2xl sm:text-[28px] lg:text-[30px] font-extrabold tracking-tight text-[#111113]">
            Weekly Schedule
          </h1>
          <p className="text-xs text-[#6b7280] mt-0.5">
            Overview of your daily working hours and dispatched bookings
          </p>
        </div>

        <span
          className={cn(
            "inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold w-fit transition-colors",
            isAvailableThisWeek
              ? "bg-[#e6f9ed] text-[#16a34a]"
              : "bg-amber-50 text-amber-700 border border-amber-200"
          )}
        >
          <span
            className={cn(
              "w-2 h-2 rounded-full",
              isAvailableThisWeek ? "bg-[#16a34a]" : "bg-amber-500"
            )}
          />
          {isAvailableThisWeek ? "Available this week" : "Unavailable this week"}
        </span>
      </div>

      {/* Week Navigation Toolbar (Browse up to 2 months into future) */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 p-2.5 sm:p-3 rounded-2xl bg-white border border-[#edf1f3] shadow-2xs">
        <div className="flex items-center gap-2">
          <button
            type="button"
            onClick={() => setCurrentWeekIndex((prev) => Math.max(prev - 1, 0))}
            disabled={safeWeekIndex <= 0}
            className="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition-all cursor-pointer"
          >
            <ChevronLeft className="w-4 h-4" />
            <span>Previous Week</span>
          </button>

          <button
            type="button"
            onClick={() => setCurrentWeekIndex((prev) => Math.min(prev + 1, totalWeeks - 1))}
            disabled={safeWeekIndex >= totalWeeks - 1}
            className="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition-all cursor-pointer"
          >
            <span>Next Week</span>
            <ChevronRight className="w-4 h-4" />
          </button>

          {safeWeekIndex !== 0 && (
            <button
              type="button"
              onClick={() => setCurrentWeekIndex(0)}
              className="px-2.5 py-1.5 rounded-xl text-xs font-bold text-[#16a34a] hover:bg-[#e6f9ed] transition-colors cursor-pointer"
            >
              Current Week
            </button>
          )}
        </div>

        <div className="flex items-center gap-3">
          <div className="flex items-center gap-2 text-xs font-bold text-[#111113]">
            <Calendar className="w-4 h-4 text-[#16a34a]" />
            <span>{formatWeekRange()}</span>
          </div>

          {totalWeeks > 1 && (
            <span className="text-[11px] font-bold text-slate-500 bg-[#f8fafc] border border-slate-200/80 px-2.5 py-0.5 rounded-full">
              Week {safeWeekIndex + 1} of {totalWeeks}
            </span>
          )}
        </div>
      </div>

      {/* 7 Days Grid matching Figma 777:3692 */}
      <div className="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
        {currentWeekDays.map((day) => {
          const hasJobs = Boolean(day.jobs && day.jobs.length > 0);
          const isUnavailable = Boolean(day.isUnavailable);

          return (
            <div
              key={day.id}
              className={cn(
                "min-h-[170px] rounded-2xl p-3.5 flex flex-col justify-between transition-all",
                day.isToday
                  ? "bg-white border-2 border-[#1c7d2e]/50 shadow-sm ring-2 ring-[#1c7d2e]/10"
                  : isUnavailable
                  ? "bg-[#f8f9fa] border border-slate-200/70 text-slate-500"
                  : "bg-white border border-[#edf1f3] shadow-xs hover:border-slate-300"
              )}
            >
              {/* Day Header */}
              <div>
                <div className="flex items-center justify-between gap-1">
                  <span
                    className={cn(
                      "text-xs font-bold uppercase tracking-wider",
                      day.isToday ? "text-[#1c7d2e]" : "text-[#6b7280]"
                    )}
                  >
                    {day.dayOfWeek}
                  </span>

                  {day.isToday && (
                    <span className="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider bg-[#1c7d2e] text-white">
                      Today
                    </span>
                  )}
                  {!day.isToday && day.isOverride && (
                    <span className="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-200">
                      Custom
                    </span>
                  )}
                  {onEditDay && day.date && (
                    <button
                      type="button"
                      onClick={() => onEditDay(day)}
                      title={`Edit availability for ${day.date}`}
                      className="p-1 rounded-md text-slate-400 hover:text-[#1c7d2e] hover:bg-[#e6f9ed] transition-colors cursor-pointer"
                    >
                      <Pencil className="w-3 h-3" />
                    </button>
                  )}
                </div>

                <div className="flex items-baseline justify-between mt-1">
                  <span
                    className={cn(
                      "text-2xl font-black",
                      day.isToday ? "text-[#1c7d2e]" : "text-[#111113]"
                    )}
                  >
                    {day.dayNumber}
                  </span>

                  {isUnavailable ? (
                    <span className="text-[10px] font-bold text-slate-400 bg-slate-100 border border-slate-200/80 px-1.5 py-0.5 rounded">
                      Off
                    </span>
                  ) : (
                    <span className="text-[10px] font-medium text-slate-500 bg-[#f8fafc] border border-slate-200/70 px-1.5 py-0.5 rounded">
                      {day.startTime || "08:00"}–{day.endTime || "18:00"}
                    </span>
                  )}
                </div>
              </div>

              {/* Jobs List */}
              <div className="mt-3 space-y-1.5 flex-1 flex flex-col justify-end">
                {hasJobs ? (
                  day.jobs?.map((job, idx) => (
                    <Link
                      key={job.id || idx}
                      href={job.id ? `/dashboard/jobs/${job.id}` : "/dashboard/jobs"}
                      className="block p-2 rounded-xl bg-[#e6f9ed]/70 border border-[#16a34a]/20 text-[#111113] hover:bg-[#e6f9ed] transition-colors"
                    >
                      <div className="flex items-center justify-between gap-1 mb-0.5">
                        <span className="text-[10px] font-bold text-[#16a34a]">
                          {job.time}
                        </span>
                        {job.status && (
                          <span
                            className={cn(
                              "text-[8px] uppercase font-bold tracking-wider px-1 py-0.2 rounded border",
                              getStatusBadgeClass(job.status)
                            )}
                          >
                            {job.status === "in_progress" ? "Active" : job.status}
                          </span>
                        )}
                      </div>
                      <p className="text-[11px] font-semibold text-[#111113] truncate">
                        {job.title}
                      </p>
                      {job.vehicle && (
                        <p className="text-[9px] text-[#6b7280] truncate mt-0.5">
                          {job.vehicle}
                        </p>
                      )}
                    </Link>
                  ))
                ) : (
                  <div className="py-2 text-center">
                    <p className="text-[10px] font-medium text-slate-400">
                      {isUnavailable ? "Unavailable" : "No bookings"}
                    </p>
                  </div>
                )}
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}
