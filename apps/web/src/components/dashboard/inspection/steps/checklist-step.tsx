/**
 * @file src/components/dashboard/inspection/steps/checklist-step.tsx
 * @description Screen 03–09: 7-section digital checklist matching Figma nodes 1366-137 & 1366-180.
 * Features left vertical SECTIONS navigation sidebar, P/F/N/R segmented controls,
 * inline fault expansion with photo evidence, and fire safety dates with Next Section / Next: Finalisation flow.
 */

import React, { useState } from "react";
import { useFormContext } from "react-hook-form";
import { Check, ArrowRight, ArrowLeft } from "lucide-react";
import { toast } from "sonner";
import {
  MOTORHOME_SECTIONS,
  CARAVAN_SECTIONS,
  DISCLAIMER_FIRE_SAFETY,
} from "@/constants/inspection";
import { ChecklistLine } from "../checklist-line";
import { FireSafetyDates } from "../fire-safety-dates";
import { useAutosave } from "../autosave-provider";
import { inspectionService } from "@/lib/api/services/inspection.service";
import type {
  InspectionFormData,
  InspectionSectionDef,
  ChecklistResponseStatus,
} from "@/interface/inspection";
import { cn } from "@/lib/utils";

interface ChecklistStepProps {
  jobId?: string | number;
  customSections?: readonly InspectionSectionDef[];
  initialSectionKey?: string;
  highlightItemId?: string;
  onNextStep?: () => void;
  onPrevStep?: () => void;
}

export function ChecklistStep({
  jobId,
  customSections,
  initialSectionKey,
  highlightItemId,
  onNextStep,
  onPrevStep,
}: ChecklistStepProps) {
  const { watch, setValue } = useFormContext<InspectionFormData>();
  const autosave = useAutosave();

  const vehicleType = watch("vehicleType") || "motorhome";
  const defaultSections = vehicleType === "caravan" ? CARAVAN_SECTIONS : MOTORHOME_SECTIONS;
  const sections = customSections && customSections.length > 0 ? customSections : defaultSections;

  const [activeSectionIndex, setActiveSectionIndex] = useState(() => {
    if (initialSectionKey) {
      const idx = sections.findIndex((s) => s.key === initialSectionKey);
      return idx >= 0 ? idx : 0;
    }
    return 0;
  });

  const [uploadingItemIds, setUploadingItemIds] = useState<Record<string, boolean>>({});

  const checklistResponses = watch("checklistResponses") || {};
  const checklistNotes = watch("checklistNotes") || {};
  const checklistPhotos = watch("checklistPhotos") || {};
  const safetyDates = watch("safetyDates") || { smoke: "", co: "", ext: "" };

  const currentSection = sections[Math.min(activeSectionIndex, sections.length - 1)];
  const isLastSection = activeSectionIndex === sections.length - 1;

  // Calculate completed count for a section
  const getSectionCompletedCount = (secIndex: number) => {
    const sec = sections[secIndex];
    if (!sec) return 0;
    return sec.items.filter((item) => {
      const resp = checklistResponses[String(item.id)];
      if (item.responseType === "yes_no") {
        return resp === "yes" || resp === "no";
      }
      return resp === "pass" || resp === "fail" || resp === "na" || resp === "rectified";
    }).length;
  };

  const handleSetResponse = (itemId: string | number, status: ChecklistResponseStatus) => {
    const key = String(itemId);
    setValue(`checklistResponses.${key}`, status, { shouldValidate: true, shouldDirty: true });

    // Enqueue autosave
    const numId = Number(itemId);
    autosave.enqueueChecklistSave([
      {
        inspection_item_id: Number.isInteger(numId) ? numId : undefined,
        status,
        notes: checklistNotes[key] || "",
      },
    ]);
  };

  const handleChangeNote = (itemId: string | number, note: string) => {
    const key = String(itemId);
    setValue(`checklistNotes.${key}`, note, { shouldDirty: true });

    const numId = Number(itemId);
    autosave.enqueueChecklistSave([
      {
        inspection_item_id: Number.isInteger(numId) ? numId : undefined,
        status: checklistResponses[key] || "pending",
        notes: note,
      },
    ]);
  };

  const handleUploadPhoto = async (itemId: string | number, file: File) => {
    const key = String(itemId);
    setUploadingItemIds((prev) => ({ ...prev, [key]: true }));

    const isMock = !jobId || String(jobId).startsWith("job-") || String(jobId) === "demo";

    if (isMock) {
      // Local preview URL
      const previewUrl = URL.createObjectURL(file);
      setValue(`checklistPhotos.${key}`, previewUrl, { shouldDirty: true });
      setUploadingItemIds((prev) => ({ ...prev, [key]: false }));
      toast.success("Photo attached to fault line.");
      return;
    }

    try {
      const res = await inspectionService.uploadItemPhoto(jobId, itemId, file);
      setValue(`checklistPhotos.${key}`, res.photo_url, { shouldDirty: true });
      toast.success("Fault proof photo uploaded to inspection report.");
    } catch {
      toast.error("Failed to upload photo proof. Please try again.");
    } finally {
      setUploadingItemIds((prev) => ({ ...prev, [key]: false }));
    }
  };

  const handleRemovePhoto = (itemId: string | number) => {
    const key = String(itemId);
    setValue(`checklistPhotos.${key}`, "", { shouldDirty: true });
  };

  const handleNextSectionClick = () => {
    if (isLastSection) {
      if (onNextStep) onNextStep();
    } else {
      setActiveSectionIndex((prev) => Math.min(prev + 1, sections.length - 1));
      window.scrollTo({ top: 120, behavior: "smooth" });
    }
  };

  return (
    <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start animate-in fade-in duration-200">
      {/* Left Column: SECTIONS vertical list matching Figma */}
      <div className="lg:col-span-3 space-y-2">
        <span className="text-[11px] font-black uppercase tracking-wider text-[#64748B] block px-1">
          SECTIONS
        </span>
        <div className="flex lg:flex-col gap-1.5 overflow-x-auto pb-1 lg:pb-0 scrollbar-none">
          {sections.map((sec, idx) => {
            const isActive = idx === activeSectionIndex;
            const completedCount = getSectionCompletedCount(idx);
            const totalCount = sec.items.length;
            const isAllDone = completedCount === totalCount;

            return (
              <button
                key={sec.key}
                type="button"
                onClick={() => setActiveSectionIndex(idx)}
                className={cn(
                  "flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all text-left w-full shrink-0 border cursor-pointer",
                  isActive
                    ? "bg-[#0F172A] border-[#0F172A] text-white shadow-xs"
                    : "bg-white border-[#E2E8F0] text-[#64748B] hover:bg-slate-50 hover:text-[#0F172A]"
                )}
              >
                <div className="flex items-center gap-2 truncate">
                  {isAllDone && !isActive && (
                    <Check className="w-3.5 h-3.5 text-[#15803D] stroke-[3] shrink-0" />
                  )}
                  <span className="truncate">{sec.name}</span>
                </div>
                <span
                  className={cn(
                    "text-[10px] font-bold px-1.5 py-0.5 rounded-md shrink-0 tabular-nums",
                    isActive
                      ? "bg-white/20 text-white"
                      : isAllDone
                      ? "bg-[#DCFCE7] text-[#15803D]"
                      : "bg-[#F1F5F9] text-[#64748B]"
                  )}
                >
                  {completedCount}/{totalCount}
                </span>
              </button>
            );
          })}
        </div>
      </div>

      {/* Right Column: Active section content */}
      <div className="lg:col-span-9 space-y-4">
        {/* Section Header Bar */}
        <div className="flex items-center justify-between flex-wrap gap-3 pb-3 border-b border-[#E2E8F0]">
          <div>
            <h2 className="text-xl font-extrabold text-[#0F172A]">
              {currentSection.name}
            </h2>
            <p className="text-xs text-[#64748B] mt-0.5">
              {getSectionCompletedCount(activeSectionIndex)} of {currentSection.items.length} items checked
            </p>
          </div>
        </div>

        {/* Checklist Lines Container */}
        <div className="divide-y divide-[#E2E8F0] rounded-2xl bg-white border border-[#E2E8F0] shadow-xs px-4 sm:px-6">
          {currentSection.items.map((item) => {
            const key = String(item.id);
            const resp = checklistResponses[key] || "pending";
            const note = checklistNotes[key] || "";
            const photoUrl = checklistPhotos[key] || null;
            const isHighlighted = highlightItemId === key || highlightItemId === item.label;

            return (
              <ChecklistLine
                key={key}
                item={item}
                status={resp}
                note={note}
                photoUrl={photoUrl}
                isHighlighted={isHighlighted}
                isUploadingPhoto={Boolean(uploadingItemIds[key])}
                onSetStatus={(status) => handleSetResponse(item.id, status)}
                onChangeNote={(newNote) => handleChangeNote(item.id, newNote)}
                onUploadPhoto={(file) => handleUploadPhoto(item.id, file)}
                onRemovePhoto={() => handleRemovePhoto(item.id)}
              />
            );
          })}
        </div>

        {/* Special Fire Safety Expiry Dates & Disclaimer (Fire Section closing) */}
        {currentSection.key === "fire" && (
          <FireSafetyDates
            dates={safetyDates}
            disclaimer={DISCLAIMER_FIRE_SAFETY}
            onChangeDate={(dateKey, val) => {
              setValue(`safetyDates.${dateKey}`, val, { shouldValidate: true, shouldDirty: true });
              autosave.saveNow({ safety_dates: { ...safetyDates, [dateKey]: val } });
            }}
            onToggleNA={(dateKey) => {
              const currentVal = safetyDates[dateKey];
              const newVal = currentVal === "N/A" ? "" : "N/A";
              setValue(`safetyDates.${dateKey}`, newVal, { shouldValidate: true, shouldDirty: true });
              autosave.saveNow({ safety_dates: { ...safetyDates, [dateKey]: newVal } });
            }}
          />
        )}

        {/* Section Navigation Footer matching Figma */}
        <div className="pt-4 flex items-center justify-between gap-3 border-t border-[#E2E8F0]">
          {onPrevStep ? (
            <button
              type="button"
              onClick={onPrevStep}
              className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-bold text-[#0F172A] transition-colors min-h-[42px] cursor-pointer"
            >
              <ArrowLeft className="w-3.5 h-3.5" />
              <span>Back</span>
            </button>
          ) : (
            <span />
          )}

          <button
            type="button"
            onClick={handleNextSectionClick}
            className={cn(
              "inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold shadow-xs transition-all min-h-[42px] cursor-pointer",
              isLastSection
                ? "bg-[#15803D] hover:bg-[#166534] text-white font-extrabold"
                : "bg-[#0F172A] hover:bg-[#1E293B] text-white"
            )}
          >
            <span>{isLastSection ? "Next: Finalisation" : "Next section"}</span>
            <ArrowRight className="w-3.5 h-3.5" />
          </button>
        </div>
      </div>
    </div>
  );
}
