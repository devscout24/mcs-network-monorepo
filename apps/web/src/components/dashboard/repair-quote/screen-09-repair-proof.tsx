/**
 * @file src/components/dashboard/repair-quote/screen-09-repair-proof.tsx
 * @description Screen 09: Certified Engineer uploads repair proof and submits for MCS sign-off matching Figma Flow 3 node 1366-202.
 */

"use client";

import React, { useState } from "react";
import {
  Video,
  Camera,
  CheckCircle2,
  Upload,
  Trash2,
  ShieldCheck,
  Send,
  AlertCircle,
  FileCheck,
} from "lucide-react";
import {
  calculateRepairTotals,
  formatGbp,
  REPAIR_RULES,
} from "@/lib/repair-quote/calculations";
import type { RepairQuoteFullState } from "@/interface/repair-quote";

interface Screen09Props {
  state: RepairQuoteFullState;
  onSubmitForMcsCheck: (data: {
    videoUploaded: boolean;
    videoFileName?: string;
    photosCount: number;
    customerConfirmed: boolean;
    notes: string;
  }) => void;
  onRestartDemo: () => void;
}

export function Screen09RepairProof({
  state,
  onSubmitForMcsCheck,
  onRestartDemo,
}: Screen09Props) {
  const [hasVideo, setHasVideo] = useState(state.proof.videoUploaded);
  const [videoName, setVideoName] = useState(
    state.proof.videoFileName || "repair-water-pump-flow-test.mp4"
  );
  const [photoCount, setPhotoCount] = useState(state.proof.photosCount || 3);
  const [custConfirmed, setCustConfirmed] = useState(
    state.proof.customerConfirmed ?? true
  );
  const [notes, setNotes] = useState(state.proof.notes || "");
  const [isSubmitted, setIsSubmitted] = useState(state.proof.submittedAt ? true : false);

  const totals = calculateRepairTotals(state.parts, state.delivery, state.labour);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!hasVideo && photoCount === 0) return;
    setIsSubmitted(true);
    onSubmitForMcsCheck({
      videoUploaded: hasVideo,
      videoFileName: videoName,
      photosCount: photoCount,
      customerConfirmed: custConfirmed,
      notes,
    });
  };

  const handleToggleVideo = () => {
    if (hasVideo) {
      setHasVideo(false);
      setVideoName("");
    } else {
      setHasVideo(true);
      setVideoName("whale-pump-replaced-leak-test.mp4");
    }
  };

  return (
    <div className="w-full space-y-6">
      {/* Header bar */}
      <div className="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E2E8F0]">
        <div>
          <h1 className="text-xl sm:text-2xl font-extrabold text-[#0F172A] tracking-tight">
            Repair done: {state.vehicleName}
          </h1>
          <p className="text-xs text-[#64748B] mt-0.5">
            Job {state.jobReference} · {state.vehicleName} · {state.customerName}
          </p>
        </div>

        <span
          className={`text-xs font-extrabold px-3 py-1 rounded-full border ${
            isSubmitted
              ? "bg-[#DCFCE7] border-[#86EFAC] text-[#15803D]"
              : "bg-[#FEF3C7] border-[#FCD34D] text-[#92400E]"
          }`}
        >
          {isSubmitted ? "Submitted for MCS Check" : "Ready for Completion Proof"}
        </span>
      </div>

      {isSubmitted ? (
        /* Submission Success Confirmation */
        <div className="p-8 rounded-2xl bg-white border border-[#E2E8F0] shadow-sm text-center max-w-2xl mx-auto space-y-5">
          <div className="w-14 h-14 rounded-full bg-[#DCFCE7] border border-[#86EFAC] text-[#15803D] flex items-center justify-center mx-auto">
            <CheckCircle2 className="w-7 h-7" />
          </div>

          <div>
            <h2 className="text-2xl font-extrabold text-[#0F172A]">
              Repair submitted for MCS sign-off!
            </h2>
            <p className="text-sm text-[#64748B] mt-1 max-w-md mx-auto leading-relaxed">
              Proof of work video and inspection photos have been uploaded to the central portal. A senior MCS quality engineer will review and release your funds.
            </p>
          </div>

          <div className="p-5 rounded-xl bg-[#F0FDF4] border border-[#86EFAC] max-w-md mx-auto text-center space-y-1">
            <span className="text-xs font-bold uppercase tracking-wider text-[#15803D]">
              Job Pot Balance Credited
            </span>
            <span className="text-3xl font-extrabold text-[#15803D] block">
              {formatGbp(totals.engineerTotalEarnings)}
            </span>
            <span className="text-xs text-[#166534]">
              Available for bank withdrawal upon MCS approval.
            </span>
          </div>

          <div className="pt-4 flex justify-center gap-3">
            <button
              type="button"
              onClick={onRestartDemo}
              className="px-6 h-11 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-extrabold text-xs transition-colors cursor-pointer"
            >
              Start New Quote
            </button>
          </div>
        </div>
      ) : (
        /* Proof Form */
        <form onSubmit={handleSubmit} className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
          {/* Left Column: Proof Uploads (7 cols) */}
          <div className="lg:col-span-7 space-y-5">
            {/* Video Proof */}
            <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-3">
              <div className="flex items-center justify-between">
                <div>
                  <h2 className="text-base font-extrabold text-[#0F172A] flex items-center gap-2">
                    <Video className="w-4 h-4 text-[#15803D]" />
                    <span>Video of the finished repair</span>
                  </h2>
                  <p className="text-xs text-[#64748B] mt-0.5">
                    Continuous video showing operation of replaced part (e.g. running water taps with no leak).
                  </p>
                </div>
              </div>

              {hasVideo ? (
                <div className="p-4 rounded-xl bg-[#F0FDF4] border border-[#86EFAC] flex items-center justify-between">
                  <div className="flex items-center gap-3">
                    <div className="w-9 h-9 rounded-lg bg-[#DCFCE7] text-[#15803D] flex items-center justify-center shrink-0">
                      <FileCheck className="w-5 h-5" />
                    </div>
                    <div>
                      <span className="text-xs font-bold text-[#0F172A] block">
                        {videoName}
                      </span>
                      <span className="text-[11px] text-[#15803D] font-semibold">
                        Ready for upload (18.4 MB)
                      </span>
                    </div>
                  </div>

                  <button
                    type="button"
                    onClick={handleToggleVideo}
                    className="px-3 py-1.5 rounded-lg border border-[#CBD5E1] bg-white hover:bg-red-50 hover:text-red-600 text-xs font-bold text-[#64748B] transition-colors cursor-pointer"
                  >
                    Remove
                  </button>
                </div>
              ) : (
                <div className="p-6 rounded-xl border-2 border-dashed border-[#CBD5E1] bg-[#F8FAFC] text-center space-y-2">
                  <Upload className="w-6 h-6 text-[#94A3B8] mx-auto" />
                  <p className="text-xs font-bold text-[#0F172A]">
                    Upload operation video (MP4 or MOV)
                  </p>
                  <p className="text-[11px] text-[#64748B]">
                    Max file size: 50MB. Video must clearly show repaired component operating.
                  </p>
                  <button
                    type="button"
                    onClick={handleToggleVideo}
                    className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#15803D] text-white text-xs font-bold hover:bg-[#166534] transition-colors cursor-pointer mt-2"
                  >
                    <span>Choose video file</span>
                  </button>
                </div>
              )}
            </div>

            {/* Photo Proof */}
            <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-3">
              <div>
                <h2 className="text-base font-extrabold text-[#0F172A] flex items-center gap-2">
                  <Camera className="w-4 h-4 text-[#15803D]" />
                  <span>Inspection Photos</span>
                </h2>
                <p className="text-xs text-[#64748B] mt-0.5">
                  Clear photos of installed component and work area.
                </p>
              </div>

              <div className="flex items-center justify-between p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                <div className="flex items-center gap-2.5">
                  <span className="text-xs font-extrabold text-[#0F172A]">
                    {photoCount} photo{photoCount !== 1 ? "s" : ""} added
                  </span>
                  <span className="text-[11px] text-[#15803D] font-bold bg-[#DCFCE7] px-2 py-0.5 rounded-md">
                    Minimum requirement met
                  </span>
                </div>

                <div className="flex items-center gap-2">
                  <button
                    type="button"
                    onClick={() => setPhotoCount((prev) => prev + 1)}
                    className="px-3 py-1.5 rounded-lg border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-bold text-[#0F172A] transition-colors cursor-pointer"
                  >
                    + Add photo
                  </button>
                  {photoCount > 0 && (
                    <button
                      type="button"
                      onClick={() => setPhotoCount(0)}
                      className="px-2.5 py-1.5 rounded-lg text-xs text-[#94A3B8] hover:text-red-600 transition-colors"
                      title="Clear photos"
                    >
                      Clear
                    </button>
                  )}
                </div>
              </div>
            </div>

            {/* Customer Hand-over Confirmation */}
            <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
              <label className="flex items-center gap-2.5 cursor-pointer select-none">
                <input
                  type="checkbox"
                  checked={custConfirmed}
                  onChange={(e) => setCustConfirmed(e.target.checked)}
                  className="w-4 h-4 rounded text-[#15803D] accent-[#15803D] cursor-pointer"
                />
                <span className="text-xs font-bold text-[#0F172A]">
                  The customer confirms the repair work is completed and satisfactory
                </span>
              </label>

              <div className="space-y-1.5">
                <label className="block text-xs font-bold text-[#0F172A]">
                  Engineer completion notes
                </label>
                <textarea
                  value={notes}
                  onChange={(e) => setNotes(e.target.value)}
                  rows={2}
                  placeholder="e.g. Pump replaced and tested for 5 minutes under full load. Zero leak observed."
                  className="w-full p-3 rounded-xl border border-[#CBD5E1] bg-white text-xs text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
                />
              </div>
            </div>
          </div>

          {/* Right Column: Earnings Summary & Submit (5 cols) */}
          <div className="lg:col-span-5 space-y-5 lg:sticky lg:top-4">
            {/* Big Green Earnings Pot Card */}
            <div className="p-6 rounded-2xl bg-[#F0FDF4] border border-[#86EFAC] shadow-xs space-y-3">
              <span className="block text-xs font-bold uppercase tracking-wider text-[#15803D]">
                Your earnings on this job
              </span>

              <span className="text-3xl font-extrabold text-[#15803D] block">
                {formatGbp(totals.engineerTotalEarnings)}
              </span>

              <p className="text-xs text-[#166534] leading-relaxed">
                Will be released to your available balance immediately upon MCS Quality Team sign-off.
              </p>
            </div>

            {/* Verification checklist card */}
            <div className="p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-3 text-xs">
              <span className="font-extrabold text-[#0F172A] block">
                Checklist before submission:
              </span>
              <div className="space-y-2">
                <div className="flex items-center gap-2 text-[#64748B]">
                  <CheckCircle2
                    className={`w-4 h-4 ${
                      hasVideo ? "text-[#15803D]" : "text-slate-300"
                    }`}
                  />
                  <span className={hasVideo ? "font-bold text-[#0F172A]" : ""}>
                    Operation video uploaded
                  </span>
                </div>
                <div className="flex items-center gap-2 text-[#64748B]">
                  <CheckCircle2
                    className={`w-4 h-4 ${
                      photoCount > 0 ? "text-[#15803D]" : "text-slate-300"
                    }`}
                  />
                  <span className={photoCount > 0 ? "font-bold text-[#0F172A]" : ""}>
                    Proof photos captured ({photoCount})
                  </span>
                </div>
                <div className="flex items-center gap-2 text-[#64748B]">
                  <CheckCircle2
                    className={`w-4 h-4 ${
                      custConfirmed ? "text-[#15803D]" : "text-slate-300"
                    }`}
                  />
                  <span className={custConfirmed ? "font-bold text-[#0F172A]" : ""}>
                    Customer on-site sign-off
                  </span>
                </div>
              </div>
            </div>

            <button
              type="submit"
              disabled={(!hasVideo && photoCount === 0) || !custConfirmed}
              className="w-full h-12 rounded-xl bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] text-white font-extrabold text-sm shadow-xs transition-colors flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
            >
              <Send className="w-4 h-4" />
              <span>Submit for MCS check & completion</span>
            </button>
            <p className="text-[11px] text-[#64748B] text-center">
              Requires either video or photos and customer confirmation.
            </p>
          </div>
        </form>
      )}
    </div>
  );
}
