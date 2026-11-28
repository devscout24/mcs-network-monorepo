/**
 * @file src/components/dashboard/repair-quote/screen-04-customer-email.tsx
 * @description Screen 04: Customer notification email preview matching Figma Flow 3 node 1366-202.
 */

"use client";

import React from "react";
import { Mail, ArrowRight, ShieldCheck, CheckCircle2 } from "lucide-react";
import { calculateRepairTotals, formatGbp } from "@/lib/repair-quote/calculations";
import type { RepairQuoteFullState } from "@/interface/repair-quote";

interface Screen04Props {
  state: RepairQuoteFullState;
  onOpenQuote: () => void;
}

export function Screen04CustomerEmail({ state, onOpenQuote }: Screen04Props) {
  const totals = calculateRepairTotals(state.parts, state.delivery, state.labour);

  return (
    <div className="w-full max-w-2xl mx-auto space-y-6">
      <div className="text-center space-y-1">
        <span className="text-xs font-bold text-[#64748B] uppercase tracking-wider">
          Transactional Email Dispatch
        </span>
        <h1 className="text-xl sm:text-2xl font-extrabold text-[#0F172A]">
          Email sent to customer
        </h1>
        <p className="text-xs sm:text-sm text-[#64748B]">
          Delivered to {state.customerEmail} with a single-use secure link.
        </p>
      </div>

      {/* Styled Email Client Mockup */}
      <div className="rounded-2xl border border-[#CBD5E1] bg-white shadow-md overflow-hidden">
        {/* Email Client Top Bar */}
        <div className="px-5 py-3 bg-[#F1F5F9] border-b border-[#E2E8F0] flex items-center justify-between text-xs text-[#64748B]">
          <div className="flex items-center gap-2">
            <Mail className="w-4 h-4 text-[#15803D]" />
            <span>From: <strong>MCS Network &lt;quotes@mcsnetwork.co.uk&gt;</strong></span>
          </div>
          <span>To: {state.customerEmail}</span>
        </div>

        {/* Email Header Navy Banner */}
        <div className="px-6 py-6 bg-[#0F172A] text-white flex items-center justify-between">
          <span className="text-base font-extrabold tracking-tight uppercase">
            MCS NETWORK
          </span>
          <span className="text-xs text-slate-400 font-semibold">
            Quote Q-20487-{state.version}
          </span>
        </div>

        {/* Email Body */}
        <div className="p-6 sm:p-8 space-y-6">
          <div>
            <h2 className="text-xl font-extrabold text-[#0F172A]">
              Your repair quote is ready
            </h2>
            <p className="text-sm text-[#475569] mt-2 leading-relaxed">
              Hello {state.customerName}, certified mobile engineer <strong>{state.assignedEngineer}</strong> has thoroughly inspected your <strong>{state.vehicleName}</strong> and prepared an itemized repair quote.
            </p>
          </div>

          {/* Quote Overview Box */}
          <div className="p-5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-3">
            <div className="flex items-center justify-between text-xs font-semibold text-[#64748B]">
              <span>Vehicle</span>
              <span className="text-[#0F172A]">{state.vehicleName}</span>
            </div>
            <div className="flex items-center justify-between text-xs font-semibold text-[#64748B]">
              <span>Quote Reference</span>
              <span className="text-[#0F172A]">Q-20487-{state.version}</span>
            </div>
            <div className="flex items-center justify-between text-xs font-semibold text-[#64748B]">
              <span>Quote Total (inc. parts & labour)</span>
              <span className="text-base font-extrabold text-[#15803D]">
                {formatGbp(totals.quoteTotal)}
              </span>
            </div>
          </div>

          <div className="space-y-3 text-center sm:text-left">
            <button
              type="button"
              onClick={onOpenQuote}
              className="w-full sm:w-auto px-8 h-12 rounded-xl bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] text-white font-extrabold text-sm shadow-xs transition-colors inline-flex items-center justify-center gap-2 cursor-pointer"
            >
              <span>Review and accept quote</span>
              <ArrowRight className="w-4 h-4" />
            </button>
            <p className="text-xs text-[#64748B]">
              Valid for 30 days. No account registration or password required.
            </p>
          </div>

          <div className="pt-6 border-t border-[#F1F5F9] text-[11px] text-[#94A3B8] space-y-1">
            <p>MCS Network · UK Nationwide Leisure Vehicle Mobile Servicing</p>
            <p>If you have any questions, you can reply directly to this email.</p>
          </div>
        </div>
      </div>
    </div>
  );
}
