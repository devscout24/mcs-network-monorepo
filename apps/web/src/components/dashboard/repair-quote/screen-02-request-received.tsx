/**
 * @file src/components/dashboard/repair-quote/screen-02-request-received.tsx
 * @description Screen 02: Customer repair request confirmation matching Figma Flow 3 node 1366-202.
 */

"use client";

import React from "react";
import { CheckCircle2, Calendar, FileText, ArrowRight, Clock } from "lucide-react";
import { formatGbp, REPAIR_RULES } from "@/lib/repair-quote/calculations";
import type { RepairQuoteFullState } from "@/interface/repair-quote";

interface Screen02Props {
  state: RepairQuoteFullState;
  onProceedToEngineer: () => void;
}

export function Screen02RequestReceived({
  state,
  onProceedToEngineer,
}: Screen02Props) {
  return (
    <div className="w-full max-w-3xl mx-auto space-y-6">
      {/* Title & Status Pill */}
      <div className="flex flex-wrap items-center justify-between gap-3 pb-2 border-b border-[#E2E8F0]">
        <div>
          <h1 className="text-2xl sm:text-3xl font-extrabold text-[#0F172A] tracking-tight">
            Request received
          </h1>
          <p className="text-sm text-[#64748B] mt-1">
            Reference: {state.jobReference} · {state.vehicleName} · {state.customerName}
          </p>
        </div>

        <span className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#DCFCE7] border border-[#86EFAC] text-xs font-extrabold text-[#15803D]">
          <CheckCircle2 className="w-4 h-4 text-[#15803D]" />
          <span>Paid {formatGbp(REPAIR_RULES.calloutCharge)}</span>
        </span>
      </div>

      {/* Main Process Explanation Card */}
      <div className="p-6 sm:p-8 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-6">
        <div>
          <h2 className="text-base font-extrabold text-[#0F172A]">
            What happens next
          </h2>
          <p className="text-xs text-[#64748B] mt-0.5">
            Your request has been routed to our certified mobile dispatch network.
          </p>
        </div>

        <div className="space-y-4">
          <div className="flex items-start gap-4 p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
            <div className="w-8 h-8 rounded-full bg-[#15803D] text-white flex items-center justify-center font-extrabold text-sm shrink-0">
              1
            </div>
            <div>
              <h3 className="text-sm font-bold text-[#0F172A]">
                An engineer visits and inspects the fault
              </h3>
              <p className="text-xs text-[#64748B] mt-0.5 leading-relaxed">
                We cannot give a price before someone has seen the vehicle in person. Your assigned engineer (<strong>{state.assignedEngineer}</strong>) will arrive to test and diagnose the exact fault.
              </p>
            </div>
          </div>

          <div className="flex items-start gap-4 p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
            <div className="w-8 h-8 rounded-full bg-[#15803D] text-white flex items-center justify-center font-extrabold text-sm shrink-0">
              2
            </div>
            <div>
              <h3 className="text-sm font-bold text-[#0F172A]">
                You receive the quote by email
              </h3>
              <p className="text-xs text-[#64748B] mt-0.5 leading-relaxed">
                Open the link directly from your inbox — no account or login needed. Review every part line, labour hours, and trade markup clearly itemized.
              </p>
            </div>
          </div>

          <div className="flex items-start gap-4 p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
            <div className="w-8 h-8 rounded-full bg-[#15803D] text-white flex items-center justify-center font-extrabold text-sm shrink-0">
              3
            </div>
            <div>
              <h3 className="text-sm font-bold text-[#0F172A]">
                You accept and pay, and the engineer books the repair
              </h3>
              <p className="text-xs text-[#64748B] mt-0.5 leading-relaxed">
                Once paid, the parts are ordered from our supplier and the engineer agrees a date to return and complete the repair (or fixes it on the same visit if parts are on van).
              </p>
            </div>
          </div>
        </div>

        {/* Action Button: Jump into Engineer Mode */}
        <div className="pt-4 border-t border-[#F1F5F9] flex flex-col sm:flex-row items-center justify-between gap-4">
          <div className="flex items-center gap-2 text-xs text-[#64748B]">
            <Clock className="w-4 h-4 text-[#15803D]" />
            <span>Assigned to certified engineer: <strong>{state.assignedEngineer}</strong></span>
          </div>

          <button
            type="button"
            onClick={onProceedToEngineer}
            className="w-full sm:w-auto px-6 h-11 rounded-xl bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] text-white font-extrabold text-xs shadow-xs transition-colors inline-flex items-center justify-center gap-2 cursor-pointer"
          >
            <span>Continue as the engineer: build the quote</span>
            <ArrowRight className="w-4 h-4" />
          </button>
        </div>
      </div>
    </div>
  );
}
