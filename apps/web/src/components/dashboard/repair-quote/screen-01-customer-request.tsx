/**
 * @file src/components/dashboard/repair-quote/screen-01-customer-request.tsx
 * @description Screen 01: Customer requests a repair and authorizes/pays the call-out charge matching Figma Flow 3 node 1366-202.
 */

"use client";

import React, { useState } from "react";
import { Wrench, ShieldCheck, ArrowRight, Info } from "lucide-react";
import { formatGbp, REPAIR_RULES } from "@/lib/repair-quote/calculations";
import type { RepairQuoteFullState } from "@/interface/repair-quote";

interface Screen01Props {
  state: RepairQuoteFullState;
  onPayCallout: (data: { postcode: string; fault: string }) => void;
  onJumpToScreen?: (screenNumber: number) => void;
}

export function Screen01CustomerRequest({
  state,
  onPayCallout,
}: Screen01Props) {
  const [postcode, setPostcode] = useState(state.postcode || "BD1 1AA");
  const [fault, setFault] = useState(state.faultDescription);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);
    setTimeout(() => {
      setIsSubmitting(false);
      onPayCallout({ postcode, fault });
    }, 400);
  };

  return (
    <div className="w-full max-w-4xl mx-auto space-y-6">
      {/* Top Banner & Header */}
      <div>
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#F0FDF4] border border-[#86EFAC] text-xs font-bold text-[#15803D] mb-3">
          <Wrench className="w-3.5 h-3.5" />
          <span>On-Demand Leisure Vehicle Repairs</span>
        </div>
        <h1 className="text-2xl sm:text-3xl font-extrabold text-[#0F172A] tracking-tight">
          Request a repair
        </h1>
        <p className="text-sm text-[#64748B] mt-1.5 max-w-2xl">
          Tell us what is wrong and an engineer will come and assess it. No account or password required.
        </p>
      </div>

      <form onSubmit={handleSubmit} className="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {/* Left Column: Vehicle & Fault Info (2 cols) */}
        <div className="lg:col-span-2 p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-5">
          <h2 className="text-base font-bold text-[#0F172A] pb-2 border-b border-[#F1F5F9]">
            Your vehicle and the fault
          </h2>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div className="space-y-1.5">
              <label className="block text-xs font-bold text-[#0F172A]">
                Vehicle
              </label>
              <input
                type="text"
                value={state.vehicleName}
                readOnly
                className="w-full h-11 px-3.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] text-sm font-semibold text-[#64748B] cursor-not-allowed select-none"
              />
            </div>

            <div className="space-y-1.5">
              <label className="block text-xs font-bold text-[#0F172A]">
                Postcode <span className="text-red-500">*</span>
              </label>
              <input
                type="text"
                value={postcode}
                onChange={(e) => setPostcode(e.target.value.toUpperCase())}
                placeholder="e.g. BD1 1AA"
                required
                className="w-full h-11 px-3.5 rounded-xl border border-[#CBD5E1] bg-white text-sm font-semibold text-[#0F172A] uppercase focus:outline-none focus:ring-2 focus:ring-[#15803D] transition-colors"
              />
            </div>
          </div>

          <div className="space-y-1.5">
            <label className="block text-xs font-bold text-[#0F172A]">
              What is wrong? <span className="text-red-500">*</span>
            </label>
            <textarea
              value={fault}
              onChange={(e) => setFault(e.target.value)}
              rows={4}
              required
              placeholder="For example: the water pump runs continuously but there is no pressure at the kitchen tap..."
              className="w-full p-3.5 rounded-xl border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] placeholder:text-[#94A3B8] focus:outline-none focus:ring-2 focus:ring-[#15803D] transition-colors leading-relaxed"
            />
            <p className="text-xs text-[#64748B]">
              Provide as much detail as possible to help the engineer arrive with the right diagnostic tools.
            </p>
          </div>

          <div className="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-start gap-2.5">
            <Info className="w-4 h-4 text-[#15803D] shrink-0 mt-0.5" />
            <p className="text-xs text-[#64748B] leading-relaxed">
              We cannot quote a price before an engineer has seen the vehicle in person. This prevents unexpected bills and guarantees accurate parts.
            </p>
          </div>
        </div>

        {/* Right Column: Callout Fee Card */}
        <div className="lg:col-span-1 p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4 lg:sticky lg:top-4">
          <h2 className="text-base font-bold text-[#0F172A]">
            Call-out charge
          </h2>

          <div className="p-4 rounded-xl bg-[#F0FDF4] border border-[#86EFAC]/80 text-center">
            <span className="block text-xs font-bold uppercase tracking-wider text-[#15803D]">
              Fixed Assessment Fee
            </span>
            <span className="text-3xl font-extrabold text-[#15803D] mt-1 block">
              {formatGbp(REPAIR_RULES.calloutCharge)}
            </span>
          </div>

          <p className="text-xs text-[#64748B] leading-relaxed">
            Covers an insured mobile engineer visiting your vehicle on-site (driveway, storage site, or campsite) to thoroughly assess and diagnose the fault.
          </p>

          <div className="space-y-2 pt-2 border-t border-[#F1F5F9]">
            <div className="flex items-center gap-2 text-xs font-semibold text-[#0F172A]">
              <ShieldCheck className="w-4 h-4 text-[#15803D] shrink-0" />
              <span>Full diagnostic check included</span>
            </div>
            <div className="flex items-center gap-2 text-xs font-semibold text-[#0F172A]">
              <ShieldCheck className="w-4 h-4 text-[#15803D] shrink-0" />
              <span>No-obligation itemized repair quote</span>
            </div>
          </div>

          <button
            type="submit"
            disabled={isSubmitting}
            className="w-full h-12 rounded-xl bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] text-white font-extrabold text-sm shadow-xs transition-colors flex items-center justify-center gap-2 cursor-pointer mt-4"
          >
            {isSubmitting ? (
              <span>Processing card pre-auth...</span>
            ) : (
              <>
                <span>Authorize and pay call-out</span>
                <ArrowRight className="w-4 h-4" />
              </>
            )}
          </button>
        </div>
      </form>
    </div>
  );
}
