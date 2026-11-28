"use client";

import React from "react";
import { DAMP_VIEWS } from "@/constants/inspection";
import { cn } from "@/lib/utils";
import type {
  DampViewKey,
  DampReadingPin,
  DampPlacedIcon,
} from "@/interface/inspection";

interface DampViewTabsProps {
  activeView: DampViewKey;
  dampData: Record<
    DampViewKey,
    { pins: DampReadingPin[]; icons: DampPlacedIcon[] }
  >;
  onSelectView: (view: DampViewKey) => void;
}

export function DampViewTabs({
  activeView,
  dampData,
  onSelectView,
}: DampViewTabsProps) {
  return (
    <div
      className="flex gap-2 overflow-x-auto pb-1 scrollbar-none items-center"
      role="tablist"
    >
      {DAMP_VIEWS.map((v) => {
        const isActive = activeView === v;
        const pinsCount = dampData[v]?.pins?.length || 0;

        return (
          <button
            key={v}
            type="button"
            role="tab"
            aria-selected={isActive}
            onClick={() => onSelectView(v)}
            className={cn(
              "inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-semibold border transition-all shrink-0 min-h-[38px] cursor-pointer",
              isActive
                ? "bg-[#0F172A] border-[#0F172A] text-white shadow-xs"
                : "bg-white border-[#E2E8F0] text-[#0F172A] hover:bg-slate-50 hover:border-slate-300"
            )}
          >
            <span className="capitalize">{v}</span>
            {pinsCount > 0 && (
              <span
                className={cn(
                  "text-[10px] font-bold w-4.5 h-4.5 rounded-full inline-flex items-center justify-center",
                  isActive
                    ? "bg-white text-[#0F172A]"
                    : "bg-[#F1F5F9] text-[#475569]"
                )}
              >
                {pinsCount}
              </span>
            )}
          </button>
        );
      })}
    </div>
  );
}
