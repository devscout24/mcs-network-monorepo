"use client";

import React from "react";
import { Plus, Trash2, FileCheck } from "lucide-react";
import {
  calculatePartMarkupPercent,
  calculatePartSellPrice,
  formatGbp,
  REPAIR_RULES,
} from "@/lib/repair-quote/calculations";
import type { RepairPartLine } from "@/interface/repair-quote";

interface PartsSectionProps {
  parts: RepairPartLine[];
  onAddPart: () => void;
  onUpdatePart: (
    id: string,
    field: "description" | "cost" | "receiptAdded",
    value: string | number | boolean
  ) => void;
  onRemovePart: (id: string) => void;
}

export function PartsSection({
  parts,
  onAddPart,
  onUpdatePart,
  onRemovePart,
}: PartsSectionProps) {
  return (
    <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h2 className="text-base font-extrabold text-[#0F172A]">Parts</h2>
          <p className="text-xs text-[#64748B] mt-0.5">
            Type the part and what it cost you before VAT. The platform adds{" "}
            {REPAIR_RULES.markupHighTierPercent}% for the customer price, or{" "}
            {REPAIR_RULES.markupLowTierPercent}% when under{" "}
            {formatGbp(REPAIR_RULES.markupThreshold)}.
          </p>
        </div>
      </div>

      <div className="space-y-3">
        {parts.map((p) => {
          const markupPct = calculatePartMarkupPercent(p.cost);
          const sellPrice = calculatePartSellPrice(p.cost);

          return (
            <div
              key={p.id}
              className="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-2.5 transition-all"
            >
              <div className="flex items-center gap-2">
                <input
                  type="text"
                  value={p.description}
                  onChange={(e) =>
                    onUpdatePart(p.id, "description", e.target.value)
                  }
                  placeholder="Part description, e.g. Whale Watermaster pump"
                  className="flex-1 h-10 px-3 rounded-lg border border-[#CBD5E1] bg-white text-xs font-semibold text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
                />
                <button
                  type="button"
                  onClick={() => onRemovePart(p.id)}
                  className="w-10 h-10 rounded-lg flex items-center justify-center text-[#94A3B8] hover:text-red-600 hover:bg-red-50 transition-colors shrink-0 cursor-pointer"
                  title="Remove part"
                >
                  <Trash2 className="w-4 h-4" />
                </button>
              </div>

              <div className="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-[#EDF1F3]">
                <div className="flex items-center gap-2">
                  <span className="text-xs font-bold text-[#64748B]">
                    Trade cost:
                  </span>
                  <div className="relative">
                    <span className="absolute left-2.5 top-2 text-xs font-bold text-[#64748B]">
                      £
                    </span>
                    <input
                      type="number"
                      min="0"
                      step="0.01"
                      value={p.cost || ""}
                      onChange={(e) =>
                        onUpdatePart(
                          p.id,
                          "cost",
                          parseFloat(e.target.value) || 0
                        )
                      }
                      placeholder="0.00"
                      className="w-24 h-8 pl-6 pr-2 rounded-md border border-[#CBD5E1] bg-white text-xs font-bold text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
                    />
                  </div>
                  <span className="text-[11px] font-bold text-[#15803D] bg-[#DCFCE7] px-2 py-0.5 rounded-md">
                    +{markupPct}% markup
                  </span>
                </div>

                <div className="flex items-center gap-3">
                  <button
                    type="button"
                    onClick={() =>
                      onUpdatePart(p.id, "receiptAdded", !p.receiptAdded)
                    }
                    className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-bold border transition-colors cursor-pointer ${
                      p.receiptAdded
                        ? "bg-[#DCFCE7] border-[#86EFAC] text-[#15803D]"
                        : "bg-white border-[#CBD5E1] text-[#64748B] hover:bg-slate-50"
                    }`}
                  >
                    <FileCheck className="w-3.5 h-3.5" />
                    <span>{p.receiptAdded ? "Receipt attached" : "Add receipt"}</span>
                  </button>

                  <span className="text-xs font-extrabold text-[#0F172A]">
                    Customer: {formatGbp(sellPrice)}
                  </span>
                </div>
              </div>
            </div>
          );
        })}
      </div>

      <button
        type="button"
        onClick={onAddPart}
        className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-bold text-[#0F172A] transition-colors cursor-pointer"
      >
        <Plus className="w-3.5 h-3.5" />
        <span>Add a part</span>
      </button>
    </div>
  );
}
