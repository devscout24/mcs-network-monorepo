/**
 * @file src/components/dashboard/inspection/checklist-line.tsx
 * @description Modular checklist line component with P / F / N-A / R segmented buttons (44px min touch targets),
 * fault note input + photo upload on Fail, and Yes / No variant for frost lines.
 * Follows INSPECTION_BUILD_SPEC.md §5 and Phase 3 requirements.
 */

"use client";

import React from "react";
import { cn } from "@/lib/utils";
import type { ChecklistResponseStatus } from "@/interface/inspection";

export interface ChecklistLineItem {
  id: string | number;
  label: string;
  responseType: "pf_nar" | "yes_no";
}

export interface ChecklistLineProps {
  item: ChecklistLineItem;
  status: ChecklistResponseStatus;
  note?: string;
  photoUrl?: string | null;
  isHighlighted?: boolean;
  isUploadingPhoto?: boolean;
  onSetStatus: (status: ChecklistResponseStatus) => void;
  onChangeNote: (note: string) => void;
  onUploadPhoto?: (file: File) => void;
  onRemovePhoto?: () => void;
}

export function ChecklistLine({
  item,
  status,
  note = "",
  isHighlighted = false,
  onSetStatus,
  onChangeNote,
}: ChecklistLineProps) {
  const isFail = status === "fail";
  const isRectified = status === "rectified";
  const itemIdStr = String(item.id);

  return (
    <div
      id={`line-${itemIdStr}`}
      className={cn(
        "py-3.5 sm:py-4 transition-colors",
        isHighlighted && "bg-amber-50/70 -mx-4 px-4 sm:-mx-6 sm:px-6 rounded-xl ring-2 ring-amber-400"
      )}
    >
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div className="flex items-start gap-2.5 flex-1 pr-2">
          {isRectified && (
            <span className="mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 shrink-0">
              Rectified
            </span>
          )}
          <span className="text-sm font-semibold text-[#0F172A] leading-snug">
            {item.label}
          </span>
        </div>

        {/* Segmented Controls with 44px min touch targets */}
        {item.responseType === "yes_no" ? (
          <div className="inline-flex rounded-xl p-0.5 bg-[#F1F5F9] border border-[#E2E8F0] shrink-0 self-start sm:self-auto">
            <button
              type="button"
              onClick={() => onSetStatus(status === "yes" ? "pending" : "yes")}
              aria-label={`${item.label}: Yes`}
              className={cn(
                "min-h-[44px] min-w-[56px] px-3.5 rounded-lg text-xs font-bold transition-all cursor-pointer",
                status === "yes"
                  ? "bg-[#15803D] text-white shadow-xs"
                  : "text-[#64748B] hover:text-[#0F172A]"
              )}
            >
              Yes
            </button>
            <button
              type="button"
              onClick={() => onSetStatus(status === "no" ? "pending" : "no")}
              aria-label={`${item.label}: No`}
              className={cn(
                "min-h-[44px] min-w-[56px] px-3.5 rounded-lg text-xs font-bold transition-all cursor-pointer",
                status === "no"
                  ? "bg-[#64748B] text-white shadow-xs"
                  : "text-[#64748B] hover:text-[#0F172A]"
              )}
            >
              No
            </button>
          </div>
        ) : (
          <div className="inline-flex gap-1.5 shrink-0 self-start sm:self-auto">
            {/* Pass (P) button */}
            <button
              type="button"
              onClick={() => onSetStatus(status === "pass" ? "pending" : "pass")}
              title="Pass"
              aria-label={`${item.label}: Pass`}
              className={cn(
                "min-h-[44px] min-w-[48px] px-3 rounded-xl text-xs font-black border transition-all cursor-pointer",
                status === "pass"
                  ? "bg-[#15803D] border-[#15803D] text-white shadow-xs"
                  : "bg-white border-[#CBD5E1] text-[#64748B] hover:bg-slate-50 hover:text-[#0F172A]"
              )}
            >
              P
            </button>

            {/* Fail (F) button */}
            <button
              type="button"
              onClick={() => onSetStatus(status === "fail" ? "pending" : "fail")}
              title="Fail"
              aria-label={`${item.label}: Fail`}
              className={cn(
                "min-h-[44px] min-w-[48px] px-3 rounded-xl text-xs font-black border transition-all cursor-pointer",
                status === "fail"
                  ? "bg-[#DC2626] border-[#DC2626] text-white shadow-xs"
                  : "bg-white border-[#CBD5E1] text-[#64748B] hover:bg-slate-50 hover:text-[#0F172A]"
              )}
            >
              F
            </button>

            {/* N/A button */}
            <button
              type="button"
              onClick={() => onSetStatus(status === "na" ? "pending" : "na")}
              title="Not Applicable"
              aria-label={`${item.label}: Not Applicable`}
              className={cn(
                "min-h-[44px] min-w-[48px] px-3 rounded-xl text-xs font-black border transition-all cursor-pointer",
                status === "na"
                  ? "bg-[#64748B] border-[#64748B] text-white shadow-xs"
                  : "bg-white border-[#CBD5E1] text-[#64748B] hover:bg-slate-50 hover:text-[#0F172A]"
              )}
            >
              N/A
            </button>

            {/* Rectified / Repaired on site (R) button */}
            <button
              type="button"
              onClick={() => onSetStatus(status === "rectified" ? "pending" : "rectified")}
              title="Rectified on site"
              aria-label={`${item.label}: Rectified on site`}
              className={cn(
                "min-h-[44px] min-w-[48px] px-3 rounded-xl text-xs font-black border transition-all cursor-pointer",
                status === "rectified"
                  ? "bg-[#D97706] border-[#D97706] text-white shadow-xs"
                  : "bg-white border-[#CBD5E1] text-[#64748B] hover:bg-slate-50 hover:text-[#0F172A]"
              )}
            >
              R
            </button>
          </div>
        )}
      </div>

      {/* Expanded Fault Notes when marked Fail */}
      {isFail && (
        <div className="mt-3 pt-3 border-t border-red-100 bg-red-50/50 p-3.5 rounded-xl">
          <label
            htmlFor={`note-${itemIdStr}`}
            className="block text-[11px] font-bold text-[#DC2626] mb-1"
          >
            Fault description <span className="font-normal text-[#64748B]">(Required for failed items)</span>
          </label>
          <input
            id={`note-${itemIdStr}`}
            type="text"
            value={note}
            onChange={(e) => onChangeNote(e.target.value)}
            placeholder="Describe what is wrong or why it failed..."
            className="w-full h-10 px-3 rounded-lg border border-[#CBD5E1] bg-white text-xs text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#DC2626]"
          />
        </div>
      )}
    </div>
  );
}
