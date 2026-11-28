/**
 * @file src/components/dashboard/inspection/steps/job-step.tsx
 * @description Screen 01: Job details and service overview matching Figma node 1379-82.
 */

import React from "react";
import type { InspectionHeaderData } from "@/interface/inspection";

interface JobStepProps {
  header: InspectionHeaderData;
  isCaravan?: boolean;
  onStartInspection: () => void;
}

export function JobStep({
  header,
  isCaravan = false,
  onStartInspection,
}: JobStepProps) {
  const serviceDisplayName = isCaravan
    ? "Caravan servicing"
    : "Habitation check (motorhome)";

  const titleDisplayName = isCaravan
    ? "Caravan servicing"
    : "Habitation check";

  return (
    <div className="space-y-4 animate-in fade-in duration-200">
      {/* Title matching Figma */}
      <h1 className="text-2xl font-bold text-[#0F172A] mt-1 mb-4">
        {titleDisplayName}: {header.makeModel}
      </h1>

      {/* Grid of 2 summary cards (Customer & Vehicle) */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        {/* Customer card */}
        <div className="p-4 sm:p-5 rounded-xl bg-white border border-[#E2E8F0] shadow-xs">
          <span className="text-xs text-[#64748B] font-medium block mb-1">
            Customer
          </span>
          <p className="text-base font-bold text-[#0F172A]">{header.customerName}</p>
          {header.customerAddress && (
            <p className="text-xs text-[#64748B] mt-0.5">
              {header.customerAddress}
            </p>
          )}
          {header.appointmentDate && (
            <p className="text-xs text-[#64748B] mt-2">
              {header.appointmentDate}
            </p>
          )}
        </div>

        {/* Vehicle card */}
        <div className="p-4 sm:p-5 rounded-xl bg-white border border-[#E2E8F0] shadow-xs">
          <span className="text-xs text-[#64748B] font-medium block mb-1">
            Vehicle
          </span>
          <p className="text-base font-bold text-[#0F172A]">{header.makeModel}</p>
          <p className="text-xs text-[#64748B] mt-0.5">
            {isCaravan ? "Touring Caravan" : "Motorhome"}
          </p>
          <p className="text-xs text-[#94A3B8] mt-1">From the booking</p>
        </div>
      </div>

      {/* Service booked card (Read-only container, NO dropdown matching Figma) */}
      <div className="p-4 sm:p-5 rounded-xl bg-white border border-[#E2E8F0] shadow-xs">
        <h3 className="text-sm font-bold text-[#0F172A]">Service booked</h3>
        <span className="text-xs text-[#64748B] block mt-2 mb-1.5">Service</span>
        <div className="w-full h-11 px-4 flex items-center rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-sm text-[#0F172A] font-normal select-none">
          {serviceDisplayName}
        </div>
        <p className="text-xs text-[#64748B] mt-2 leading-relaxed">
          Gas safety, electrical and water and damp checks use the same form. The vehicle decides which one opens.
        </p>
      </div>

      {/* Inspection form parts overview card */}
      <div className="p-4 sm:p-5 rounded-xl bg-white border border-[#E2E8F0] shadow-xs">
        <h3 className="text-sm font-bold text-[#0F172A]">Inspection form</h3>
        <p className="text-xs text-[#64748B] mt-1 mb-3">
          Opens for this vehicle: {isCaravan ? "Tourer annual service report" : "Motorhome habitation check"}
        </p>

        <ol className="space-y-1.5 text-xs text-[#334155] list-decimal list-inside pl-0.5">
          <li>Vehicle details</li>
          <li>Sheet 1: checklist</li>
          <li>Sheet 2: finalisation</li>
          <li>Sheet 3: damp report notes</li>
          <li>Sheet 4: damp survey</li>
          <li>Job proof: video or photos</li>
          <li>Sign-off</li>
        </ol>
      </div>

      {/* Start inspection action button at bottom right matching Figma */}
      <div className="flex justify-end pt-2">
        <button
          type="button"
          onClick={onStartInspection}
          className="px-6 py-2.5 rounded-full bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] text-white text-sm font-semibold shadow-xs transition-all cursor-pointer"
        >
          Start inspection
        </button>
      </div>
    </div>
  );
}
