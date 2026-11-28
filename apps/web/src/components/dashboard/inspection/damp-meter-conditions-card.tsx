"use client";

import React, { useMemo } from "react";
import type { UseFormRegister } from "react-hook-form";
import type { InspectionFormData } from "@/interface/inspection";
import { useEngineerAuth } from "@/context/engineer-auth-context";

interface DampMeterConditionsCardProps {
  register: UseFormRegister<InspectionFormData>;
  onFieldChange: (field: string, value: string) => void;
  engineerName?: string;
}

export function DampMeterConditionsCard({
  register,
  onFieldChange,
  engineerName: propEngineerName,
}: DampMeterConditionsCardProps) {
  const { profile } = useEngineerAuth();
  const engineerName = propEngineerName || profile?.name || "Certified Technician";
  const todayFormatted = useMemo(() => new Date().toLocaleDateString("en-GB"), []);

  return (
    <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
      <h3 className="text-base font-bold text-[#0F172A]">
        Damp meter details
      </h3>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div className="space-y-1.5">
          <label className="block text-xs font-bold text-[#0F172A]">
            Damp meter calibration check figure
          </label>
          <input
            type="text"
            {...register("meterConditions.calibration", {
              onChange: (e) => onFieldChange("calibration", e.target.value),
            })}
            placeholder="e.g. 12"
            className="w-full h-11 px-3.5 rounded-xl border border-[#CBD5E1] bg-white text-xs text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
          />
        </div>

        <div className="space-y-1.5">
          <label className="block text-xs font-bold text-[#0F172A]">
            Weather conditions
          </label>
          <input
            type="text"
            {...register("meterConditions.weather", {
              onChange: (e) => onFieldChange("weather", e.target.value),
            })}
            placeholder="e.g. Dry, overcast"
            className="w-full h-11 px-3.5 rounded-xl border border-[#CBD5E1] bg-white text-xs text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
          />
        </div>

        <div className="space-y-1.5">
          <label className="block text-xs font-bold text-[#0F172A]">
            Ambient temperature
          </label>
          <input
            type="text"
            {...register("meterConditions.temperature", {
              onChange: (e) => onFieldChange("temperature", e.target.value),
            })}
            placeholder="e.g. 14°C"
            className="w-full h-11 px-3.5 rounded-xl border border-[#CBD5E1] bg-white text-xs text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
          />
        </div>

        <div className="space-y-1.5">
          <label className="block text-xs font-bold text-[#0F172A]">
            Damp meter make and model
          </label>
          <input
            type="text"
            {...register("meterConditions.meterModel", {
              onChange: (e) => onFieldChange("meterModel", e.target.value),
            })}
            placeholder="e.g. Protimeter Hygromaster"
            className="w-full h-11 px-3.5 rounded-xl border border-[#CBD5E1] bg-white text-xs text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
          />
        </div>

        <div className="space-y-1.5">
          <label className="block text-xs font-bold text-[#0F172A]">
            Service technician
          </label>
          <input
            type="text"
            value={engineerName}
            readOnly
            className="w-full h-11 px-3.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] text-xs font-bold text-[#64748B] cursor-not-allowed select-none"
          />
        </div>

        <div className="space-y-1.5">
          <label className="block text-xs font-bold text-[#0F172A]">
            Date
          </label>
          <input
            type="text"
            value={todayFormatted}
            readOnly
            className="w-full h-11 px-3.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] text-xs font-bold text-[#64748B] cursor-not-allowed select-none"
          />
        </div>
      </div>

      <p className="text-xs text-[#64748B] pt-2 border-t border-[#E2E8F0]">
        Readings are taken at 300mm intervals. Signatures are taken at Sign-off.
      </p>
    </div>
  );
}
