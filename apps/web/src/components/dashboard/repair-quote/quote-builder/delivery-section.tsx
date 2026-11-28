"use client";

import React from "react";
import { Truck } from "lucide-react";
import type { RepairDeliveryLine } from "@/interface/repair-quote";

interface DeliverySectionProps {
  delivery: RepairDeliveryLine | undefined;
  onUpdateDelivery: (field: "description" | "cost", value: string | number) => void;
}

export function DeliverySection({
  delivery,
  onUpdateDelivery,
}: DeliverySectionProps) {
  return (
    <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-3">
      <div>
        <h2 className="text-base font-extrabold text-[#0F172A] flex items-center gap-2">
          <Truck className="w-4 h-4 text-[#15803D]" />
          <span>Delivery of parts</span>
        </h2>
        <p className="text-xs text-[#64748B] mt-0.5">
          Carriage charged by the supplier. Added before VAT, with no markup.
        </p>
      </div>

      <div className="flex flex-col sm:flex-row items-center gap-3 p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
        <input
          type="text"
          value={delivery?.description || ""}
          onChange={(e) => onUpdateDelivery("description", e.target.value)}
          placeholder="Delivery description, e.g. Next day courier"
          className="flex-1 w-full sm:w-auto h-10 px-3 rounded-lg border border-[#CBD5E1] bg-white text-xs font-semibold text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
        />

        <div className="flex items-center gap-2 w-full sm:w-auto justify-end">
          <span className="text-xs font-bold text-[#64748B]">Cost:</span>
          <div className="relative">
            <span className="absolute left-2.5 top-2 text-xs font-bold text-[#64748B]">
              £
            </span>
            <input
              type="number"
              min="0"
              step="0.01"
              value={delivery?.cost || ""}
              onChange={(e) =>
                onUpdateDelivery("cost", parseFloat(e.target.value) || 0)
              }
              placeholder="0.00"
              className="w-24 h-8 pl-6 pr-2 rounded-md border border-[#CBD5E1] bg-white text-xs font-bold text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]"
            />
          </div>
        </div>
      </div>
    </div>
  );
}
