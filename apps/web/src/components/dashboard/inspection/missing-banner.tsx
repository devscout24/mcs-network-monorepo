/**
 * @file src/components/dashboard/inspection/missing-banner.tsx
 * @description Alert banner showing grouped inspection validation failures with "Go to it" jump buttons.
 * Implements INSPECTION_BUILD_SPEC.md §9.
 */

import React from "react";
import { AlertCircle, CheckCircle2, ArrowRight } from "lucide-react";
import type { GroupedProblem } from "@/interface/inspection";

interface MissingBannerProps {
  problems: GroupedProblem[];
  totalCount: number;
  showMissing: boolean;
  onFixProblem: (problem: GroupedProblem) => void;
}

export function MissingBanner({
  problems,
  totalCount,
  showMissing,
  onFixProblem,
}: MissingBannerProps) {
  if (!showMissing) return null;

  if (problems.length === 0) {
    return (
      <div className="mb-5 p-4 rounded-xl bg-[#F0FDF4] border border-[#86EFAC] text-[#15803D] flex items-center gap-3">
        <CheckCircle2 className="w-5 h-5 text-[#15803D] shrink-0" />
        <span className="text-sm font-semibold">
          Everything is complete. You can now submit the inspection.
        </span>
      </div>
    );
  }

  return (
    <div
      role="alert"
      className="mb-5 p-4 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-[#0F172A] shadow-xs animate-in fade-in duration-200"
    >
      <div className="flex items-center gap-2 mb-2 font-bold text-sm text-[#DC2626]">
        <AlertCircle className="w-4 h-4 text-[#DC2626] shrink-0" />
        <span>
          {totalCount} thing{totalCount > 1 ? "s" : ""} to finish before you can submit
        </span>
      </div>

      <ul className="space-y-1.5 ml-1 mt-2 text-xs">
        {problems.map((problem) => (
          <li
            key={problem.groupKey}
            className="flex items-center justify-between gap-3 py-1 px-2.5 rounded-lg bg-white/80 hover:bg-white transition-colors"
          >
            <span className="font-medium text-[#0F172A]">{problem.label}</span>
            <button
              type="button"
              onClick={() => onFixProblem(problem)}
              className="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-md bg-[#0F172A] text-white hover:bg-[#15803D] transition-colors shrink-0 cursor-pointer"
            >
              <span>Go to it</span>
              <ArrowRight className="w-3 h-3" />
            </button>
          </li>
        ))}
      </ul>
    </div>
  );
}
