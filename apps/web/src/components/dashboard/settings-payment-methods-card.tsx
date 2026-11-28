/**
 * @file src/components/dashboard/settings-payment-methods-card.tsx
 * @description Payment methods card for Settings matching Figma node-id=777-3880.
 */

import { Plus, CreditCard } from "lucide-react";
import { cn } from "@/lib/utils";
import type { PaymentMethod } from "@/interface/dashboard";

export interface SettingsPaymentMethodsCardProps {
  paymentMethods?: readonly PaymentMethod[];
  onSetDefault?: (methodId: string) => void;
  onAddPaymentMethod?: () => void;
  className?: string;
}

export function SettingsPaymentMethodsCard({
  paymentMethods = [],
  onSetDefault,
  onAddPaymentMethod,
  className,
}: SettingsPaymentMethodsCardProps) {
  return (
    <div className={cn("bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs space-y-4", className)}>
      <h3 className="text-base font-bold text-[#111113]">
        Payment Methods
      </h3>

      <div className="space-y-3">
        {paymentMethods.length === 0 ? (
          <div className="p-6 rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 flex flex-col items-center justify-center text-center">
            <div className="w-10 h-10 rounded-full bg-white border border-slate-200 flex items-center justify-center text-slate-500 mb-2">
              <CreditCard className="w-5 h-5" />
            </div>
            <p className="text-xs font-semibold text-[#111113]">No payment methods on file</p>
            <p className="text-xs text-[#6b7280] mt-1 max-w-xs">
              Add your bank account details below to request payout withdrawals for completed jobs.
            </p>
          </div>
        ) : (
          paymentMethods.map((method) => (
            <div
              key={method.id}
              className={cn(
                "p-4 sm:p-5 rounded-2xl border flex items-center justify-between gap-4 transition-all",
                method.isDefault
                  ? "border-[#1c7d2e] bg-[#f0faf2]"
                  : "border-slate-200 bg-white hover:border-slate-300"
              )}
            >
              <div>
                <p className="text-sm font-bold text-[#111113]">
                  {method.name}
                </p>
                <p className="text-xs text-[#6b7280] mt-0.5">
                  Account ending •••• {method.accountEnding}
                </p>
              </div>

              {method.isDefault ? (
                <span className="px-3 py-1 rounded-full text-xs font-semibold bg-[#1c7d2e] text-white shadow-2xs">
                  Default
                </span>
              ) : (
                <button
                  type="button"
                  onClick={() => onSetDefault?.(method.id)}
                  className="text-xs font-semibold text-[#1c7d2e] hover:underline cursor-pointer"
                >
                  Set as Default
                </button>
              )}
            </div>
          ))
        )}

        {/* Add Payment Method Button matching Figma 777:3898 */}
        <button
          type="button"
          onClick={onAddPaymentMethod}
          className="w-full py-3.5 rounded-2xl border border-slate-200 bg-[#f9fafb] hover:bg-slate-100 flex items-center justify-center gap-2 text-sm font-semibold text-[#111113] transition-colors cursor-pointer"
        >
          <Plus className="w-4 h-4" />
          <span>Add Payment Method</span>
        </button>
      </div>
    </div>
  );
}
