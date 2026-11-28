/**
 * @file src/components/dashboard/repair-quote/screen-05-customer-accept.tsx
 * @description Screen 05: Customer accepts and pays quote matching Figma Flow 3 node 1366-202.
 */

"use client";

import React, { useState } from "react";
import {
  FileText,
  CheckCircle2,
  Lock,
  ChevronDown,
  XCircle,
  CreditCard,
  ShieldCheck,
} from "lucide-react";
import {
  calculateRepairTotals,
  calculatePartSellPrice,
  formatGbp,
  roundToQuarterHour,
  REPAIR_RULES,
} from "@/lib/repair-quote/calculations";
import type { RepairQuoteFullState } from "@/interface/repair-quote";

interface Screen05Props {
  state: RepairQuoteFullState;
  onAcceptAndPay: (signedName: string) => void;
  onDecline: (reason: string) => void;
}

export function Screen05CustomerAccept({
  state,
  onAcceptAndPay,
  onDecline,
}: Screen05Props) {
  const [terms, setTerms] = useState(true);
  const [name, setName] = useState(state.customerName || "Sarah Johnson");
  const [declineReason, setDeclineReason] = useState("");
  const [showDecline, setShowDecline] = useState(false);
  const [isProcessing, setIsProcessing] = useState(false);

  const totals = calculateRepairTotals(state.parts, state.delivery, state.labour);

  const handlePay = (e: React.FormEvent) => {
    e.preventDefault();
    if (!terms || !name.trim()) return;
    setIsProcessing(true);
    setTimeout(() => {
      setIsProcessing(false);
      onAcceptAndPay(name);
    }, 400);
  };

  const handleDeclineSubmit = () => {
    onDecline(declineReason);
  };

  return (
    <div className="w-full max-w-3xl mx-auto space-y-6">
      {/* Title */}
      <div>
        <h1 className="text-2xl sm:text-3xl font-extrabold text-[#0F172A] tracking-tight">
          Your repair quote
        </h1>
        <p className="text-sm text-[#64748B] mt-1">
          Check the details, then accept and pay or decline. No customer account or password needed.
        </p>
      </div>

      {/* Official Paper Quote Card */}
      <div className="p-6 sm:p-8 rounded-2xl bg-white border border-[#CBD5E1] shadow-md space-y-6">
        {/* Document Header */}
        <div className="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[#E2E8F0]">
          <div>
            <span className="text-xs font-bold text-[#64748B] uppercase tracking-wider block">
              Official Repair Quote
            </span>
            <span className="text-xl font-extrabold text-[#0F172A]">
              Quote Q-20487-{state.version}
            </span>
            <p className="text-xs text-[#64748B] mt-0.5">
              {state.vehicleName} · Prepared by {state.assignedEngineer}
            </p>
          </div>

          <div className="text-right">
            <span className="inline-block px-3 py-1 rounded-xl bg-[#15803D] text-white font-extrabold text-xs shadow-xs mb-1">
              MCS
            </span>
            <p className="text-[11px] font-semibold text-[#64748B]">
              Valid for 30 days
            </p>
          </div>
        </div>

        {/* Itemized Table */}
        <div className="space-y-3">
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead>
                <tr className="border-b border-[#E2E8F0] text-[#64748B] font-bold">
                  <th className="pb-2">Description</th>
                  <th className="pb-2 text-right">Amount</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[#F1F5F9]">
                {/* Parts */}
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

                {/* Delivery */}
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

                {/* Labour */}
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
          </div>

          {/* Subtotals & Totals Table */}
          <div className="pt-3 border-t border-[#E2E8F0] space-y-2 text-xs">
            <div className="flex justify-between text-[#64748B]">
              <span>Parts & Materials</span>
              <span className="font-semibold text-[#0F172A]">{formatGbp(totals.partsSell)}</span>
            </div>
            {totals.deliveryCost > 0 && (
              <div className="flex justify-between text-[#64748B]">
                <span>Carriage / Delivery</span>
                <span className="font-semibold text-[#0F172A]">{formatGbp(totals.deliveryCost)}</span>
              </div>
            )}
            <div className="flex justify-between text-[#64748B]">
              <span>Labour ({totals.labourHours} hrs)</span>
              <span className="font-semibold text-[#0F172A]">{formatGbp(totals.labourTotal)}</span>
            </div>
            <div className="flex justify-between text-[#64748B]">
              <span>VAT ({REPAIR_RULES.vatRatePercent}%)</span>
              <span className="font-semibold text-[#0F172A]">{formatGbp(totals.vatAmount)}</span>
            </div>
            <div className="pt-2 border-t border-[#E2E8F0] flex justify-between text-base font-extrabold text-[#0F172A]">
              <span>Total to pay</span>
              <span className="text-[#15803D]">{formatGbp(totals.quoteTotal)}</span>
            </div>
          </div>
        </div>

        {/* Accept Form */}
        <form onSubmit={handlePay} className="pt-6 border-t border-[#E2E8F0] space-y-4">
          <h3 className="text-base font-extrabold text-[#0F172A]">
            Accept this quote
          </h3>

          <label className="flex items-center gap-2.5 cursor-pointer select-none">
            <input
              type="checkbox"
              checked={terms}
              onChange={(e) => setTerms(e.target.checked)}
              required
              className="w-4 h-4 rounded text-[#15803D] accent-[#15803D] cursor-pointer"
            />
            <span className="text-xs font-semibold text-[#0F172A]">
              I accept the quote terms and authorize MCS Network to proceed
            </span>
          </label>

          <div className="space-y-1.5">
            <label className="block text-xs font-bold text-[#0F172A]">
              Type your full name to sign
            </label>
            <input
              type="text"
              value={name}
              onChange={(e) => setName(e.target.value)}
              required
              placeholder="e.g. Sarah Johnson"
              className="w-full h-11 px-3.5 rounded-xl border border-[#CBD5E1] bg-white text-sm font-semibold text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
            />
          </div>

          <button
            type="submit"
            disabled={!terms || !name.trim() || isProcessing}
            className="w-full h-12 rounded-xl bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] text-white font-extrabold text-sm shadow-xs transition-colors flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
          >
            <CreditCard className="w-4 h-4" />
            <span>
              {isProcessing
                ? "Processing Stripe Hosted Checkout..."
                : `Accept and pay ${formatGbp(totals.quoteTotal)}`}
            </span>
          </button>
        </form>

        {/* Decline quote accordion */}
        <div className="pt-4 border-t border-[#F1F5F9]">
          <button
            type="button"
            onClick={() => setShowDecline(!showDecline)}
            className="flex items-center gap-2 text-xs font-bold text-[#64748B] hover:text-red-600 transition-colors cursor-pointer"
          >
            <ChevronDown
              className={`w-4 h-4 transition-transform ${showDecline ? "rotate-180" : ""}`}
            />
            <span>Decline this quote</span>
          </button>

          {showDecline && (
            <div className="mt-3 p-4 rounded-xl bg-[#FEF2F2] border border-[#FECACA] space-y-3">
              <label className="block text-xs font-bold text-[#991B1B]">
                Reason for declining (optional)
              </label>
              <textarea
                value={declineReason}
                onChange={(e) => setDeclineReason(e.target.value)}
                rows={2}
                placeholder="e.g. Vehicle booked for trading in / postponing repairs..."
                className="w-full p-2.5 rounded-lg border border-[#FCA5A5] bg-white text-xs text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-red-500"
              />
              <button
                type="button"
                onClick={handleDeclineSubmit}
                className="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white font-bold text-xs transition-colors cursor-pointer"
              >
                Decline quote
              </button>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
