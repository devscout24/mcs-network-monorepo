/**
 * @file src/components/dashboard/inspection/steps/details-step.tsx
 * @description Screen 02: Vehicle details with React Hook Form integration matching Figma node 1366-137 & 1366-180.
 * Follows Figma layout: single clean card containing title, subtitle, inputs, "Please note" notice, and Back/Next footer.
 */

import React from "react";
import { useFormContext } from "react-hook-form";
import { DISCLAIMER_FIRE_SAFETY } from "@/constants/inspection";
import type { InspectionFormData, InspectionHeaderData } from "@/interface/inspection";
import { cn } from "@/lib/utils";

interface DetailsStepProps {
  header: InspectionHeaderData;
  onNextStep?: () => void;
  onPrevStep?: () => void;
}

export function DetailsStep({ header, onNextStep, onPrevStep }: DetailsStepProps) {
  const {
    register,
    watch,
    formState: { errors },
  } = useFormContext<InspectionFormData>();

  const vehicleType = watch("vehicleType") || "motorhome";
  const isCaravan = vehicleType === "caravan";

  return (
    <div className="p-6 sm:p-8 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-6 animate-in fade-in duration-200">
      <div>
        <h2 className="text-xl sm:text-2xl font-bold text-[#0F172A]">
          Vehicle details
        </h2>
        <p className="text-xs sm:text-sm text-[#64748B] mt-1 leading-relaxed">
          Customer and vehicle are filled in from the booking. The engineer adds the rest. These details show at the top of every sheet.
          {isCaravan ? " The caravan form has no mileage or registration." : ""}
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        {/* Customer Name */}
        <div className="space-y-1.5">
          <label className="block text-xs font-medium text-[#475569]">
            Customer name
          </label>
          <input
            type="text"
            value={header.customerName}
            readOnly
            className="w-full h-11 px-3.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] text-sm font-normal text-[#0F172A] cursor-not-allowed select-none"
          />
        </div>

        {/* Make and Model */}
        <div className="space-y-1.5">
          <label className="block text-xs font-medium text-[#475569]">
            Make and model
          </label>
          <input
            type="text"
            value={header.makeModel}
            readOnly
            className="w-full h-11 px-3.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] text-sm font-normal text-[#0F172A] cursor-not-allowed select-none"
          />
        </div>

        {/* VIN Number */}
        <div className={cn("space-y-1.5", isCaravan && "sm:col-span-2")}>
          <div className="flex items-center justify-between">
            <label className="block text-xs font-medium text-[#475569]">
              VIN number <span className="text-red-500">*</span>
            </label>
            <span className="text-[11px] text-[#94A3B8]">17 characters</span>
          </div>
          <input
            type="text"
            {...register("vin")}
            placeholder="e.g. WAUZZZ8K9BA123456"
            className={`w-full h-11 px-3.5 rounded-xl border text-sm font-normal text-[#0F172A] transition-colors focus:outline-none focus:ring-2 focus:ring-[#15803D] ${
              errors.vin
                ? "border-red-500 bg-red-50/40"
                : "border-[#CBD5E1] bg-white"
            }`}
          />
          {errors.vin && (
            <p className="text-xs font-medium text-red-600 mt-1">
              {errors.vin.message}
            </p>
          )}
        </div>

        {/* Registration Number (Motorhome only) */}
        {!isCaravan && (
          <div className="space-y-1.5">
            <label className="block text-xs font-medium text-[#475569]">
              Registration number
            </label>
            <input
              type="text"
              {...register("registration")}
              placeholder="e.g. AB12 CDE"
              className="w-full h-11 px-3.5 rounded-xl border border-[#CBD5E1] bg-white text-sm font-normal text-[#0F172A] uppercase placeholder:normal-case focus:outline-none focus:ring-2 focus:ring-[#15803D]"
            />
          </div>
        )}

        {/* Vehicle Mileage (Motorhome only) */}
        {!isCaravan && (
          <div className="space-y-1.5">
            <label className="block text-xs font-medium text-[#475569]">
              Vehicle mileage
            </label>
            <input
              type="text"
              {...register("mileage")}
              placeholder="e.g. 48200"
              className="w-full h-11 px-3.5 rounded-xl border border-[#CBD5E1] bg-white text-sm font-normal text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
            />
          </div>
        )}

        {/* Job Reference / Date */}
        <div className={cn("space-y-1.5", isCaravan && "sm:col-span-2")}>
          <label className="block text-xs font-medium text-[#475569]">
            Job reference / date
          </label>
          <input
            type="text"
            {...register("jobReference")}
            placeholder="e.g. MCS-20487 / 27 Aug"
            className="w-full h-11 px-3.5 rounded-xl border border-[#CBD5E1] bg-white text-sm font-normal text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
          />
        </div>
      </div>

      {/* Please note card */}
      <div className="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
        <h4 className="text-xs font-bold text-[#0F172A] mb-1">Please note</h4>
        <p className="text-xs text-[#64748B] leading-relaxed">
          {DISCLAIMER_FIRE_SAFETY}
        </p>
      </div>

      {/* Bottom navigation buttons inside card matching Figma */}
      <div className="pt-2 flex items-center justify-between">
        <button
          type="button"
          onClick={onPrevStep}
          className="px-6 py-2 rounded-full border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-medium text-[#334155] transition-colors cursor-pointer"
        >
          Back
        </button>
        <button
          type="button"
          onClick={onNextStep}
          className="px-6 py-2 rounded-full bg-[#15803D] hover:bg-[#166534] text-white text-xs font-semibold shadow-xs transition-all cursor-pointer"
        >
          Next
        </button>
      </div>
    </div>
  );
}
