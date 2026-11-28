/**
 * @file src/components/dashboard/repair-quote/screen-03-quote-builder.tsx
 * @description Screen 03: Certified Engineer builds the quote matching Figma Flow 3 node 1366-202.
 * Includes interactive parts/labour line items, automatic 25%/50% tiered markup, live calculation engine,
 * and prominent engineer earnings pot.
 */

"use client";

import React, { useState } from "react";
import { calculateRepairTotals } from "@/lib/repair-quote/calculations";
import type {
  RepairQuoteFullState,
  RepairPartLine,
  RepairLabourLine,
  RepairDeliveryLine,
} from "@/interface/repair-quote";
import { PartsSection } from "./quote-builder/parts-section";
import { DeliverySection } from "./quote-builder/delivery-section";
import { LabourSection } from "./quote-builder/labour-section";
import { QuoteSummarySidebar } from "./quote-builder/quote-summary-sidebar";

interface Screen03Props {
  state: RepairQuoteFullState;
  onSendQuote: (data: {
    parts: RepairPartLine[];
    delivery: RepairDeliveryLine[];
    labour: RepairLabourLine[];
  }) => void;
}

export function Screen03QuoteBuilder({ state, onSendQuote }: Screen03Props) {
  const [parts, setParts] = useState<RepairPartLine[]>(state.parts);
  const [delivery, setDelivery] = useState<RepairDeliveryLine[]>(state.delivery);
  const [labour, setLabour] = useState<RepairLabourLine[]>(state.labour);

  // Live recalculations
  const totals = calculateRepairTotals(parts, delivery, labour);

  // Part actions
  const handleAddPart = () => {
    setParts((prev) => [
      ...prev,
      {
        id: `part-${Date.now()}`,
        description: "",
        cost: 0,
        receiptAdded: false,
      },
    ]);
  };

  const handleUpdatePart = (
    id: string,
    field: "description" | "cost" | "receiptAdded",
    value: string | number | boolean
  ) => {
    setParts((prev) =>
      prev.map((p) => (p.id === id ? { ...p, [field]: value } : p))
    );
  };

  const handleRemovePart = (id: string) => {
    setParts((prev) => prev.filter((p) => p.id !== id));
  };

  // Labour actions
  const handleAddLabour = () => {
    setLabour((prev) => [
      ...prev,
      {
        id: `labour-${Date.now()}`,
        description: "",
        hours: 1.0,
      },
    ]);
  };

  const handleUpdateLabour = (
    id: string,
    field: "description" | "hours",
    value: string | number
  ) => {
    setLabour((prev) =>
      prev.map((l) => (l.id === id ? { ...l, [field]: value } : l))
    );
  };

  const handleRemoveLabour = (id: string) => {
    setLabour((prev) => prev.filter((l) => l.id !== id));
  };

  // Delivery actions
  const handleUpdateDelivery = (
    field: "description" | "cost",
    value: string | number
  ) => {
    setDelivery((prev) => [{ ...prev[0], [field]: value }]);
  };

  // Add sample lines from failed inspection
  const handleAddFailedInspectionLines = () => {
    setParts((prev) => [
      ...prev,
      {
        id: `part-fail-${Date.now()}`,
        description: "LPG 30mbar bulkhead regulator (Truma)",
        cost: 64.0,
        receiptAdded: false,
      },
    ]);
    setLabour((prev) => [
      ...prev,
      {
        id: `labour-fail-${Date.now()}`,
        description:
          "Replace gas regulator and carry out 5-minute pressure drop tightness check",
        hours: 1.25,
      },
    ]);
  };

  const handleSend = () => {
    onSendQuote({ parts, delivery, labour });
  };

  return (
    <div className="w-full space-y-6">
      {/* Header bar matching Figma */}
      <div className="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E2E8F0]">
        <div className="flex items-center gap-3">
          <span className="w-9 h-9 rounded-xl bg-[#15803D] text-white flex items-center justify-center font-extrabold text-xs shadow-xs">
            MCS
          </span>
          <div>
            <h1 className="text-xl sm:text-2xl font-extrabold text-[#0F172A] tracking-tight">
              Repair quote: {state.vehicleName}
            </h1>
            <p className="text-xs text-[#64748B]">
              Job {state.jobReference} · {state.vehicleName} · {state.customerName} · Version {state.version}
            </p>
          </div>
        </div>

        <span className="text-xs font-extrabold px-3 py-1 rounded-full bg-[#F1F5F9] border border-[#CBD5E1] text-[#475569]">
          Status: {state.status}
        </span>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {/* Left Column: Line Items Builder (7 cols) */}
        <div className="lg:col-span-7 space-y-5">
          <PartsSection
            parts={parts}
            onAddPart={handleAddPart}
            onUpdatePart={handleUpdatePart}
            onRemovePart={handleRemovePart}
          />

          <DeliverySection
            delivery={delivery[0]}
            onUpdateDelivery={handleUpdateDelivery}
          />

          <LabourSection
            labour={labour}
            onAddLabour={handleAddLabour}
            onAddFailedInspectionLines={handleAddFailedInspectionLines}
            onUpdateLabour={handleUpdateLabour}
            onRemoveLabour={handleRemoveLabour}
          />
        </div>

        {/* Right Column: Quote Summary & Engineer Earnings Pot (5 cols) */}
        <QuoteSummarySidebar
          parts={parts}
          totals={totals}
          onSendQuote={handleSend}
        />
      </div>
    </div>
  );
}
