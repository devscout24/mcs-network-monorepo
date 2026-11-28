/**
 * @file src/components/dashboard/inspection/fire-safety-dates.tsx
 * @description Fire safety alarm and extinguisher expiry dates block with N/A toggles
 * and verbatim AWS fire safety disclaimer matching INSPECTION_BUILD_SPEC.md §5.
 */

"use client";

import React from "react";
import { Info, ShieldAlert } from "lucide-react";
import { cn } from "@/lib/utils";

export interface FireSafetyDatesProps {
  dates: {
    smoke: string;
    co: string;
    ext: string;
  };
  disclaimer?: string;
  onChangeDate: (key: "smoke" | "co" | "ext", value: string) => void;
  onToggleNA: (key: "smoke" | "co" | "ext") => void;
}

export function FireSafetyDates({
  dates,
  disclaimer = "IMPORTANT: All appliances are tested for operation only. This does not confirm that they are working to the prescribed standard. Additional servicing may be required for warranty purposes/products (e.g. fridge).",
  onChangeDate,
  onToggleNA,
}: FireSafetyDatesProps) {
  const fields = [
    {
      key: "smoke" as const,
      label: "Smoke alarm expiry date",
      placeholder: "e.g. 10/2028 or MM/YYYY",
    },
    {
      key: "co" as const,
      label: "CO alarm expiry date",
      placeholder: "e.g. 04/2029 or MM/YYYY",
    },
    {
      key: "ext" as const,
      label: "Fire extinguisher expiry date",
      placeholder: "e.g. 2027 or MM/YYYY",
    },
  ];

  return (
    <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
      <div>
        <h3 className="text-base font-extrabold text-[#0F172A]">
          Alarm and extinguisher dates
        </h3>
        <p className="text-xs text-[#64748B] mt-0.5">
          Every box needs an expiry date, or toggle N/A when it is not visible or not fitted.
        </p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
        {fields.map((f) => {
          const val = dates[f.key] || "";
          const isNA = val.toUpperCase() === "N/A";

          return (
            <div
              key={f.key}
              className="p-3.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] space-y-2"
            >
              <div className="flex items-center justify-between gap-2">
                <label
                  htmlFor={`date-${f.key}`}
                  className="text-xs font-bold text-[#0F172A]"
                >
                  {f.label}
                </label>
                <button
                  type="button"
                  onClick={() => onToggleNA(f.key)}
                  className={cn(
                    "text-[10px] font-black px-2 py-0.5 rounded-md border transition-all cursor-pointer",
                    isNA
                      ? "bg-[#0F172A] border-[#0F172A] text-white"
                      : "bg-white border-[#CBD5E1] text-[#64748B] hover:text-[#0F172A]"
                  )}
                >
                  N/A
                </button>
              </div>

              <input
                id={`date-${f.key}`}
                type="text"
                disabled={isNA}
                value={isNA ? "N/A" : val}
                onChange={(e) => onChangeDate(f.key, e.target.value)}
                placeholder={f.placeholder}
                className={cn(
                  "w-full h-10 px-3 rounded-lg border text-xs font-medium focus:outline-none transition-colors",
                  isNA
                    ? "bg-slate-100 border-[#E2E8F0] text-[#94A3B8] cursor-not-allowed italic"
                    : "bg-white border-[#CBD5E1] text-[#0F172A] focus:ring-2 focus:ring-[#15803D]"
                )}
              />
            </div>
          );
        })}
      </div>

      {/* Verbatim Fire Safety Disclaimer */}
      <div className="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200/80 flex items-start gap-2.5">
        <ShieldAlert className="w-4 h-4 text-amber-700 shrink-0 mt-0.5" />
        <p className="text-[11px] leading-relaxed text-amber-900">
          {disclaimer}
        </p>
      </div>
    </div>
  );
}
