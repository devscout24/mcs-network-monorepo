"use client";

import React, { useState } from "react";
import { Send, ChevronDown } from "lucide-react";
import { formatGbp, REPAIR_RULES, calculateRepairTotals } from "@/lib/repair-quote/calculations";
import type { RepairPartLine } from "@/interface/repair-quote";

interface QuoteSummarySidebarProps {
  parts: RepairPartLine[];
  totals: ReturnType<typeof calculateRepairTotals>;
  onSendQuote: () => void;
}

export function QuoteSummarySidebar({
  parts,
  totals,
  onSendQuote,
}: QuoteSummarySidebarProps) {
  const [showMoneySplit, setShowMoneySplit] = useState(false);

  return (
    <div className="lg:col-span-5 space-y-5 lg:sticky lg:top-4">
      {/* Quote Summary Table */}
      <div className="p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
        <h2 className="text-base font-extrabold text-[#0F172A] pb-2 border-b border-[#F1F5F9]">
          Quote summary
        </h2>

        <div className="space-y-2.5 text-xs">
          <div className="flex items-center justify-between text-[#64748B]">
            <span>
              Parts ({parts.length} item{parts.length !== 1 ? "s" : ""})
            </span>
            <span className="font-bold text-[#0F172A]">
              {formatGbp(totals.partsSell)}
            </span>
          </div>

          {totals.deliveryCost > 0 && (
            <div className="flex items-center justify-between text-[#64748B]">
              <span>Delivery (before VAT)</span>
              <span className="font-bold text-[#0F172A]">
                {formatGbp(totals.deliveryCost)}
              </span>
            </div>
          )}

          <div className="flex items-center justify-between text-[#64748B]">
            <span>
              Labour ({totals.labourHours} h at{" "}
              {formatGbp(REPAIR_RULES.labourRatePerHour)})
            </span>
            <span className="font-bold text-[#0F172A]">
              {formatGbp(totals.labourTotal)}
            </span>
          </div>

          <div className="flex items-center justify-between text-[#64748B]">
            <span>VAT ({REPAIR_RULES.vatRatePercent}%)</span>
            <span className="font-bold text-[#0F172A]">
              {formatGbp(totals.vatAmount)}
            </span>
          </div>

          <div className="pt-3 border-t border-[#E2E8F0] flex items-center justify-between text-sm font-extrabold text-[#0F172A]">
            <span>Total Quote</span>
            <span className="text-base text-[#15803D]">
              {formatGbp(totals.quoteTotal)}
            </span>
          </div>
        </div>
      </div>

      {/* Engineer Earnings Card matching Figma node 1366-202 */}
      <div className="p-6 rounded-2xl bg-[#F0FDF4] border border-[#86EFAC] shadow-xs space-y-3">
        <span className="block text-xs font-bold uppercase tracking-wider text-[#15803D]">
          Your earnings on this job
        </span>

        <div className="flex items-baseline gap-2">
          <span className="text-3xl font-extrabold text-[#15803D]">
            {formatGbp(totals.engineerTotalEarnings)}
          </span>
        </div>

        <p className="text-xs text-[#166534] leading-relaxed">
          Includes <strong>{formatGbp(totals.engineerPartsShare)}</strong> (10%
          parts share) +{" "}
          <strong>{formatGbp(totals.engineerLabourShare)}</strong> (labour after
          the {REPAIR_RULES.platformFeePercent}% fee). Held in your job pot
          until MCS signs off.
        </p>
      </div>

      {/* How the money splits accordion */}
      <div className="p-4 rounded-xl bg-white border border-[#E2E8F0] text-xs">
        <button
          type="button"
          onClick={() => setShowMoneySplit(!showMoneySplit)}
          className="w-full flex items-center justify-between font-bold text-[#0F172A] cursor-pointer"
        >
          <span>How the customer payment is split</span>
          <ChevronDown
            className={`w-4 h-4 text-[#64748B] transition-transform ${
              showMoneySplit ? "rotate-180" : ""
            }`}
          />
        </button>

        {showMoneySplit && (
          <div className="mt-3 pt-3 border-t border-[#F1F5F9] space-y-2 text-[#64748B]">
            <div className="flex justify-between">
              <span>Supplier trade cost:</span>
              <span className="font-semibold text-[#0F172A]">
                {formatGbp(totals.partsCost + totals.deliveryCost)}
              </span>
            </div>
            <div className="flex justify-between">
              <span>Engineer total earnings:</span>
              <span className="font-semibold text-[#15803D]">
                {formatGbp(totals.engineerTotalEarnings)}
              </span>
            </div>
            <div className="flex justify-between">
              <span>MCS platform margin:</span>
              <span className="font-semibold text-[#0F172A]">
                {formatGbp(totals.mcsPlatformKeeps)}
              </span>
            </div>
            <div className="flex justify-between">
              <span>VAT collected:</span>
              <span className="font-semibold text-[#0F172A]">
                {formatGbp(totals.vatAmount)}
              </span>
            </div>
          </div>
        )}
      </div>

      {/* Primary Action Button */}
      <button
        type="button"
        onClick={onSendQuote}
        className="w-full h-12 rounded-xl bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] text-white font-extrabold text-sm shadow-xs transition-colors flex items-center justify-center gap-2 cursor-pointer"
      >
        <Send className="w-4 h-4" />
        <span>Send quote to customer</span>
      </button>
      <p className="text-[11px] text-[#64748B] text-center">
        The customer receives a link by email. MCS does not need to approve it
        first.
      </p>
    </div>
  );
}
