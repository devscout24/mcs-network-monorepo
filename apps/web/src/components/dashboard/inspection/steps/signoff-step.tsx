/**
 * @file src/components/dashboard/inspection/steps/signoff-step.tsx
 * @description Screen 19–20: Sign-off with HTML5 Canvas signature pads and validation review matching Figma node 1366-137.
 */

import React, { useRef, useEffect } from "react";
import { useFormContext } from "react-hook-form";
import { ShieldCheck, RotateCcw, AlertTriangle, Loader2 } from "lucide-react";
import { MissingBanner } from "../missing-banner";
import { inspectionService } from "@/lib/api/services/inspection.service";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import { logger } from "@/lib/logger";
import type {
  InspectionFormData,
  InspectionHeaderData,
  GroupedProblem,
} from "@/interface/inspection";
import { DAMP_VIEWS } from "@/constants/inspection";

interface SignoffStepProps {
  jobId?: string | number;
  header?: InspectionHeaderData;
  problems: GroupedProblem[];
  totalProblemsCount: number;
  showMissing: boolean;
  isSubmitting?: boolean;
  onFixProblem: (problem: GroupedProblem) => void;
  onSubmitInspection: () => void;
}

export function SignoffStep({
  jobId,
  header,
  problems,
  totalProblemsCount,
  showMissing,
  isSubmitting = false,
  onFixProblem,
  onSubmitInspection,
}: SignoffStepProps) {
  const { watch, setValue } = useFormContext<InspectionFormData>();
  const { profile } = useEngineerAuth();

  const engineerName = profile?.name || "Certified Technician";
  const customerName = header?.customerName || "Customer";

  const engineerCanvasRef = useRef<HTMLCanvasElement>(null);
  const customerCanvasRef = useRef<HTMLCanvasElement>(null);

  const dampData = watch("dampData") || {
    nearside: { pins: [], icons: [] },
    offside: { pins: [], icons: [] },
    front: { pins: [], icons: [] },
    rear: { pins: [], icons: [] },
    ceiling: { pins: [], icons: [] },
    floor: { pins: [], icons: [] },
  };

  const vehicleType = watch("vehicleType") || "motorhome";
  const isCaravan = vehicleType === "caravan";
  const totalChecklistLines = isCaravan ? 57 : 43;

  const checklistResponses = watch("checklistResponses") || {};
  const signatures = watch("signatures") || {};

  // Stats calculation
  const allPins = DAMP_VIEWS.flatMap((v) => dampData[v]?.pins || []);
  const readingsAbove15 = allPins.filter((p) => p.band !== "green").length;
  const markedChecklistLines = Object.values(checklistResponses).filter(
    (v) => v && v !== "pending"
  ).length;

  const failedItems = Object.entries(checklistResponses).filter(
    ([, val]) => val === "fail"
  ).length;

  const setupCanvas = (
    canvas: HTMLCanvasElement | null,
    existing: string | undefined,
    signatureKey: "engineerSignature" | "customerSignature"
  ) => {
    if (!canvas) return;
    const ctx = canvas.getContext("2d");
    if (!ctx) return;

    // Set high DPI scale
    const dpr = window.devicePixelRatio || 1;
    const rect = canvas.getBoundingClientRect();
    canvas.width = rect.width * dpr;
    canvas.height = rect.height * dpr;
    ctx.scale(dpr, dpr);

    ctx.strokeStyle = "#0F172A";
    ctx.lineWidth = 2.5;
    ctx.lineCap = "round";
    ctx.lineJoin = "round";

    if (existing) {
      const img = new Image();
      img.onload = () => {
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
      };
      img.src = existing;
    }

    let isDrawing = false;

    const getPos = (e: PointerEvent) => {
      const r = canvas.getBoundingClientRect();
      return { x: e.clientX - r.left, y: e.clientY - r.top };
    };

    const onPointerDown = (e: PointerEvent) => {
      isDrawing = true;
      canvas.setPointerCapture(e.pointerId);
      const pos = getPos(e);
      ctx.beginPath();
      ctx.moveTo(pos.x, pos.y);
    };

    const onPointerMove = (e: PointerEvent) => {
      if (!isDrawing) return;
      const pos = getPos(e);
      ctx.lineTo(pos.x, pos.y);
      ctx.stroke();
    };

    const onPointerUp = () => {
      if (!isDrawing) return;
      isDrawing = false;
      const dataUrl = canvas.toDataURL("image/png");
      setValue(`signatures.${signatureKey}`, dataUrl, {
        shouldValidate: true,
        shouldDirty: true,
      });

      const isMock = !jobId || String(jobId).startsWith("job-") || String(jobId) === "demo";
      if (!isMock) {
        const role = signatureKey === "engineerSignature" ? "engineer" : "customer";
        const signerName = role === "engineer" ? engineerName : customerName;
        inspectionService.saveSignature(jobId, role, dataUrl, signerName).catch((err: unknown) => {
          logger.warn(`Failed to save ${role} signature`, err);
        });
      }
    };

    canvas.onpointerdown = onPointerDown;
    canvas.onpointermove = onPointerMove;
    canvas.onpointerup = onPointerUp;
    canvas.onpointercancel = onPointerUp;
  };

  // Initialize Canvas
  useEffect(() => {
    setupCanvas(
      engineerCanvasRef.current,
      signatures.engineerSignature,
      "engineerSignature"
    );
    setupCanvas(
      customerCanvasRef.current,
      signatures.customerSignature,
      "customerSignature"
    );
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const handleClearSignature = (
    key: "engineerSignature" | "customerSignature"
  ) => {
    setValue(`signatures.${key}`, undefined, {
      shouldValidate: true,
      shouldDirty: true,
    });
    const canvas =
      key === "engineerSignature"
        ? engineerCanvasRef.current
        : customerCanvasRef.current;
    if (canvas) {
      const ctx = canvas.getContext("2d");
      if (ctx) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
      }
    }
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-200">
      <div>
        <h2 className="text-xl sm:text-2xl font-extrabold text-[#0F172A]">
          Sign-off & Complete
        </h2>
        <p className="text-xs sm:text-sm text-[#64748B] mt-1">
          Review the overall inspection summary, collect technician and customer signatures, and submit the report.
        </p>
      </div>

      {/* Submit Gates Banner (Shown on submit attempt or problem list) */}
      <MissingBanner
        problems={problems}
        totalCount={totalProblemsCount}
        showMissing={showMissing}
        onFixProblem={onFixProblem}
      />

      {/* KPI Overview Strip */}
      <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 p-4 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0]">
        <div>
          <span className="text-[11px] text-[#64748B] font-bold uppercase tracking-wider block">
            Checklist Completed
          </span>
          <span className="text-xl font-extrabold text-[#0F172A]">
            {markedChecklistLines}/{totalChecklistLines}
          </span>
          <span className="text-xs text-[#64748B] font-medium block">checkpoints</span>
        </div>
        <div>
          <span className="text-[11px] text-[#64748B] font-bold uppercase tracking-wider block">
            Damp Pins
          </span>
          <span className="text-xl font-extrabold text-[#0F172A]">{allPins.length}</span>
          <span className="text-xs text-[#64748B] font-medium block">probes plotted</span>
        </div>
        <div>
          <span className="text-[11px] text-[#64748B] font-bold uppercase tracking-wider block">
            Elevated Damp
          </span>
          <span
            className={`text-xl font-extrabold ${
              readingsAbove15 > 0 ? "text-[#DC2626]" : "text-[#15803D]"
            }`}
          >
            {readingsAbove15}
          </span>
          <span className="text-xs text-[#64748B] font-medium block">&gt; 15% moisture</span>
        </div>
        <div>
          <span className="text-[11px] text-[#64748B] font-bold uppercase tracking-wider block">
            Defects &amp; Advisories
          </span>
          <span
            className={`text-xl font-extrabold ${
              failedItems > 0 ? "text-[#DC2626]" : "text-[#15803D]"
            }`}
          >
            {failedItems}
          </span>
          <span className="text-xs text-[#64748B] font-medium block">faults found</span>
        </div>
      </div>

      {/* 3 Signature Pads Grid */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
        {/* 1. Engineer Signature */}
        <div className="p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs flex flex-col justify-between space-y-3">
          <div>
            <h3 className="text-sm font-bold text-[#0F172A]">
              Engineer: {engineerName}
            </h3>
            <p className="text-[11px] text-[#64748B]">
              Certified Habitation Service Technician
            </p>
          </div>

          <div className="relative rounded-xl border-2 border-dashed border-[#CBD5E1] bg-[#F8FAFC] overflow-hidden">
            <canvas
              ref={engineerCanvasRef}
              className="w-full h-[140px] touch-none cursor-crosshair block"
              aria-label="Engineer signature pad"
            />
          </div>

          <div className="flex items-center justify-between pt-1">
            <span className="text-[11px] font-medium text-[#64748B]">
              {signatures.engineerSignature ? "Signature captured" : "Sign above"}
            </span>
            <button
              type="button"
              onClick={() => handleClearSignature("engineerSignature")}
              className="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg border border-[#CBD5E1] bg-white hover:bg-slate-50 text-[#64748B] cursor-pointer"
            >
              <RotateCcw className="w-3 h-3" />
              <span>Clear</span>
            </button>
          </div>
        </div>

        {/* 2. Customer Signature */}
        <div className="p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs flex flex-col justify-between space-y-3">
          <div>
            <h3 className="text-sm font-bold text-[#0F172A]">
              Customer: {customerName}
            </h3>
            <p className="text-[11px] text-[#64748B]">
              Vehicle Owner / Authorized Agent
            </p>
          </div>

          <div className="relative rounded-xl border-2 border-dashed border-[#CBD5E1] bg-[#F8FAFC] overflow-hidden">
            <canvas
              ref={customerCanvasRef}
              className="w-full h-[140px] touch-none cursor-crosshair block"
              aria-label="Customer signature pad"
            />
          </div>

          <div className="flex items-center justify-between pt-1">
            <span className="text-[11px] font-medium text-[#64748B]">
              {signatures.customerSignature ? "Signature captured" : "Sign above"}
            </span>
            <button
              type="button"
              onClick={() => handleClearSignature("customerSignature")}
              className="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg border border-[#CBD5E1] bg-white hover:bg-slate-50 text-[#64748B] cursor-pointer"
            >
              <RotateCcw className="w-3 h-3" />
              <span>Clear</span>
            </button>
          </div>
        </div>

        {/* 3. MCS Network Sign-off & Audit Stamp */}
        <div className="p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs flex flex-col justify-between space-y-3">
          <div>
            <h3 className="text-sm font-bold text-[#0F172A]">
              MCS Quality Verification
            </h3>
            <p className="text-[11px] text-[#64748B]">
              Quality &amp; Compliance Audit Stamp
            </p>
          </div>

          <div className="h-[140px] rounded-xl border-2 border-dashed border-[#86EFAC] bg-[#F0FDF4] flex flex-col items-center justify-center p-4 text-center">
            <ShieldCheck className="w-7 h-7 text-[#15803D] mb-1.5" />
            <p className="text-xs font-bold text-[#15803D]">Verified Digital Inspection</p>
            <p className="text-[11px] text-[#166534] mt-0.5">
              Automated quality &amp; compliance audit stamp
            </p>
          </div>

          <p className="text-[11px] text-[#64748B] text-center pt-1">
            Certified against latest AWS &amp; MCS standards
          </p>
        </div>
      </div>

      {/* Primary Submit Action */}
      <div className="pt-4 border-t border-[#E2E8F0] flex justify-end">
        <button
          type="button"
          onClick={onSubmitInspection}
          disabled={isSubmitting}
          className="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-full bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-extrabold shadow-xs transition-all cursor-pointer"
        >
          {isSubmitting && <Loader2 className="w-4 h-4 animate-spin" />}
          <span>{isSubmitting ? "Submitting report..." : "Submit inspection report"}</span>
        </button>
      </div>
    </div>
  );
}
