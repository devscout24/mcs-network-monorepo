/**
 * @file src/components/dashboard/schedule-month-grid.tsx
 * @description Full-month schedule calendar with live jobs, daily hours and per-day availability editing.
 */

"use client";

import { useState } from "react";
import Link from "next/link";
import { Calendar, ChevronLeft, ChevronRight, Pencil } from "lucide-react";
import { cn } from "@/lib/utils";
import type { DaySchedule } from "@/interface/dashboard";

const WEEKDAYS = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"] as const;
const MAX_VISIBLE_JOBS = 2;

export interface ScheduleMonthGridProps {
  /** Loaded days, keyed by their ISO `date`. */
  days: readonly DaySchedule[];
  onEditDay?: (day: DaySchedule) => void;
  className?: string;
}

function getStatusBadgeClass(status?: string): string {
  switch (status) {
    case "in_progress":
      return "bg-blue-50 text-blue-700 border-blue-200";
    case "new":
      return "bg-amber-50 text-amber-700 border-amber-200";
    case "completed":
      return "bg-slate-100 text-slate-700 border-slate-200";
    default:
      return "bg-[#e6f9ed] text-[#16a34a] border-emerald-200";
  }
}

function shiftMonth(month: string, offset: number): string {
  const [year, monthNumber] = month.split("-").map(Number);
  return new Date(Date.UTC(year, monthNumber - 1 + offset, 1)).toISOString().slice(0, 7);
}

/** ISO dates of a "YYYY-MM" month, padded with nulls so the first date sits under its weekday (Monday first). */
export function buildMonthCells(month: string): (string | null)[] {
  const [year, monthNumber] = month.split("-").map(Number);
  const leadingBlanks = (new Date(Date.UTC(year, monthNumber - 1, 1)).getUTCDay() + 6) % 7;
  const daysInMonth = new Date(Date.UTC(year, monthNumber, 0)).getUTCDate();
  const cells: (string | null)[] = [
    ...Array<null>(leadingBlanks).fill(null),
    ...Array.from({ length: daysInMonth }, (_, i) => `${month}-${String(i + 1).padStart(2, "0")}`),
  ];
  while (cells.length % 7 !== 0) cells.push(null);
  return cells;
}

export function ScheduleMonthGrid({ days, onEditDay, className }: ScheduleMonthGridProps) {
  const datedDays = days.filter((d): d is DaySchedule & { date: string } => Boolean(d.date));
  const daysByDate = new Map(datedDays.map((d) => [d.date, d]));
  const today = datedDays.find((d) => d.isToday)?.date ?? new Date().toISOString().slice(0, 10);
  const currentMonth = today.slice(0, 7);
  const lastMonth = datedDays[datedDays.length - 1]?.date.slice(0, 7) ?? currentMonth;

  const [month, setMonth] = useState(currentMonth);
  const [year, monthNumber] = month.split("-").map(Number);
  const monthLabel = new Date(Date.UTC(year, monthNumber - 1, 1)).toLocaleDateString("en-GB", {
    month: "long",
    year: "numeric",
    timeZone: "UTC",
  });

  const navButtonClass =
    "inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition-all cursor-pointer";

  return (
    <div className={className}>
      {/* Month navigation */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 p-2.5 sm:p-3 rounded-2xl bg-white border border-[#edf1f3] shadow-2xs">
        <div className="flex items-center gap-2">
          <button
            type="button"
            onClick={() => setMonth(shiftMonth(month, -1))}
            disabled={month <= currentMonth}
            className={navButtonClass}
          >
            <ChevronLeft className="w-4 h-4" />
            <span>Previous Month</span>
          </button>
          <button
            type="button"
            onClick={() => setMonth(shiftMonth(month, 1))}
            disabled={month >= lastMonth}
            className={navButtonClass}
          >
            <span>Next Month</span>
            <ChevronRight className="w-4 h-4" />
          </button>
          {month !== currentMonth && (
            <button
              type="button"
              onClick={() => setMonth(currentMonth)}
              className="px-2.5 py-1.5 rounded-xl text-xs font-bold text-[#16a34a] hover:bg-[#e6f9ed] transition-colors cursor-pointer"
            >
              Current Month
            </button>
          )}
        </div>

        <h2 className="flex items-center gap-2 text-sm font-bold text-[#111113]" aria-live="polite">
          <Calendar className="w-4 h-4 text-[#16a34a]" />
          {monthLabel}
        </h2>
      </div>

      {/* Calendar (scrolls sideways on small screens) */}
      <div className="overflow-x-auto rounded-2xl border border-[#edf1f3] bg-white shadow-xs">
        <div className="min-w-[760px]">
          <div className="grid grid-cols-7 border-b border-[#edf1f3] bg-[#f8fafc]">
            {WEEKDAYS.map((weekday) => (
              <div
                key={weekday}
                className="px-3 py-2.5 text-[11px] font-bold uppercase tracking-wider text-[#6b7280]"
              >
                {weekday}
              </div>
            ))}
          </div>

          <div className="grid grid-cols-7 gap-px bg-[#edf1f3]">
            {buildMonthCells(month).map((date, index) => {
              if (!date) {
                return <div key={`blank-${index}`} className="min-h-[112px] bg-[#fbfcfc]" />;
              }

              const day = daysByDate.get(date);
              const isToday = date === today;
              const isPast = date < today;
              const isUnavailable = Boolean(day?.isUnavailable);
              const jobs = day?.jobs ?? [];

              return (
                <div
                  key={date}
                  data-date={date}
                  className={cn(
                    "min-h-[112px] p-2 flex flex-col gap-1.5",
                    isUnavailable || !day ? "bg-[#f8f9fa]" : "bg-white",
                    isToday && "ring-2 ring-inset ring-[#1c7d2e]/60"
                  )}
                >
                  <div className="flex items-center gap-1.5">
                    <span
                      className={cn(
                        "text-base font-black",
                        isToday ? "text-[#1c7d2e]" : isPast || !day ? "text-slate-400" : "text-[#111113]"
                      )}
                    >
                      {Number(date.slice(8))}
                    </span>
                    {isToday && (
                      <span className="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider bg-[#1c7d2e] text-white">
                        Today
                      </span>
                    )}
                    {!isToday && day?.isOverride && (
                      <span className="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-200">
                        Custom
                      </span>
                    )}
                    {onEditDay && day && !isPast && (
                      <button
                        type="button"
                        onClick={() => onEditDay(day)}
                        title={`Edit availability for ${date}`}
                        aria-label={`Edit availability for ${date}`}
                        className="ml-auto p-1 rounded-md text-slate-400 hover:text-[#1c7d2e] hover:bg-[#e6f9ed] transition-colors cursor-pointer"
                      >
                        <Pencil className="w-3 h-3" />
                      </button>
                    )}
                  </div>

                  {day && (
                    <span className={cn("text-[10px] font-medium", isUnavailable ? "text-slate-400" : "text-slate-500")}>
                      {isUnavailable ? "Off" : `${day.startTime || "08:00"}–${day.endTime || "18:00"}`}
                    </span>
                  )}

                  {jobs.slice(0, MAX_VISIBLE_JOBS).map((job, jobIndex) => (
                    <Link
                      key={job.id || jobIndex}
                      href={job.id ? `/dashboard/jobs/${job.id}` : "/dashboard/jobs"}
                      title={[job.time, job.title, job.vehicle].filter(Boolean).join(" · ")}
                      className={cn(
                        "block px-1.5 py-1 rounded-md border text-[10px] font-semibold truncate hover:opacity-80 transition-opacity",
                        getStatusBadgeClass(job.status)
                      )}
                    >
                      {job.time} {job.title}
                    </Link>
                  ))}
                  {jobs.length > MAX_VISIBLE_JOBS && (
                    <Link href="/dashboard/jobs" className="text-[10px] font-bold text-[#16a34a] hover:underline">
                      +{jobs.length - MAX_VISIBLE_JOBS} more
                    </Link>
                  )}
                </div>
              );
            })}
          </div>
        </div>
      </div>
    </div>
  );
}
