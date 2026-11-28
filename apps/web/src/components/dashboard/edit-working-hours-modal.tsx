/**
 * @file src/components/dashboard/edit-working-hours-modal.tsx
 * @description Dialog for editing weekly working hours matching Figma node-id=777-3731 with responsive daylight layout.
 */

"use client";

import { useState, useEffect } from "react";
import { X, Check, Loader2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import type { WorkingHoursDay } from "@/interface/dashboard";
import { MOCK_WORKING_HOURS } from "@/constants/dashboard";

export interface EditWorkingHoursModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSave?: (hours: WorkingHoursDay[]) => Promise<void> | void;
  initialHours?: readonly WorkingHoursDay[];
}

export function EditWorkingHoursModal({
  isOpen,
  onClose,
  onSave,
  initialHours = MOCK_WORKING_HOURS,
}: EditWorkingHoursModalProps) {
  const [hours, setHours] = useState<WorkingHoursDay[]>(() =>
    initialHours.map((h) => ({ ...h }))
  );
  const [isSaving, setIsSaving] = useState(false);

  // Sync state whenever the modal opens or fresh initialHours are provided
  useEffect(() => {
    if (isOpen && initialHours && initialHours.length > 0) {
      setHours(initialHours.map((h) => ({ ...h })));
    }
  }, [isOpen, initialHours]);

  if (!isOpen) return null;

  const updateDay = (index: number, fields: Partial<WorkingHoursDay>) => {
    setHours((prev) => {
      const copy = [...prev];
      const current = copy[index];
      const updated = { ...current, ...fields };

      // If user unchecks Unavailable and time was empty or unset, restore reasonable defaults
      if (fields.isUnavailable === false) {
        if (!updated.start || updated.start === "—" || updated.start === "00:00") {
          updated.start = current.start && current.start !== "—" && current.start !== "00:00"
            ? current.start
            : "08:00";
        }
        if (!updated.end || updated.end === "—" || updated.end === "00:00") {
          updated.end = current.end && current.end !== "—" && current.end !== "00:00"
            ? current.end
            : "18:00";
        }
      }

      copy[index] = updated;
      return copy;
    });
  };

  const handleSave = async () => {
    try {
      setIsSaving(true);
      if (onSave) {
        await onSave(hours);
      }
      onClose();
    } catch (err) {
      console.error("[EditWorkingHoursModal] Failed to save hours:", err);
    } finally {
      setIsSaving(false);
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs animate-in fade-in duration-200">
      <div className="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 max-w-[580px] w-full shadow-2xl animate-in zoom-in-95 duration-200">
        {/* Modal Header matching Figma 777:3783 */}
        <div className="flex items-center justify-between pb-4 border-b border-slate-100">
          <div>
            <h2 className="text-xl font-bold text-[#111113]">
              Edit Working Hours
            </h2>
            <p className="text-xs text-[#6b7280] mt-0.5">
              Set your typical weekly shift hours and unavailable days.
            </p>
          </div>
          <button
            type="button"
            onClick={onClose}
            disabled={isSaving}
            className="w-8 h-8 rounded-full flex items-center justify-center text-[#6b7280] hover:text-[#111113] hover:bg-slate-100 transition-colors cursor-pointer disabled:opacity-50"
            aria-label="Close dialog"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Day-by-Day Rows matching Figma 777:3786 */}
        <div className="py-4 space-y-2.5">
          {hours.map((item, idx) => (
            <div
              key={item.day}
              className={cn(
                "flex items-center justify-between gap-3 px-3 py-2 rounded-xl transition-colors",
                item.isUnavailable
                  ? "bg-slate-50/70"
                  : "bg-white hover:bg-slate-50/60"
              )}
            >
              {/* Day Name (ample width preventing clipping) & Time Inputs */}
              <div className="flex items-center gap-2.5">
                <span className="w-28 sm:w-32 shrink-0 text-sm font-semibold text-[#111113]">
                  {item.day}
                </span>

                <div className="flex items-center gap-1.5">
                  <input
                    type="text"
                    disabled={item.isUnavailable || isSaving}
                    value={item.isUnavailable ? "—" : item.start}
                    onChange={(e) => updateDay(idx, { start: e.target.value })}
                    placeholder="08:00"
                    className={cn(
                      "w-[76px] sm:w-[84px] h-[36px] rounded-xl border text-center text-xs sm:text-sm font-semibold transition-all",
                      item.isUnavailable
                        ? "bg-[#edf1f3] border-transparent text-[#9ca3af] cursor-not-allowed select-none"
                        : "bg-white border-slate-200 text-[#111113] hover:border-slate-300 focus:outline-none focus:border-[#1c7d2e] focus:ring-2 focus:ring-[#1c7d2e]/10"
                    )}
                  />
                  <span className="text-[#9ca3af] text-xs font-bold px-0.5">–</span>
                  <input
                    type="text"
                    disabled={item.isUnavailable || isSaving}
                    value={item.isUnavailable ? "—" : item.end}
                    onChange={(e) => updateDay(idx, { end: e.target.value })}
                    placeholder="18:00"
                    className={cn(
                      "w-[76px] sm:w-[84px] h-[36px] rounded-xl border text-center text-xs sm:text-sm font-semibold transition-all",
                      item.isUnavailable
                        ? "bg-[#edf1f3] border-transparent text-[#9ca3af] cursor-not-allowed select-none"
                        : "bg-white border-slate-200 text-[#111113] hover:border-slate-300 focus:outline-none focus:border-[#1c7d2e] focus:ring-2 focus:ring-[#1c7d2e]/10"
                    )}
                  />
                </div>
              </div>

              {/* Unavailable Checkbox matching Figma 777:3796 */}
              <button
                type="button"
                disabled={isSaving}
                onClick={() => updateDay(idx, { isUnavailable: !item.isUnavailable })}
                className="flex items-center gap-2 cursor-pointer select-none text-xs font-medium text-[#6b7280] hover:text-[#111113] shrink-0 transition-colors disabled:opacity-50"
              >
                <div
                  className={cn(
                    "w-4 h-4 rounded-md border flex items-center justify-center transition-all",
                    item.isUnavailable
                      ? "bg-[#1c7d2e] border-[#1c7d2e] text-white shadow-xs"
                      : "border-slate-300 bg-white hover:border-slate-400"
                  )}
                >
                  {item.isUnavailable && <Check className="w-3 h-3 stroke-[3]" />}
                </div>
                <span>Unavailable</span>
              </button>
            </div>
          ))}
        </div>

        {/* Modal Action Buttons */}
        <div className="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
          <Button
            type="button"
            variant="outline"
            onClick={onClose}
            disabled={isSaving}
            className="rounded-full px-6 sm:px-8 text-sm font-semibold h-11 border-slate-200 text-[#111113] hover:bg-slate-50 shadow-none cursor-pointer transition-colors disabled:opacity-50"
          >
            Cancel
          </Button>

          <Button
            type="button"
            onClick={handleSave}
            disabled={isSaving}
            className="rounded-full px-6 sm:px-8 text-sm font-semibold h-11 bg-[#1c7d2e] hover:bg-[#166524] text-white shadow-xs cursor-pointer transition-all flex items-center gap-2 disabled:opacity-75"
          >
            {isSaving && <Loader2 className="w-4 h-4 animate-spin" />}
            <span>{isSaving ? "Saving..." : "Save Changes"}</span>
          </Button>
        </div>
      </div>
    </div>
  );
}
