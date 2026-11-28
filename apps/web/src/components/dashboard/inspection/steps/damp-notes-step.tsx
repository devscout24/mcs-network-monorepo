/**
 * @file src/components/dashboard/inspection/steps/damp-notes-step.tsx
 * @description Screen 11: Damp report notes (Sheet 3 of 4) matching Figma node 1366-137.
 * Includes AWS guidance notes, engineer comments & recommendations, and AWS damp please-note notice.
 */

import React from "react";
import { useFormContext } from "react-hook-form";
import { DAMP_BANDS, DAMP_PLEASE_NOTE } from "@/constants/inspection";
import { useAutosave } from "../autosave-provider";
import type { InspectionFormData } from "@/interface/inspection";

export function DampNotesStep() {
  const { register } = useFormContext<InspectionFormData>();
  const autosave = useAutosave();

  return (
    <div className="space-y-6 animate-in fade-in duration-200">
      <div>
        <h2 className="text-xl sm:text-2xl font-extrabold text-[#0F172A]">
          Damp report notes
        </h2>
        <p className="text-xs sm:text-sm text-[#64748B] mt-1">
          Sheet 3 of 4: AWS moisture band guidance, engineer observations and recommendations.
        </p>
      </div>

      {/* 1. Guidance Notes Panel */}
      <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-3">
        <h3 className="text-base font-extrabold text-[#0F172A]">
          AWS Guidance Notes & Moisture Level Bands
        </h3>
        <p className="text-xs text-[#64748B] mb-3">
          Classification of electronic pin meter moisture percentage readings:
        </p>

        <div className="space-y-2.5">
          {DAMP_BANDS.map((band) => (
            <div
              key={band.key}
              className="flex items-start gap-3 p-3 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC]"
            >
              <span
                className="w-4 h-4 rounded-md shrink-0 mt-0.5 shadow-xs border border-black/10"
                style={{ backgroundColor: band.colorHex }}
                aria-hidden="true"
              />
              <div className="text-xs text-[#0F172A] leading-relaxed">
                <strong className="font-bold text-[#0F172A]">{band.range}:</strong>{" "}
                <span className="text-[#64748B]">{band.guidance}</span>
              </div>
            </div>
          ))}
        </div>
      </div>

      {/* 2. Comments and Recommendations */}
      <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-2">
        <label className="block text-base font-extrabold text-[#0F172A]">
          Comments and recommendations
        </label>
        <p className="text-xs text-[#64748B]">
          Add any context, specific high-moisture locations, or recommended rectification for the vehicle owner.
        </p>
        <textarea
          rows={5}
          {...register("dampComments", {
            onChange: (e) => {
              autosave.saveNow({ damp_comments: e.target.value });
            },
          })}
          placeholder="e.g. Minor surface damp detected near offside rear roof locker (18%), recommend inspection recheck in 3 months. All other readings within normal 0-15% dry range."
          className="w-full p-3.5 rounded-xl border border-[#CBD5E1] bg-white text-sm text-[#0F172A] leading-relaxed placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#15803D]"
        />
      </div>

      {/* 3. Please Note Notice */}
      <div className="p-5 sm:p-6 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0]">
        <strong className="text-xs font-bold text-[#0F172A] block uppercase tracking-wider mb-1.5">
          Please Note
        </strong>
        <p className="text-xs text-[#64748B] leading-relaxed">
          {DAMP_PLEASE_NOTE}
        </p>
      </div>
    </div>
  );
}
