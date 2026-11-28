/**
 * @file src/app/dashboard/jobs/[id]/repair-proof/page.tsx
 * @description Dedicated route for Figma Frame R3 Repair done (engineer) [Step 29 in story].
 * Video upload, proof photos, customer completion confirmation, and submission for MCS check.
 */

"use client";

import React, { useState, useEffect, use } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  ArrowLeft,
  Video,
  Camera,
  CheckSquare,
  Square,
  UploadCloud,
  FileCheck,
  ShieldCheck,
  Loader2,
  DollarSign,
  Send,
} from "lucide-react";
import { toast } from "sonner";
import { DashboardShell } from "@/components/dashboard/dashboard-shell";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import { MOCK_ENGINEER_PROFILE } from "@/constants/dashboard";
import { repairQuoteService } from "@/lib/api/services/repair-quote.service";

interface RepairProofPageProps {
  params: Promise<{ id: string }>;
}

export default function RepairProofPage({ params }: RepairProofPageProps) {
  const router = useRouter();
  const resolvedParams = use(params);
  const jobId = resolvedParams.id;
  const { profile: authProfile } = useEngineerAuth();
  const currentProfile = authProfile || MOCK_ENGINEER_PROFILE;

  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [customerName, setCustomerName] = useState("Customer");
  const [vehicleTitle, setVehicleTitle] = useState("Swift Bolero 684");
  const [quoteRef, setQuoteRef] = useState("Q-1");
  const [earnings, setEarnings] = useState(156.20);

  // Form State
  const [videoFile, setVideoFile] = useState<File | null>(null);
  const [videoUrl, setVideoUrl] = useState<string>("");
  const [photos, setPhotos] = useState<string[]>([]);
  const [photoFiles, setPhotoFiles] = useState<File[]>([]);
  const [customerConfirmed, setCustomerConfirmed] = useState<boolean>(false);
  const [engineerNotes, setEngineerNotes] = useState<string>("");

  useEffect(() => {
    let mounted = true;
    async function loadJob() {
      try {
        const data = await repairQuoteService.getJobRepairQuote(jobId);
        if (!mounted) return;
        setCustomerName(data.customer?.name || "Customer");
        if (data.vehicle) {
          setVehicleTitle(`${data.vehicle.make || ""} ${data.vehicle.model || ""}`.trim() || "Leisure Vehicle");
        }
        if (data.latest_quote) {
          setQuoteRef(data.latest_quote.quote_reference);
          setEarnings(Number(data.latest_quote.engineer_earnings || 156.20));
        }
      } catch (err) {
        console.warn("Could not load job:", err);
      } finally {
        if (mounted) setIsLoading(false);
      }
    }

    loadJob();
    return () => {
      mounted = false;
    };
  }, [jobId]);

  const handleSubmitProof = async () => {
    if (!customerConfirmed) {
      toast.error("Please tick the box confirming the customer confirmed work is finished.");
      return;
    }

    try {
      setIsSubmitting(true);
      await repairQuoteService.submitProof(jobId, {
        customer_confirmed: customerConfirmed,
        engineer_notes: engineerNotes,
        video_file: videoFile || undefined,
        video_url: videoUrl || undefined,
        photos,
        photo_files: photoFiles,
      });

      toast.success("Repair evidence submitted! A senior MCS engineer will review and sign off.");
      router.push(`/dashboard/jobs/${jobId}`);
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to submit repair proof";
      toast.error(msg);
    } finally {
      setIsSubmitting(false);
    }
  };

  if (isLoading) {
    return (
      <DashboardShell title="Repair done" profile={currentProfile} activeRoute="/dashboard/jobs">
        <div className="py-20 flex flex-col items-center justify-center gap-3">
          <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e]" />
          <p className="text-xs font-semibold uppercase tracking-wider text-slate-400">Loading repair details...</p>
        </div>
      </DashboardShell>
    );
  }

  return (
    <DashboardShell
      title={`Repair quote: ${vehicleTitle}`}
      profile={currentProfile}
      activeRoute="/dashboard/jobs"
    >
      <div className="max-w-3xl space-y-6">
        {/* Breadcrumb & Header matching Figma Frame R3 (node-id=1533-10228) */}
        <div>
          <div className="flex items-center gap-2 text-xs font-medium text-[#64748B] mb-2">
            <Link href="/dashboard/jobs" className="hover:text-[#0F172A]">
              My Jobs
            </Link>
            <span>/</span>
            <span>Repair quote</span>
          </div>
          <div className="flex items-center justify-between pb-3 border-b border-[#E2E8F0]">
            <div>
              <h1 className="text-xl sm:text-2xl font-black text-[#0F172A]">
                Repair quote: {vehicleTitle}
              </h1>
              <p className="text-xs text-[#64748B] mt-1">
                {customerName} • Job #{jobId} • Quote {quoteRef}
              </p>
            </div>
            <span className="px-3.5 py-1 rounded-full text-xs font-bold bg-[#F1F5F9] text-[#0F172A] border border-[#CBD5E1]">
              Scheduled
            </span>
          </div>
        </div>

        {/* Title and Instruction Card matching Figma Frame R3 */}
        <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs">
          <h2 className="text-lg font-bold text-[#0F172A]">
            Repair done
          </h2>
          <p className="text-xs sm:text-sm text-[#64748B] mt-1 leading-relaxed">
            Upload proof of the finished repair. MCS checks it before the job closes.
          </p>
        </div>

        {/* Video Upload Section */}
        <div className="p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
          <div className="flex items-center justify-between">
            <div className="flex items-center gap-2">
              <Video className="w-5 h-5 text-[#1c7d2e]" />
              <h4 className="text-sm font-bold text-[#0F172A]">Video of the Finished Repair</h4>
            </div>
            {videoFile && (
              <button
                type="button"
                onClick={() => setVideoFile(null)}
                className="text-xs font-semibold text-rose-600 hover:underline cursor-pointer"
              >
                Remove
              </button>
            )}
          </div>
          <p className="text-xs text-[#64748B]">
            Upload a short 10–30s video showing the repaired part operating (e.g. water pump running with strong pressure at taps).
          </p>

          <label className="border-2 border-dashed border-[#CBD5E1] hover:border-[#1c7d2e] rounded-xl p-6 flex flex-col items-center justify-center cursor-pointer bg-[#F8FAFC] transition-colors">
            {videoFile ? (
              <div className="flex items-center gap-2 text-[#16A34A] text-xs font-bold">
                <FileCheck className="w-5 h-5" />
                <span>{videoFile.name} ({(videoFile.size / (1024 * 1024)).toFixed(1)} MB) — Uploaded</span>
              </div>
            ) : (
              <>
                <UploadCloud className="w-8 h-8 text-[#94A3B8] mb-2" />
                <span className="text-xs font-bold text-[#0F172A]">Click to select video (MP4, MOV, WebM)</span>
                <span className="text-[11px] text-[#64748B] mt-0.5">Maximum size 50MB</span>
              </>
            )}
            <input
              type="file"
              accept="video/*"
              className="hidden"
              onChange={(e) => {
                const f = e.target.files?.[0];
                if (f) setVideoFile(f);
              }}
            />
          </label>
        </div>

        {/* Photo Upload Section matching Figma Frame R3 */}
        <div className="p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
          <div className="flex items-center justify-between">
            <div className="flex items-center gap-2">
              <Camera className="w-5 h-5 text-[#1c7d2e]" />
              <h4 className="text-sm font-bold text-[#0F172A]">Photos</h4>
            </div>
            <span className="text-xs font-semibold text-[#64748B]">
              {photoFiles.length + photos.length} added
            </span>
          </div>

          <label className="border-2 border-dashed border-[#CBD5E1] hover:border-[#1c7d2e] rounded-xl p-5 flex flex-col items-center justify-center cursor-pointer bg-[#F8FAFC] transition-colors">
            <Camera className="w-6 h-6 text-[#94A3B8] mb-1.5" />
            <span className="text-xs font-bold text-[#0F172A]">Add a photo</span>
            <span className="text-[11px] text-[#64748B] mt-0.5">Click to attach photos of installed parts</span>
            <input
              type="file"
              accept="image/*"
              multiple
              className="hidden"
              onChange={(e) => {
                if (e.target.files) {
                  const newFiles = Array.from(e.target.files);
                  setPhotoFiles((prev) => [...prev, ...newFiles]);
                }
              }}
            />
          </label>

          {photoFiles.length > 0 && (
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1">
              {photoFiles.map((file, idx) => (
                <div key={idx} className="p-2 rounded-lg bg-slate-100 border border-slate-200 text-center">
                  <p className="text-[11px] font-semibold text-slate-700 truncate">{file.name}</p>
                  <p className="text-[10px] text-slate-400">{(file.size / 1024).toFixed(0)} KB</p>
                </div>
              ))}
            </div>
          )}
        </div>

        {/* Notes input */}
        <div className="p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-3">
          <label className="text-xs font-bold uppercase tracking-wider text-[#64748B] block">
            Engineer Completion Notes
          </label>
          <textarea
            value={engineerNotes}
            onChange={(e) => setEngineerNotes(e.target.value)}
            placeholder="e.g. Water pump and pressure switch installed, system fully bled. Tested at 7 bar, no leaks observed."
            className="w-full text-xs font-semibold p-3.5 rounded-xl border border-[#CBD5E1] text-[#0F172A] focus:outline-hidden focus:border-[#1c7d2e] min-h-[90px]"
          />
        </div>

        {/* Customer Confirmation Checkbox */}
        <div
          onClick={() => setCustomerConfirmed(!customerConfirmed)}
          className={`p-4 rounded-xl border flex items-center gap-3 cursor-pointer transition-all ${
            customerConfirmed
              ? "bg-[#F0FDF4] border-[#16A34A]"
              : "bg-white border-[#CBD5E1] hover:bg-slate-50"
          }`}
        >
          {customerConfirmed ? (
            <CheckSquare className="w-5 h-5 text-[#16A34A] shrink-0" />
          ) : (
            <Square className="w-5 h-5 text-[#94A3B8] shrink-0" />
          )}
          <span className="text-xs font-bold text-[#0F172A]">
            The customer confirms the work is finished
          </span>
        </div>

        {/* Earnings Notice Card matching Figma Frame R3 */}
        <div className="p-5 rounded-2xl bg-[#F0FDF4] border border-[#86EFAC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <span className="text-xs font-bold uppercase tracking-wider text-[#166534] block">
              Your Earnings on this Job
            </span>
            <span className="text-xs text-[#15803D] mt-0.5 block">
              Parts share £20.20 + labour after the 15% fee £136.00. Held in your job pot until MCS signs the job off.
            </span>
          </div>
          <span className="text-2xl font-black text-[#166534] shrink-0">
            £{earnings.toFixed(2)}
          </span>
        </div>

        {/* Submit Button */}
        <div className="flex items-center justify-between pt-2">
          <Link
            href={`/dashboard/jobs/${jobId}`}
            className="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition-colors"
          >
            Back
          </Link>
          <button
            type="button"
            onClick={handleSubmitProof}
            disabled={isSubmitting || !customerConfirmed}
            className="inline-flex items-center gap-2 py-3.5 px-8 rounded-xl bg-[#1c7d2e] hover:bg-[#15511f] text-white text-sm font-bold transition-all shadow-xs cursor-pointer disabled:opacity-60"
          >
            {isSubmitting ? (
              <Loader2 className="w-4 h-4 animate-spin" />
            ) : (
              <Send className="w-4 h-4" />
            )}
            <span>Submit for MCS check</span>
          </button>
        </div>
      </div>
    </DashboardShell>
  );
}

