/**
 * @file src/components/dashboard/schedule-view.tsx
 * @description Schedule screen view implementing Figma node-id=777-3680 and node-id=777-3731.
 */

"use client";

import { useState, useEffect } from "react";
import { toast } from "sonner";
import { ScheduleMonthGrid } from "./schedule-month-grid";
import { WorkingHoursCard } from "./working-hours-card";
import { EditWorkingHoursModal } from "./edit-working-hours-modal";
import type { DaySchedule, WorkingHoursDay } from "@/interface/dashboard";
import { MOCK_SCHEDULE_DAYS, MOCK_WORKING_HOURS } from "@/constants/dashboard";
import { engineerDashboardService } from "@/lib/api/services/engineer-dashboard.service";
import { cn } from "@/lib/utils";

export interface ScheduleViewProps {
  days?: readonly DaySchedule[];
  workingHours?: readonly WorkingHoursDay[];
  isAvailable?: boolean;
  initialModalOpen?: boolean;
  onSaveHours?: (newHours: WorkingHoursDay[]) => Promise<void> | void;
  className?: string;
}

function formatHourDisplay(timeStr?: string): string {
  if (!timeStr) return "8am";
  const [hStr, mStr] = timeStr.split(":");
  let h = parseInt(hStr, 10);
  const m = parseInt(mStr || "0", 10);
  const ampm = h >= 12 ? "pm" : "am";
  h = h % 12 || 12;
  return m === 0 ? `${h}${ampm}` : `${h}:${m.toString().padStart(2, "0")}${ampm}`;
}

/** Save responses start at the current week, so merge by date to keep the earlier days of the month. */
export function mergeScheduleDays(
  current: readonly DaySchedule[],
  updated: readonly DaySchedule[]
): DaySchedule[] {
  const updatedByDate = new Map(updated.map((d) => [d.date, d]));
  return current.map((d) => updatedByDate.get(d.date) ?? d);
}

export function ScheduleView({
  days = MOCK_SCHEDULE_DAYS,
  workingHours = MOCK_WORKING_HOURS,
  isAvailable = true,
  initialModalOpen = false,
  onSaveHours,
  className,
}: ScheduleViewProps) {
  const [isModalOpen, setIsModalOpen] = useState(initialModalOpen);
  const [hours, setHours] = useState<WorkingHoursDay[]>([...workingHours]);
  const [scheduleDays, setScheduleDays] = useState<DaySchedule[]>([...days]);
  const [editingDay, setEditingDay] = useState<DaySchedule | null>(null);
  const [dayAvailable, setDayAvailable] = useState(true);
  const [dayStart, setDayStart] = useState("08:00");
  const [dayEnd, setDayEnd] = useState("18:00");
  const [isSavingDay, setIsSavingDay] = useState(false);

  useEffect(() => {
    if (workingHours && workingHours.length > 0) {
      setHours([...workingHours]);
    }
  }, [workingHours]);

  useEffect(() => {
    if (days && days.length > 0) {
      setScheduleDays([...days]);
    }
  }, [days]);

  const handleOpenEditDay = (day: DaySchedule) => {
    setEditingDay(day);
    setDayAvailable(!day.isUnavailable);
    setDayStart(day.startTime || "08:00");
    setDayEnd(day.endTime || "18:00");
  };

  const handleSaveDayOverride = async () => {
    if (!editingDay?.date) return;
    try {
      setIsSavingDay(true);
      const res = await engineerDashboardService.updateDateSchedule({
        date: editingDay.date,
        is_available: dayAvailable,
        start_time: dayStart,
        end_time: dayEnd,
      });
      if (res?.days) setScheduleDays((prev) => mergeScheduleDays(prev, res.days));
      toast.success(`Availability updated for ${editingDay.date}.`);
      setEditingDay(null);
    } catch {
      toast.error("Failed to update day availability.");
    } finally {
      setIsSavingDay(false);
    }
  };

  const handleResetDayOverride = async () => {
    if (!editingDay?.date) return;
    try {
      setIsSavingDay(true);
      const res = await engineerDashboardService.deleteDateSchedule(editingDay.date);
      if (res?.days) setScheduleDays((prev) => mergeScheduleDays(prev, res.days));
      toast.success(`Reverted ${editingDay.date} to weekly default.`);
      setEditingDay(null);
    } catch {
      toast.error("Failed to reset day availability.");
    } finally {
      setIsSavingDay(false);
    }
  };

  const handleSaveHours = async (newHours: WorkingHoursDay[]) => {
    try {
      setHours(newHours);
      if (onSaveHours) {
        await onSaveHours(newHours);
      } else {
        await engineerDashboardService.updateSchedule(newHours);
      }
      toast.success("Working hours updated successfully.");
    } catch (err) {
      toast.error("Failed to update working hours. Please try again.");
      throw err;
    }
  };

  // Compute summary strings matching Figma node 777:3721
  const mon = hours.find((h) => h.day === "Monday" || h.day === "Mon");
  const sat = hours.find((h) => h.day === "Saturday" || h.day === "Sat");
  const sun = hours.find((h) => h.day === "Sunday" || h.day === "Sun");

  const weekdayHours = mon
    ? mon.isUnavailable
      ? "Mon–Fri: Off"
      : `Mon–Fri: ${formatHourDisplay(mon.start)} – ${formatHourDisplay(mon.end)}`
    : "Mon–Fri: 8am – 6pm";

  const saturdayHours = sat
    ? sat.isUnavailable
      ? "Sat: Off"
      : `Sat: ${formatHourDisplay(sat.start)} – ${formatHourDisplay(sat.end)}`
    : "Sat: 9am – 1pm";

  const sundayHours = sun
    ? sun.isUnavailable
      ? "Sun: Off"
      : `Sun: ${formatHourDisplay(sun.start)} – ${formatHourDisplay(sun.end)}`
    : "Sun: Off";

  return (
    <div className={cn("space-y-6 animate-in fade-in duration-200", className)}>
      {/* Page heading & live availability */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <h1 className="text-2xl sm:text-[28px] lg:text-[30px] font-extrabold tracking-tight text-[#111113]">
            Schedule
          </h1>
          <p className="text-xs text-[#6b7280] mt-0.5">
            Overview of your daily working hours and dispatched bookings
          </p>
        </div>

        <span
          className={cn(
            "inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold w-fit transition-colors",
            isAvailable
              ? "bg-[#e6f9ed] text-[#16a34a]"
              : "bg-amber-50 text-amber-700 border border-amber-200"
          )}
        >
          <span className={cn("w-2 h-2 rounded-full", isAvailable ? "bg-[#16a34a]" : "bg-amber-500")} />
          {isAvailable ? "Available for jobs" : "Unavailable for jobs"}
        </span>
      </div>

      {/* Working Hours Summary Card matching Figma 777:3721 */}
      <WorkingHoursCard
        hours={hours}
        weekdayHours={weekdayHours}
        saturdayHours={saturdayHours}
        sundayHours={sundayHours}
        onEditWorkingHours={() => setIsModalOpen(true)}
      />

      {/* Full month calendar */}
      <ScheduleMonthGrid days={scheduleDays} onEditDay={handleOpenEditDay} />

      {/* Edit Working Hours Modal matching Figma 777:3731 */}
      <EditWorkingHoursModal
        isOpen={isModalOpen}
        onClose={() => setIsModalOpen(false)}
        onSave={handleSaveHours}
        initialHours={hours}
      />

      {/* Edit Specific Date Availability Modal */}
      {editingDay && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
          <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
            <div>
              <h3 className="text-lg font-bold text-[#111113]">
                Edit Availability — {editingDay.date}
              </h3>
              <p className="text-xs text-[#6b7280] mt-0.5">
                Override your regular weekly hours for this specific date only.
              </p>
            </div>

            <div className="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
              <span className="text-sm font-semibold text-[#111113]">
                Available for jobs
              </span>
              <button
                type="button"
                onClick={() => setDayAvailable((prev) => !prev)}
                className={cn(
                  "px-3 py-1 rounded-full text-xs font-bold transition-colors cursor-pointer",
                  dayAvailable
                    ? "bg-[#e6f9ed] text-[#1c7d2e]"
                    : "bg-slate-200 text-slate-600"
                )}
              >
                {dayAvailable ? "Available" : "Day Off"}
              </button>
            </div>

            {dayAvailable && (
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block text-xs font-semibold text-[#111113] mb-1">
                    Start Time
                  </label>
                  <input
                    type="time"
                    value={dayStart}
                    onChange={(e) => setDayStart(e.target.value)}
                    className="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm"
                  />
                </div>
                <div>
                  <label className="block text-xs font-semibold text-[#111113] mb-1">
                    End Time
                  </label>
                  <input
                    type="time"
                    value={dayEnd}
                    onChange={(e) => setDayEnd(e.target.value)}
                    className="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm"
                  />
                </div>
              </div>
            )}

            <div className="flex items-center justify-between gap-2 pt-2">
              {editingDay.isOverride ? (
                <button
                  type="button"
                  disabled={isSavingDay}
                  onClick={handleResetDayOverride}
                  className="px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer"
                >
                  Reset to Default
                </button>
              ) : (
                <span />
              )}
              <div className="flex items-center gap-2">
                <button
                  type="button"
                  disabled={isSavingDay}
                  onClick={() => setEditingDay(null)}
                  className="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer"
                >
                  Cancel
                </button>
                <button
                  type="button"
                  disabled={isSavingDay}
                  onClick={handleSaveDayOverride}
                  className="px-4 py-2 rounded-xl text-xs font-bold bg-[#1c7d2e] text-white hover:bg-[#166524] disabled:opacity-50 cursor-pointer"
                >
                  {isSavingDay ? "Saving..." : "Save Day"}
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
