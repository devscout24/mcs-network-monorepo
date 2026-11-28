/**
 * @file src/components/dashboard/repair-quote/screen-07-customer-invoice.tsx
 * @description Screen 07: Customer paid invoice matching Figma Flow 3 node 1366-202.
 */

"use client";

import React from "react";
import { CheckCircle2, Printer, ArrowRight, ShieldCheck } from "lucide-react";
import {
  calculateRepairTotals,
  calculatePartSellPrice,
  formatGbp,
  roundToQuarterHour,
  REPAIR_RULES,
} from "@/lib/repair-quote/calculations";
import type { RepairQuoteFullState } from "@/interface/repair-quote";

interface Screen07Props {
  state: RepairQuoteFullState;
  onProceedToBookWork: () => void;
}

export function Screen07CustomerInvoice({
  state,
  onProceedToBookWork,
}: Screen07Props) {
  const totals = calculateRepairTotals(state.parts, state.delivery, state.labour);

  const handlePrint = () => {
    window.print();
  };

  return (
    <div className="w-full max-w-3xl mx-auto space-y-6">
      {/* Title & Status */}
      <div className="flex flex-wrap items-center justify-between gap-3 pb-2 border-b border-[#E2E8F0]">
        <div>
          <h1 className="text-2xl sm:text-3xl font-extrabold text-[#0F172A] tracking-tight">
            Your invoice
          </h1>
          <p className="text-sm text-[#64748B] mt-0.5">
            Issued automatically upon quote acceptance. Keep for your vehicle service records.
          </p>
        </div>

        <div className="flex items-center gap-2.5">
          <button
            type="button"
            onClick={handlePrint}
            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-bold text-[#0F172A] transition-colors cursor-pointer"
          >
            <Printer className="w-4 h-4 text-[#64748B]" />
            <span>Print / PDF</span>
          </button>

          <span className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#DCFCE7] border border-[#86EFAC] text-xs font-extrabold text-[#15803D]">
            <CheckCircle2 className="w-4 h-4 text-[#15803D]" />
            <span>PAID</span>
          </span>
        </div>
      </div>

      {/* Official Paper Invoice Document */}
      <div className="p-6 sm:p-8 rounded-2xl bg-white border border-[#CBD5E1] shadow-md space-y-6">
        {/* Invoice Header */}
        <div className="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[#E2E8F0]">
          <div>
            <span className="text-xs font-bold text-[#64748B] uppercase tracking-wider block">
              VAT Invoice
            </span>
            <span className="text-xl font-extrabold text-[#0F172A]">
              Invoice INV-20487-{state.version}
            </span>
            <p className="text-xs text-[#64748B] mt-0.5">
              Customer: <strong>{state.customerName}</strong> · Vehicle: {state.vehicleName}
            </p>
          </div>

          <div className="text-right">
            <span className="inline-block px-3 py-1 rounded-xl bg-[#15803D] text-white font-extrabold text-xs shadow-xs mb-1">
              MCS
            </span>
            <p className="text-[11px] font-semibold text-[#64748B]">
              Date: {new Date().toLocaleDateString("en-GB")}
            </p>
          </div>
        </div>

        {/* Invoice Table */}
        <div className="space-y-3">
          <table className="w-full text-left text-xs">
            <thead>
              <tr className="border-b border-[#E2E8F0] text-[#64748B] font-bold">
                <th className="pb-2">Description</th>
                <th className="pb-2 text-right">Amount</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[#F1F5F9]">
              {state.parts.map((p) => (
                <tr key={p.id}>
                  <td className="py-2.5 font-semibold text-[#0F172A]">
                    {p.description} <span className="text-[#64748B] text-[11px] font-normal">(Part)</span>
                  </td>
                  <td className="py-2.5 text-right font-bold text-[#0F172A]">
                    {formatGbp(calculatePartSellPrice(p.cost))}
                  </td>
                </tr>
              ))}

              {state.delivery.map((d, idx) => (
                <tr key={idx}>
                  <td className="py-2.5 font-semibold text-[#0F172A]">
                    {d.description} <span className="text-[#64748B] text-[11px] font-normal">(Carriage before VAT)</span>
                  </td>
                  <td className="py-2.5 text-right font-bold text-[#0F172A]">
                    {formatGbp(d.cost)}
                  </td>
                </tr>
              ))}

              {state.labour.map((l) => (
                <tr key={l.id}>
                  <td className="py-2.5 font-semibold text-[#0F172A]">
                    {l.description} <span className="text-[#64748B] text-[11px] font-normal">({l.hours} hrs @ {formatGbp(REPAIR_RULES.labourRatePerHour)}/hr)</span>
                  </td>
                  <td className="py-2.5 text-right font-bold text-[#0F172A]">
                    {formatGbp(roundToQuarterHour(l.hours) * REPAIR_RULES.labourRatePerHour)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>

          {/* Subtotals & VAT Breakdown */}
          <div className="pt-3 border-t border-[#E2E8F0] space-y-2 text-xs">
            <div className="flex justify-between text-[#64748B]">
              <span>Subtotal (Net)</span>
              <span className="font-semibold text-[#0F172A]">
                {formatGbp(totals.partsSell + totals.deliveryCost + totals.labourTotal)}
              </span>
            </div>
            <div className="flex justify-between text-[#64748B]">
              <span>VAT ({REPAIR_RULES.vatRatePercent}%)</span>
              <span className="font-semibold text-[#0F172A]">{formatGbp(totals.vatAmount)}</span>
            </div>
            <div className="pt-2 border-t border-[#E2E8F0] flex justify-between text-base font-extrabold text-[#0F172A]">
              <span>Total Paid</span>
              <span className="text-[#15803D]">{formatGbp(totals.quoteTotal)}</span>
            </div>
          </div>
        </div>

        {/* Payment Confirmation Footer */}
        <div className="p-4 rounded-xl bg-[#F0FDF4] border border-[#86EFAC] flex items-center justify-between text-xs">
          <div className="flex items-center gap-2">
            <ShieldCheck className="w-5 h-5 text-[#15803D] shrink-0" />
            <span className="text-[#166534] font-bold">
              Payment confirmed via Stripe Hosted Checkout
            </span>
          </div>
          <span className="text-[11px] text-[#64748B]">
            Status: Captured & Settled
          </span>
        </div>

        {/* Action Button: Continue as Engineer */}
        <div className="pt-2 flex justify-end">
          <button
            type="button"
            onClick={onProceedToBookWork}
            className="w-full sm:w-auto px-6 h-11 rounded-xl bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] text-white font-extrabold text-xs shadow-xs transition-colors inline-flex items-center justify-center gap-2 cursor-pointer"
          >
            <span>Continue as engineer: book the work</span>
            <ArrowRight className="w-4 h-4" />
          </button>
        </div>
      </div>
    </div>
  );
}
