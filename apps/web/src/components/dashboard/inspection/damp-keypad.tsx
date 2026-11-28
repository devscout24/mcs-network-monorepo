/**
 * @file src/components/dashboard/inspection/damp-keypad.tsx
 * @description Rapid entry moisture reading keypad (0 to 99) with live AWS band background
 * and "Remove this reading" button when editing existing pins matching Figma.
 */

"use client";

import React from "react";
import { DAMP_BANDS, calculateDampBand } from "@/constants/inspection";

export interface DampKeypadProps {
  pendingPoint: {
    x: number;
    y: number;
    val: string;
    pinIndex: number | null;
  } | null;
  onKeyPress: (num: string) => void;
  onDeleteKey: () => void;
  onNextCommit: () => void;
  onRemovePin: () => void;
}

export function DampKeypad({
  pendingPoint,
  onKeyPress,
  onDeleteKey,
  onNextCommit,
  onRemovePin,
}: DampKeypadProps) {
  const readoutVal = pendingPoint?.val || "";
  const readoutBand = readoutVal !== "" ? calculateDampBand(parseInt(readoutVal, 10)) : null;
  const isEditing = pendingPoint && pendingPoint.pinIndex !== null;
  const isPointSelected = Boolean(pendingPoint);

  const bandDef = readoutBand ? DAMP_BANDS.find((b) => b.key === readoutBand) : null;

  return (
    <div className="p-4 sm:p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-3.5">
      <h3 className="text-sm font-bold text-[#0F172A]">
        Reading (0 to 99)
      </h3>

      {/* Readout screen banner matching Figma */}
      <div
        className="h-14 rounded-xl flex items-center justify-between px-4 transition-colors font-sans shadow-2xs"
        style={{
          backgroundColor: bandDef ? bandDef.colorHex : "#F1F5F9",
          color: "#0F172A",
        }}
      >
        <span className="text-2xl sm:text-3xl font-extrabold tracking-tight">
          {readoutVal === "" ? "--" : readoutVal}
        </span>
        <span className="text-xs font-semibold text-[#0F172A]/80">
          {isPointSelected
            ? isEditing
              ? "Editing point"
              : "New point"
            : "No point selected"}
        </span>
      </div>

      {/* Keypad grid */}
      <div className="grid grid-cols-3 gap-2">
        {[1, 2, 3, 4, 5, 6, 7, 8, 9].map((n) => (
          <button
            key={n}
            type="button"
            onClick={() => onKeyPress(String(n))}
            className="min-h-[46px] rounded-xl border border-[#E2E8F0] bg-white hover:bg-slate-50 active:bg-slate-100 font-bold text-base text-[#0F172A] transition-colors cursor-pointer shadow-2xs"
          >
            {n}
          </button>
        ))}
        <button
          type="button"
          onClick={() => onKeyPress("0")}
          className="min-h-[46px] rounded-xl border border-[#E2E8F0] bg-white hover:bg-slate-50 active:bg-slate-100 font-bold text-base text-[#0F172A] transition-colors cursor-pointer shadow-2xs"
        >
          0
        </button>
        <button
          type="button"
          onClick={onDeleteKey}
          className="min-h-[46px] rounded-xl border border-[#E2E8F0] bg-white hover:bg-slate-50 active:bg-slate-100 font-bold text-xs text-[#0F172A] transition-colors cursor-pointer shadow-2xs"
        >
          Del
        </button>
        <button
          type="button"
          onClick={onNextCommit}
          disabled={!pendingPoint || pendingPoint.val === ""}
          className="min-h-[46px] rounded-xl bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] text-white font-bold text-xs transition-colors shadow-xs cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
        >
          Next
        </button>
      </div>

      {/* Remove point button if editing */}
      {isEditing && (
        <button
          type="button"
          onClick={onRemovePin}
          className="w-full mt-2 py-2.5 px-3 rounded-full border border-[#FCA5A5] bg-white hover:bg-red-50 text-xs font-bold text-[#DC2626] transition-colors cursor-pointer shadow-2xs"
        >
          Remove this reading
        </button>
      )}
    </div>
  );
}
