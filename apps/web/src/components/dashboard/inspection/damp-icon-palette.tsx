/**
 * @file src/components/dashboard/inspection/damp-icon-palette.tsx
 * @description Icon toolbox and manipulation toolbar for Damp Survey views.
 * Supports 8 AWS inspection icons with Rotate, Scale, and Remove controls matching Figma.
 */

"use client";

import React from "react";
import { DAMP_TOOLS } from "@/constants/inspection";
import type { DampIconType, DampPlacedIcon } from "@/interface/inspection";
import { cn } from "@/lib/utils";

export interface DampIconPaletteProps {
  selectedTool: DampIconType | null;
  onSelectTool: (type: DampIconType) => void;
}

export function DampIconPalette({
  selectedTool,
  onSelectTool,
}: DampIconPaletteProps) {
  return (
    <div className="p-4 sm:p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-3">
      <h3 className="text-sm font-bold text-[#0F172A]">
        Icon toolbox
      </h3>
      <div className="flex flex-wrap gap-2">
        {DAMP_TOOLS.map((t) => {
          const isActive = selectedTool === t.type;
          return (
            <button
              key={t.type}
              type="button"
              onClick={() => onSelectTool(t.type)}
              className={cn(
                "px-3 py-1.5 rounded-lg border text-xs font-semibold transition-all cursor-pointer",
                isActive
                  ? "bg-[#DCFCE7] border-[#15803D] text-[#15803D] font-bold shadow-2xs"
                  : "bg-white border-[#E2E8F0] text-[#0F172A] hover:bg-slate-50 hover:border-slate-300"
              )}
            >
              {t.label}
            </button>
          );
        })}
      </div>
    </div>
  );
}

export interface SelectedIconToolbarProps {
  selectedIcon: DampPlacedIcon | null;
  onRotateIcon: (delta: number) => void;
  onScaleIcon: (delta: number) => void;
  onRemoveIcon: () => void;
}

export function SelectedIconToolbar({
  selectedIcon,
  onRotateIcon,
  onScaleIcon,
  onRemoveIcon,
}: SelectedIconToolbarProps) {
  const isEnabled = Boolean(selectedIcon);

  return (
    <div className="flex items-center gap-2 flex-wrap text-xs pt-1">
      <span className="text-[#64748B] font-medium mr-1 select-none">
        Selected icon
      </span>
      <button
        type="button"
        disabled={!isEnabled}
        onClick={() => onRotateIcon(-15)}
        className="px-3 py-1 rounded-full border border-[#E2E8F0] bg-white text-xs font-semibold text-[#0F172A] hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer shadow-2xs"
      >
        Rotate left
      </button>
      <button
        type="button"
        disabled={!isEnabled}
        onClick={() => onRotateIcon(15)}
        className="px-3 py-1 rounded-full border border-[#E2E8F0] bg-white text-xs font-semibold text-[#0F172A] hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer shadow-2xs"
      >
        Rotate right
      </button>
      <button
        type="button"
        disabled={!isEnabled}
        onClick={() => onScaleIcon(-0.2)}
        className="px-3 py-1 rounded-full border border-[#E2E8F0] bg-white text-xs font-semibold text-[#0F172A] hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer shadow-2xs"
      >
        Smaller
      </button>
      <button
        type="button"
        disabled={!isEnabled}
        onClick={() => onScaleIcon(0.2)}
        className="px-3 py-1 rounded-full border border-[#E2E8F0] bg-white text-xs font-semibold text-[#0F172A] hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer shadow-2xs"
      >
        Larger
      </button>
      <button
        type="button"
        disabled={!isEnabled}
        onClick={onRemoveIcon}
        className="px-3 py-1 rounded-full border border-[#FCA5A5] bg-white text-xs font-semibold text-[#DC2626] hover:bg-red-50 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer shadow-2xs"
      >
        Remove
      </button>
    </div>
  );
}
