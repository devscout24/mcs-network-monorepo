/**
 * @file src/components/dashboard/inspection/step-rail.tsx
 * @description Horizontal 7-step navigation stepper matching Figma nodes 1366-137 & 1366-180.
 * Displays: 1 Details → 2 Checklist → 3 Finalisation → 4 Damp notes → 5 Damp survey → 6 Proof → 7 Sign-off.
 */

import React from "react";
import { Check } from "lucide-react";
import { cn } from "@/lib/utils";
import type { InspectionWizardStep } from "@/interface/inspection";

export interface StepDef {
  key: InspectionWizardStep;
  stepNumber: number;
  title: string;
}

export const WIZARD_STEPS: StepDef[] = [
  { key: "details", stepNumber: 1, title: "Details" },
  { key: "check", stepNumber: 2, title: "Checklist" },
  { key: "final", stepNumber: 3, title: "Finalisation" },
  { key: "dampnotes", stepNumber: 4, title: "Damp notes" },
  { key: "damp", stepNumber: 5, title: "Damp survey" },
  { key: "proof", stepNumber: 6, title: "Proof" },
  { key: "sign", stepNumber: 7, title: "Sign-off" },
];

interface StepRailProps {
  currentStep: InspectionWizardStep;
  completedSteps: Record<string, boolean>;
  onSelectStep: (step: InspectionWizardStep) => void;
  className?: string;
}

export function StepRail({
  currentStep,
  completedSteps,
  onSelectStep,
  className,
}: StepRailProps) {
  // If we're on the entry "job" landing screen or "done" screen, don't show the 7-step wizard rail
  if (currentStep === "job" || currentStep === "done") {
    return null;
  }

  return (
    <nav
      aria-label="Inspection steps"
      className={cn(
        "flex items-center gap-1.5 sm:gap-2 overflow-x-auto pb-1 scrollbar-none select-none",
        className
      )}
    >
      {WIZARD_STEPS.map((s) => {
        const isActive = currentStep === s.key;
        const isDone = Boolean(completedSteps[s.key]);

        return (
          <button
            key={s.key}
            type="button"
            onClick={() => onSelectStep(s.key)}
            aria-current={isActive ? "step" : undefined}
            className={cn(
              "inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 cursor-pointer border",
              isActive
                ? "bg-[#15803D] border-[#15803D] text-white shadow-xs"
                : isDone
                ? "bg-[#DCFCE7] border-[#86EFAC] text-[#15803D] hover:bg-[#bbf7d0]"
                : "bg-white border-[#CBD5E1] text-[#64748B] hover:text-[#0F172A] hover:border-slate-300"
            )}
          >
            <span
              className={cn(
                "w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-extrabold shrink-0",
                isActive
                  ? "bg-white/20 text-white"
                  : isDone
                  ? "text-[#15803D]"
                  : "text-[#64748B]"
              )}
            >
              {isDone && !isActive ? (
                <Check className="w-3.5 h-3.5 stroke-[3]" />
              ) : (
                s.stepNumber
              )}
            </span>
            <span className="truncate">{s.title}</span>
          </button>
        );
      })}
    </nav>
  );
}
