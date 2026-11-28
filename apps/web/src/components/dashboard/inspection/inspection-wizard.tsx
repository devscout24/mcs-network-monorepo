/**
 * @file src/components/dashboard/inspection/inspection-wizard.tsx
 * @description Central Motorhome & Caravan Digital Inspection Wizard controller.
 * Matches Figma nodes 1379-82 (Screen 01 Job Details), 1366-137 (Motorhome Flow 1), and 1366-180 (Caravan Flow 2).
 * Form layout and header structure strictly aligned with Figma designs.
 */

"use client";

import React, { useCallback } from "react";
import { useRouter } from "next/navigation";
import { FormProvider } from "react-hook-form";
import { ArrowLeft, ArrowRight, ChevronLeft, Loader2 } from "lucide-react";
import { StepRail } from "./step-rail";
import { JobStep } from "./steps/job-step";
import { DetailsStep } from "./steps/details-step";
import { ChecklistStep } from "./steps/checklist-step";
import { FinalisationStep } from "./steps/finalisation-step";
import { DampNotesStep } from "./steps/damp-notes-step";
import { DampSurveyStep } from "./steps/damp-survey-step";
import { ProofStep } from "./steps/proof-step";
import { SignoffStep } from "./steps/signoff-step";
import { SubmittedStep } from "./steps/submitted-step";
import { AutosaveProvider } from "./autosave-provider";
import { useInspectionWizardState } from "./use-inspection-wizard-state";
import type {
  InspectionFormData,
  InspectionHeaderData,
  InspectionSectionDef,
  InspectionWizardStep,
  GroupedProblem,
} from "@/interface/inspection";

export interface InspectionWizardProps {
  jobId?: string | number;
  initialHeader?: Partial<InspectionHeaderData>;
  initialFormData?: Partial<InspectionFormData>;
  initialStep?: InspectionWizardStep;
  customSections?: readonly InspectionSectionDef[];
  isSubmitted?: boolean;
  onClose?: () => void;
}

export function InspectionWizard(props: InspectionWizardProps) {
  const effectiveJobId = props.jobId || props.initialHeader?.jobReference || "demo";
  return (
    <AutosaveProvider jobId={effectiveJobId}>
      <InspectionWizardInner {...props} />
    </AutosaveProvider>
  );
}

function InspectionWizardInner({
  jobId,
  initialHeader,
  initialFormData,
  initialStep,
  customSections,
  isSubmitted = false,
  onClose,
}: InspectionWizardProps) {
  const router = useRouter();
  const {
    methods,
    formData,
    currentStep,
    setCurrentStep,
    vehicleType,
    showMissing,
    jumpSectionKey,
    jumpItemId,
    isSubmitting,
    isSavingLater,
    bypassValidation,
    header,
    rawProblems,
    groupedFailures,
    completedSteps,
    handleNextStep,
    handlePrevStep,
    handleSaveForLater,
    handleJumpToMissing,
    handleSubmit,
  } = useInspectionWizardState({
    jobId,
    initialHeader,
    initialFormData,
    initialStep,
    customSections,
    isSubmitted,
    onClose,
  });

  const isCaravan = vehicleType === "caravan";
  const serviceTitle = isCaravan ? "Caravan Service & Damp Report" : (header.serviceTitle || "Habitation check");

  const handleStepSelect = useCallback(
    (step: InspectionWizardStep) => {
      setCurrentStep(step);
      window.scrollTo({ top: 0, behavior: "smooth" });
    },
    [setCurrentStep]
  );

  const handleFixProblem = useCallback(
    (problem: GroupedProblem) => {
      handleJumpToMissing(problem.step, problem.sectionKey, problem.targetField);
    },
    [handleJumpToMissing]
  );

  const handleRestartDemo = useCallback(() => {
    setCurrentStep("job");
    window.scrollTo({ top: 0, behavior: "smooth" });
  }, [setCurrentStep]);

  const nextButtonLabel = (() => {
    switch (currentStep) {
      case "job":
        return "Start inspection";
      case "details":
        return "Next: Sheet 1 checklist";
      case "check":
        return "Next: Sheet 2 finalisation";
      case "final":
        return "Next: Sheet 3 damp notes";
      case "dampnotes":
        return "Next: Sheet 4 damp survey";
      case "damp":
        return "Next: Job proof";
      case "proof":
        return "Next: Sign-off";
      case "sign":
        return "Submit inspection";
      default:
        return "Next step";
    }
  })();

  return (
    <FormProvider {...methods}>
      <div className="w-full max-w-[1200px] mx-auto space-y-4 font-sans text-[#0F172A] pb-16">
        {/* Top Back Navigation Bar matching Figma */}
        <div className="flex items-center gap-3">
          <button
            type="button"
            onClick={() => {
              if (currentStep !== "job" && currentStep !== "done") {
                handlePrevStep();
              } else if (onClose) {
                onClose();
              } else {
                router.push(`/dashboard/jobs/${jobId || ""}`);
              }
            }}
            className="w-8 h-8 rounded-full border border-[#CBD5E1] bg-white flex items-center justify-center text-[#334155] hover:bg-slate-50 transition-colors shadow-2xs cursor-pointer"
            aria-label="Back"
          >
            <ChevronLeft className="w-4 h-4" />
          </button>
          <span className="text-xs sm:text-sm text-[#475569] font-medium select-none">
            My Jobs / {serviceTitle}
          </span>
        </div>

        {/* Top Header Card matching Figma (Green border, no switcher, no MCS square) */}
        <div className="p-4 sm:p-5 rounded-xl bg-white border border-[#22C55E] shadow-2xs flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="text-base sm:text-lg font-bold text-[#0F172A] leading-tight">
              {serviceTitle}: {header.makeModel}
            </h1>
            <p className="text-xs text-[#64748B] mt-0.5">
              {header.customerName}{header.appointmentDate ? ` · ${header.appointmentDate}` : ""} · {header.jobReference}
            </p>
          </div>

          <div className="flex items-center gap-2.5 flex-wrap">
            {bypassValidation && (
              <span className="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-300">
                Testing Mode: Validation Bypassed
              </span>
            )}

            <span
              className={`px-3.5 py-1 rounded-full text-xs font-semibold select-none ${
                currentStep === "done"
                  ? "bg-[#DCFCE7] text-[#15803D]"
                  : "bg-[#FEF3C7] text-[#92400E]"
              }`}
            >
              {currentStep === "done" ? "Completed" : "In Progress"}
            </span>

            {currentStep !== "done" && (
              <button
                type="button"
                onClick={handleSaveForLater}
                disabled={isSavingLater}
                className="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-medium text-[#334155] transition-colors cursor-pointer disabled:opacity-60"
              >
                {isSavingLater && (
                  <Loader2 className="w-3.5 h-3.5 animate-spin text-[#15803D]" />
                )}
                <span>{isSavingLater ? "Saving..." : "Save for later"}</span>
              </button>
            )}
          </div>
        </div>

        {/* 7-Step Horizontal Stepper Bar matching Figma (Visible during wizard steps 02–08) */}
        {currentStep !== "job" && currentStep !== "done" && (
          <div className="py-1">
            <StepRail
              currentStep={currentStep}
              completedSteps={completedSteps}
              onSelectStep={handleStepSelect}
            />
          </div>
        )}

        {/* Vehicle Overview Strip (Visible from Step 03 Checklist onwards matching Figma) */}
        {currentStep !== "job" && currentStep !== "details" && currentStep !== "done" && (
          <div className="flex flex-wrap items-center gap-x-6 gap-y-1.5 text-xs text-[#64748B] py-0.5 px-0.5">
            <span>
              <strong className="text-[#0F172A] font-semibold">Customer:</strong> {header.customerName}
            </span>
            <span>
              <strong className="text-[#0F172A] font-semibold">Make and model:</strong> {header.makeModel}
            </span>
            <span>
              <strong className="text-[#0F172A] font-semibold">VIN:</strong>{" "}
              {formData.vin?.trim() ? formData.vin : header.vin}
            </span>
            <span>
              <strong className="text-[#0F172A] font-semibold">Job:</strong> {header.jobReference}{header.appointmentDate ? ` / ${header.appointmentDate.split(",")[0]}` : ""}
            </span>
          </div>
        )}

        {/* Main Content Container matching Figma modular layouts */}
        <main className="space-y-4">
          {currentStep === "job" && (
            <JobStep
              header={header}
              isCaravan={isCaravan}
              onStartInspection={() => handleStepSelect("details")}
            />
          )}

          {currentStep === "details" && (
            <DetailsStep
              header={header}
              onNextStep={() => handleStepSelect("check")}
              onPrevStep={() => handleStepSelect("job")}
            />
          )}

          {currentStep === "check" && (
            <ChecklistStep
              jobId={jobId}
              customSections={customSections}
              initialSectionKey={jumpSectionKey}
              highlightItemId={jumpItemId}
              onNextStep={() => handleStepSelect("final")}
              onPrevStep={() => handleStepSelect("details")}
            />
          )}

          {currentStep === "final" && <FinalisationStep />}

          {currentStep === "dampnotes" && <DampNotesStep />}

          {currentStep === "damp" && <DampSurveyStep jobId={jobId} vehicleType={vehicleType} />}

          {currentStep === "proof" && <ProofStep jobId={jobId} />}

          {currentStep === "sign" && (
            <SignoffStep
              jobId={jobId}
              header={header}
              problems={groupedFailures}
              totalProblemsCount={rawProblems.length}
              showMissing={showMissing}
              isSubmitting={isSubmitting}
              onFixProblem={handleFixProblem}
              onSubmitInspection={handleSubmit}
            />
          )}

          {currentStep === "done" && (
            <SubmittedStep
              jobId={jobId}
              header={header}
              onRestartDemo={handleRestartDemo}
            />
          )}

          {/* Bottom Footer Controls (For steps 4, 5, 6, 7 where step itself doesn't contain footer) */}
          {currentStep !== "job" &&
            currentStep !== "details" &&
            currentStep !== "check" &&
            currentStep !== "done" && (
              <footer className="mt-8 pt-5 border-t border-[#E2E8F0] flex items-center justify-between gap-3 flex-wrap">
                <button
                  type="button"
                  onClick={handlePrevStep}
                  className="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-medium text-[#334155] transition-colors min-h-[40px] cursor-pointer shadow-2xs"
                >
                  <ArrowLeft className="w-3.5 h-3.5" />
                  <span>Back</span>
                </button>

                {currentStep !== "sign" && (
                  <button
                    type="button"
                    onClick={handleNextStep}
                    className="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#15803D] hover:bg-[#166534] text-white text-xs font-semibold shadow-xs transition-all min-h-[40px] cursor-pointer"
                  >
                    <span>{nextButtonLabel}</span>
                    <ArrowRight className="w-3.5 h-3.5" />
                  </button>
                )}
              </footer>
            )}
        </main>
      </div>
    </FormProvider>
  );
}
