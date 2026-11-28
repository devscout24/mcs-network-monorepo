/**
 * @file src/components/dashboard/repair-quote/screen-06-mcs-parts-email.tsx
 * @description Screen 06: Operational email dispatched to MCS Platform operators to order trade parts matching Figma Flow 3 node 1366-202.
 */

"use client";

import React from "react";
import { Mail, Package, ArrowRight, CheckCircle2 } from "lucide-react";
import { calculateRepairTotals, formatGbp } from "@/lib/repair-quote/calculations";
import type { RepairQuoteFullState } from "@/interface/repair-quote";

interface Screen06Props {
  state: RepairQuoteFullState;
  onProceedToInvoice: () => void;
}

export function Screen06McsPartsEmail({
  state,
  onProceedToInvoice,
}: Screen06Props) {
  const totals = calculateRepairTotals(state.parts, state.delivery, state.labour);

  return (
    <div className="w-full max-w-2xl mx-auto space-y-6">
      <div className="text-center space-y-1">
        <span className="text-xs font-bold text-[#15803D] uppercase tracking-wider">
          Automated Back-Office Dispatch
        </span>
        <h1 className="text-xl sm:text-2xl font-extrabold text-[#0F172A]">
          Email to MCS Network Ops
        </h1>
        <p className="text-xs sm:text-sm text-[#64748B]">
          Sent automatically the instant the customer authorizes payment.
        </p>
      </div>

      {/* Styled Email Card */}
      <div className="rounded-2xl border border-[#CBD5E1] bg-white shadow-md overflow-hidden">
        {/* Email Client Header */}
        <div className="px-5 py-3 bg-[#F1F5F9] border-b border-[#E2E8F0] flex items-center justify-between text-xs text-[#64748B]">
          <div className="flex items-center gap-2">
            <Mail className="w-4 h-4 text-[#15803D]" />
            <span>To: <strong>MCS Parts Dept &lt;parts@mcsnetwork.co.uk&gt;</strong></span>
          </div>
          <span className="inline-flex items-center gap-1 text-[#15803D] font-bold">
            <CheckCircle2 className="w-3.5 h-3.5" />
            <span>Payment captured</span>
          </span>
        </div>

        {/* Navy Header */}
        <div className="px-6 py-6 bg-[#0F172A] text-white flex items-center justify-between">
          <span className="text-base font-extrabold tracking-tight uppercase">
            MCS NETWORK
          </span>
          <span className="text-xs font-bold px-2.5 py-1 rounded-md bg-[#1E293B] text-slate-300">
            Internal Operations
          </span>
        </div>

        {/* Email Content */}
        <div className="p-6 sm:p-8 space-y-6">
          <div>
            <div className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-[#FEF3C7] text-[#92400E] font-extrabold text-[11px] mb-2">
              <Package className="w-3.5 h-3.5" />
              <span>Action required: Order trade parts</span>
            </div>
            <h2 className="text-xl font-extrabold text-[#0F172A]">
              Quote Q-20487-{state.version} paid: order the parts
            </h2>
            <p className="text-xs text-[#64748B] mt-1">
              Job: <strong>{state.jobReference}</strong> · {state.vehicleName} · {state.customerName} · Assigned: {state.assignedEngineer}
            </p>
          </div>

          <p className="text-sm text-[#475569] leading-relaxed">
            The customer has accepted Quote Q-20487-{state.version} and authorized payment of <strong>{formatGbp(totals.quoteTotal)}</strong>. Please order the following items from the central account:
          </p>

          {/* Parts To Order Table */}
          <div className="border border-[#E2E8F0] rounded-xl overflow-hidden">
            <table className="w-full text-left text-xs">
              <thead className="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[#64748B] font-bold">
                <tr>
                  <th className="p-3">Required Item / Part</th>
                  <th className="p-3 text-right">Trade Cost (ex. VAT)</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[#F1F5F9]">
                {state.parts.map((p) => (
                  <tr key={p.id}>
                    <td className="p-3 font-semibold text-[#0F172A]">{p.description}</td>
                    <td className="p-3 text-right font-bold text-[#0F172A]">
                      {formatGbp(p.cost)} + VAT
                    </td>
                  </tr>
                ))}
                {state.delivery.map((d, i) => (
                  <tr key={i}>
                    <td className="p-3 font-semibold text-[#0F172A]">{d.description}</td>
                    <td className="p-3 text-right font-bold text-[#0F172A]">
                      {formatGbp(d.cost)} + VAT
                    </td>
                  </tr>
                ))}
              </tbody>
              <tfoot className="bg-[#F8FAFC] border-t border-[#E2E8F0]">
                <tr>
                  <td className="p-3 font-bold text-[#0F172A]">Total to order from supplier</td>
                  <td className="p-3 text-right font-extrabold text-[#15803D]">
                    {formatGbp(totals.partsCost + totals.deliveryCost)} + VAT
                  </td>
                </tr>
              </tfoot>
            </table>
          </div>

          <div className="pt-2 flex flex-col sm:flex-row items-center justify-between gap-4">
            <span className="text-xs text-[#64748B]">
              Repair schedule: <strong>{state.booking.mode === "same" ? "Same visit" : state.booking.date}</strong>
            </span>

            <button
              type="button"
              onClick={onProceedToInvoice}
              className="w-full sm:w-auto px-6 h-11 rounded-xl bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] text-white font-extrabold text-xs shadow-xs transition-colors inline-flex items-center justify-center gap-2 cursor-pointer"
            >
              <span>View Customer Invoice</span>
              <ArrowRight className="w-4 h-4" />
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
