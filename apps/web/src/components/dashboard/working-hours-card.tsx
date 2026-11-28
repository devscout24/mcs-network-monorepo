/**
 * @file src/components/dashboard/working-hours-card.tsx
 * @description Working hours summary card matching Figma node-id=777-3721 with full 7-day schedule display.
 */

"use client";

import { Clock, CalendarDays, Pencil } from "lucide-react";
import { cn } from "@/lib/utils";
import type { WorkingHoursDay } from "@/interface/dashboard";

export interface WorkingHoursSummaryProps {
  hours?: readonly WorkingHoursDay[];
  weekdayHours?: string;
  saturdayHours?: string;
  sundayHours?: string;
  onEditWorkingHours?: () => void;
  className?: string;
}

function formatHour(timeStr?: string): string {
  if (!timeStr || timeStr === "—") return "";
  const [hStr, mStr] = timeStr.split(":");
  let h = parseInt(hStr, 10);
  if (isNaN(h)) return timeStr;
  const m = parseInt(mStr || "0", 10);
  const ampm = h >= 12 ? "pm" : "am";
  h = h % 12 || 12;
  return m === 0 ? `${h}${ampm}` : `${h}:${m.toString().padStart(2, "0")}${ampm}`;
}

export function WorkingHoursCard({
  hours,
  weekdayHours = "Mon–Fri: 8am – 6pm",
  saturdayHours = "Sat: 9am – 1pm",
  sundayHours = "Sun: Off",
  onEditWorkingHours,
  className,
}: WorkingHoursSummaryProps) {
  return (
    <div
      className={cn(
        "bg-white border border-[#edf1f3] rounded-2xl p-5 sm:p-6 shadow-xs mt-6 transition-all",
        className
      )}
    >
      {/* Card Header with Edit Action */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
        <div className="flex items-center gap-3">
          <div className="w-10 h-10 rounded-xl bg-[#e6f9ed] text-[#1c7d2e] flex items-center justify-center shrink-0">
            <Clock className="w-5 h-5" />
          </div>
          <div>
            <h3 className="text-base font-bold text-[#111113]">
              Working Hours
            </h3>
            <p className="text-xs text-[#6b7280]">
              Regular weekly schedule available for dispatch jobs
            </p>
          </div>
        </div>

        <button
          type="button"
          onClick={onEditWorkingHours}
          className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-[#1c7d2e] bg-[#e6f9ed] hover:bg-[#d8f5e1] transition-colors cursor-pointer w-fit"
        >
          <Pencil className="w-3.5 h-3.5" />
          <span>Edit Working Hours</span>
        </button>
      </div>

      {/* 7-Day Granular Grid if hours provided */}
      {hours && hours.length > 0 ? (
        <div className="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2">
          {hours.map((item) => {
            const shortDay = item.day.slice(0, 3);
            return (
              <div
                key={item.day}
                className={cn(
                  "flex flex-col items-center justify-center p-2.5 rounded-xl border text-center transition-all",
                  item.isUnavailable
                    ? "bg-[#f8f9fa] border-slate-200/70 text-slate-400"
                    : "bg-white border-slate-200/80 shadow-2xs text-[#111113]"
                )}
              >
                <span className="text-[11px] font-bold text-[#6b7280] uppercase tracking-wider mb-1">
                  {shortDay}
                </span>

                {item.isUnavailable ? (
                  <span className="text-[11px] font-semibold text-slate-400 px-2 py-0.5 rounded-md bg-slate-100">
                    Off
                  </span>
                ) : (
                  <span className="text-[11px] font-semibold text-[#111113] whitespace-nowrap">
                    {formatHour(item.start)} – {formatHour(item.end)}
                  </span>
                )}
              </div>
            );
          })}
        </div>
      ) : (
        /* Fallback pill row */
        <div className="flex flex-wrap items-center gap-2">
          <span className="px-3.5 py-1.5 rounded-full bg-[#f4f5f6] text-xs font-semibold text-[#111113]">
            {weekdayHours}
          </span>
          <span className="px-3.5 py-1.5 rounded-full bg-[#f4f5f6] text-xs font-semibold text-[#111113]">
            {saturdayHours}
          </span>
          <span className="px-3.5 py-1.5 rounded-full bg-[#f4f5f6] text-xs font-semibold text-[#6b7280]">
            {sundayHours}
          </span>
        </div>
      )}
    </div>
  );
}
