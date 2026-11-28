/**
 * @file src/components/dashboard/request-payout-modal.tsx
 * @description Request Payout modal matching Figma node-id=880-2556.
 */

"use client";

import { useState } from "react";
import { X, AlertCircle } from "lucide-react";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import type { PaymentMethod } from "@/interface/dashboard";

export interface RequestPayoutModalProps {
  isOpen: boolean;
  onClose: () => void;
  availableAmount?: number;
  paymentMethods?: readonly PaymentMethod[];
  onConfirmPayout?: (methodId: string) => void;
}

export function RequestPayoutModal({
  isOpen,
  onClose,
  availableAmount = 0.0,
  paymentMethods = [],
  onConfirmPayout,
}: RequestPayoutModalProps) {
  const [selectedMethodId, setSelectedMethodId] = useState<string>(
    paymentMethods[0]?.id || ""
  );

  if (!isOpen) return null;

  const handleConfirm = () => {
    if (paymentMethods.length === 0 || availableAmount <= 0) return;
    onConfirmPayout?.(selectedMethodId || paymentMethods[0]?.id || "");
    onClose();
  };

  const hasPaymentMethods = paymentMethods.length > 0;
  const canPayout = hasPaymentMethods && availableAmount > 0;

  return (
    <div
      role="dialog"
      aria-modal="true"
      className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 animate-in fade-in duration-200"
      onClick={onClose}
    >
      <div
        className="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 max-w-[480px] w-full shadow-2xl animate-in zoom-in-95 duration-200"
        onClick={(e) => e.stopPropagation()}
      >
        {/* Header */}
        <div className="flex items-center justify-between pb-4">
          <h2 className="text-xl font-bold text-[#111113]">Request Payout</h2>
          <button
            type="button"
            onClick={onClose}
            aria-label="Close modal"
            className="w-8 h-8 rounded-full flex items-center justify-center text-slate-400 hover:text-[#111113] hover:bg-slate-100 transition-colors"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Available Amount Chip */}
        <div className="bg-[#eaf8ee] rounded-2xl p-5 my-5">
          <p className="text-xs font-medium text-slate-600">
            Available for payout
          </p>
          <p className="text-3xl font-black text-[#111113] mt-1 tracking-tight">
            £{availableAmount.toFixed(2)}
          </p>
        </div>

        {/* Bank Account Selection */}
        <div className="space-y-3">
          <p className="text-sm font-bold text-[#111113]">
            Pay out to
          </p>

          {!hasPaymentMethods ? (
            <div className="p-4 rounded-2xl border border-dashed border-amber-300 bg-amber-50/60 flex items-start gap-3">
              <AlertCircle className="w-5 h-5 text-amber-600 shrink-0 mt-0.5" />
              <p className="text-xs text-amber-900 leading-relaxed">
                No bank account on file. Please add your bank details in <span className="font-semibold">Profile &rarr; Settings</span> to request a payout.
              </p>
            </div>
          ) : (
            paymentMethods.map((method) => {
              const isSelected = method.id === (selectedMethodId || paymentMethods[0]?.id);

              return (
                <button
                  key={method.id}
                  type="button"
                  onClick={() => setSelectedMethodId(method.id)}
                  className={cn(
                    "w-full p-4 rounded-2xl border text-left flex items-center gap-3.5 transition-all cursor-pointer",
                    isSelected
                      ? "bg-[#f0faf2] border-[#1c7d2e]"
                      : "bg-white border-slate-200 hover:border-slate-300"
                  )}
                >
                  <div
                    className={cn(
                      "w-5 h-5 rounded-full border flex items-center justify-center transition-all shrink-0",
                      isSelected
                        ? "border-[#1c7d2e] bg-white"
                        : "border-slate-300 bg-white"
                    )}
                  >
                    {isSelected && (
                      <div className="w-2.5 h-2.5 rounded-full bg-[#1c7d2e]" />
                    )}
                  </div>

                  <div className="min-w-0 flex-1">
                    <p className="text-sm font-bold text-[#111113]">
                      {method.name}
                    </p>
                    <p className="text-xs text-[#6b7280] mt-0.5">
                      Account ending •••• {method.accountEnding}
                    </p>
                  </div>
                </button>
              );
            })
          )}
        </div>

        {/* Actions */}
        <div className="flex items-center justify-end gap-3 mt-8">
          <Button
            type="button"
            variant="outline"
            onClick={onClose}
            className="rounded-full px-6 text-sm font-semibold h-11 border-slate-200 text-[#111113] hover:bg-slate-50"
          >
            Cancel
          </Button>

          <Button
            type="button"
            disabled={!canPayout}
            onClick={handleConfirm}
            className="rounded-full px-7 text-sm font-semibold h-11 bg-[#1c7d2e] hover:bg-[#166524] disabled:opacity-50 disabled:cursor-not-allowed text-white shadow-xs transition-colors"
          >
            Confirm Payout
          </Button>
        </div>
      </div>
    </div>
  );
}
