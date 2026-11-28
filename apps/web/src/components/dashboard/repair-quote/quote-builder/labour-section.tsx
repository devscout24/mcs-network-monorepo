"use client";

import React from "react";
import { Plus, Trash2, Clock, Sparkles } from "lucide-react";
import { formatGbp, REPAIR_RULES } from "@/lib/repair-quote/calculations";
import type { RepairLabourLine } from "@/interface/repair-quote";

interface LabourSectionProps {
  labour: RepairLabourLine[];
  onAddLabour: () => void;
  onAddFailedInspectionLines: () => void;
  onUpdateLabour: (
    id: string,
    field: "description" | "hours",
    value: string | number
  ) => void;
  onRemoveLabour: (id: string) => void;
}

export function LabourSection({
  labour,
  onAddLabour,
  onAddFailedInspectionLines,
  onUpdateLabour,
  onRemoveLabour,
}: LabourSectionProps) {
  return (
    <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h2 className="text-base font-extrabold text-[#0F172A] flex items-center gap-2">
            <Clock className="w-4 h-4 text-[#15803D]" />
            <span>Labour</span>
          </h2>
          <p className="text-xs text-[#64748B] mt-0.5">
            Hours in quarter-hour increments (0.25). MCS platform rate is fixed
            at {formatGbp(REPAIR_RULES.labourRatePerHour)}/hour.
          </p>
        </div>
      </div>

      <div className="space-y-3">
        {labour.map((l) => {
          const lineCost = l.hours * REPAIR_RULES.labourRatePerHour;

          return (
            <div
              key={l.id}
              className="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-2.5"
            >
              <div className="flex items-center gap-2">
                <input
                  type="text"
                  value={l.description}
                  onChange={(e) =>
                    onUpdateLabour(l.id, "description", e.target.value)
                  }
                  placeholder="Work description, e.g. Fit new pump, test pressure"
                  className="flex-1 h-10 px-3 rounded-lg border border-[#CBD5E1] bg-white text-xs font-semibold text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
                />
                <button
                  type="button"
                  onClick={() => onRemoveLabour(l.id)}
                  className="w-10 h-10 rounded-lg flex items-center justify-center text-[#94A3B8] hover:text-red-600 hover:bg-red-50 transition-colors shrink-0 cursor-pointer"
                  title="Remove labour line"
                >
                  <Trash2 className="w-4 h-4" />
                </button>
              </div>

              <div className="flex items-center justify-between pt-1 border-t border-[#EDF1F3]">
                <div className="flex items-center gap-2">
                  <span className="text-xs font-bold text-[#64748B]">
                    Hours:
                  </span>
                  <input
                    type="number"
                    min="0.25"
                    step="0.25"
                    value={l.hours || ""}
                    onChange={(e) =>
                      onUpdateLabour(
                        l.id,
                        "hours",
                        parseFloat(e.target.value) || 0
                      )
                    }
                    className="w-20 h-8 px-2 rounded-md border border-[#CBD5E1] bg-white text-xs font-bold text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
                  />
                  <span className="text-xs text-[#64748B]">hrs</span>
                </div>

                <span className="text-xs font-extrabold text-[#0F172A]">
                  {formatGbp(lineCost)}
                </span>
              </div>
            </div>
          );
        })}
      </div>

      <div className="flex flex-wrap items-center gap-3">
        <button
          type="button"
          onClick={onAddLabour}
          className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-bold text-[#0F172A] transition-colors cursor-pointer"
        >
          <Plus className="w-3.5 h-3.5" />
          <span>Add labour line</span>
        </button>

        <button
          type="button"
          onClick={onAddFailedInspectionLines}
          className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#F0FDF4] border border-[#86EFAC] text-xs font-bold text-[#15803D] hover:bg-[#DCFCE7] transition-colors cursor-pointer"
        >
          <Sparkles className="w-3.5 h-3.5" />
          <span>Add failed inspection lines</span>
        </button>
      </div>
    </div>
  );
}
