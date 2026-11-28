/**
 * @file src/components/dashboard/inspection/observation-rows.tsx
 * @description Dedicated Observations table for digital inspection finalisation sheet.
 * Supports up to 10 dynamic observation rows with "Repaired" checkbox and visible counter.
 * Implements INSPECTION_BUILD_SPEC.md §5.2 and Phase 4.
 */

"use client";

import React from "react";
import { Plus, X } from "lucide-react";
import type { ObservationLine } from "@/interface/inspection";

export interface ObservationRowsProps {
  observations: ObservationLine[];
  onChange: (observations: ObservationLine[]) => void;
  onAutosave?: (observations: ObservationLine[]) => void;
}

export function ObservationRows({
  observations,
  onChange,
  onAutosave,
}: ObservationRowsProps) {
  // Defensive normalization so observations can never crash if text is null/undefined or items are malformed
  const normalizedRows: ObservationLine[] =
    Array.isArray(observations) && observations.length > 0
      ? observations.map((item) => {
          if (!item || typeof item !== "object") {
            return { text: typeof item === "string" ? item : "", repaired: false };
          }
          return {
            text: item.text != null ? String(item.text) : "",
            repaired: Boolean(item.repaired),
          };
        })
      : [{ text: "", repaired: false }];

  const currentRows = normalizedRows.length > 0 ? normalizedRows : [{ text: "", repaired: false }];

  const handleAddRow = () => {
    if (currentRows.length < 10) {
      const next = [...currentRows, { text: "", repaired: false }];
      onChange(next);
      onAutosave?.(next);
    }
  };

  const handleRemoveRow = (index: number) => {
    const next = currentRows.filter((_, i) => i !== index);
    const resolved = next.length > 0 ? next : [{ text: "", repaired: false }];
    onChange(resolved);
    onAutosave?.(resolved);
  };

  const handleUpdateText = (index: number, text: string) => {
    const next = [...currentRows];
    next[index] = { ...next[index], text };
    onChange(next);
    onAutosave?.(next);
  };

  const handleToggleRepaired = (index: number) => {
    const next = [...currentRows];
    next[index] = { ...next[index], repaired: !next[index].repaired };
    onChange(next);
    onAutosave?.(next);
  };

  return (
    <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
      <div className="flex items-center justify-between flex-wrap gap-2">
        <div>
          <h3 className="text-base font-extrabold text-[#0F172A]">
            Service information, additional work and observations
          </h3>
          <p className="text-xs text-[#64748B] mt-0.5">
            Log notes, advisory items, or work done during the inspection (maximum 10 lines).
          </p>
        </div>
        <span className="text-xs font-bold px-2.5 py-1 rounded-full bg-[#F1F5F9] text-[#64748B] border border-[#CBD5E1]">
          {currentRows.filter((r) => (r?.text || "").trim().length > 0).length} of 10 logged
        </span>
      </div>

      <div className="space-y-2.5">
        {currentRows.map((obs, idx) => (
          <div
            key={idx}
            className="flex items-center gap-2 sm:gap-3 p-2 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]"
          >
            <span className="w-5 text-center text-xs font-bold text-[#94A3B8] shrink-0">
              {idx + 1}.
            </span>

            <input
              type="text"
              value={obs?.text || ""}
              onChange={(e) => handleUpdateText(idx, e.target.value)}
              placeholder="What was found, advisory notes, or work done..."
              className="flex-1 h-10 px-3 rounded-lg border border-[#CBD5E1] bg-white text-xs text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
            />

            <label className="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-[#0F172A] cursor-pointer shrink-0 select-none hover:bg-white/60 transition-colors">
              <input
                type="checkbox"
                checked={Boolean(obs?.repaired)}
                onChange={() => handleToggleRepaired(idx)}
                className="w-4 h-4 rounded text-[#15803D] accent-[#15803D] cursor-pointer"
              />
              <span className="hidden sm:inline">Repaired</span>
            </label>

            {currentRows.length > 1 && (
              <button
                type="button"
                onClick={() => handleRemoveRow(idx)}
                aria-label={`Remove observation line ${idx + 1}`}
                className="w-8 h-8 rounded-lg flex items-center justify-center text-[#64748B] hover:bg-red-50 hover:text-red-600 transition-colors shrink-0 cursor-pointer"
              >
                <X className="w-4 h-4" />
              </button>
            )}
          </div>
        ))}
      </div>

      {currentRows.length < 10 ? (
        <button
          type="button"
          onClick={handleAddRow}
          className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-bold text-[#0F172A] transition-colors cursor-pointer shadow-xs"
        >
          <Plus className="w-3.5 h-3.5 text-[#15803D]" />
          <span>Add a line ({currentRows.length} of 10)</span>
        </button>
      ) : (
        <p className="text-xs text-[#64748B] font-medium pt-1">
          Maximum 10 lines registered, matching the official paper form limit.
        </p>
      )}
    </div>
  );
}
