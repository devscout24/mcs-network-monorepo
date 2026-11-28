/**
 * @file src/components/dashboard/earnings-transactions-card.tsx
 * @description Recent transactions card matching Figma node-id=777-3316.
 */

import { Receipt } from "lucide-react";
import { cn } from "@/lib/utils";
import type { Transaction } from "@/interface/dashboard";

export interface EarningsTransactionsCardProps {
  transactions?: readonly Transaction[];
  title?: string;
  className?: string;
}

export function EarningsTransactionsCard({
  transactions = [],
  title = "Recent Transactions",
  className,
}: EarningsTransactionsCardProps) {
  return (
    <div className={className}>
      {title && (
        <h3 className="text-lg font-bold text-[#111113] mb-4">
          {title}
        </h3>
      )}

      {transactions.length === 0 ? (
        <div className="bg-white border border-[#edf1f3] rounded-2xl p-8 text-center shadow-xs flex flex-col items-center justify-center">
          <div className="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 mb-3">
            <Receipt className="w-6 h-6" />
          </div>
          <h4 className="text-sm font-bold text-[#111113]">No transactions recorded yet</h4>
          <p className="text-xs text-[#6b7280] mt-1 max-w-sm">
            Completed service appointments and payout disbursements will appear here.
          </p>
        </div>
      ) : (
        <div className="bg-white border border-[#edf1f3] rounded-2xl shadow-xs overflow-hidden divide-y divide-[#edf1f3]">
          {transactions.map((tx) => {
            const statusConfig = {
              paid: "bg-[#e6f9ed] text-[#16a34a] border-emerald-200/60",
              pending: "bg-[#fef6ee] text-[#d97706] border-amber-200/60",
              cancelled: "bg-[#fee2e2] text-[#dc2626] border-red-200/60",
            }[tx.status] || "bg-slate-100 text-slate-700 border-slate-200";

            return (
              <div
                key={tx.id}
                className="p-6 flex items-center justify-between gap-4 hover:bg-slate-50/50 transition-colors"
              >
                <div>
                  <p className="text-sm font-bold text-[#111113]">
                    {tx.serviceTitle} — {tx.customerName}
                  </p>
                  <p className="text-xs text-[#6b7280] mt-1">
                    {tx.date}
                  </p>
                </div>

                <div className="flex items-center gap-4 shrink-0">
                  <span className="text-sm font-bold text-[#111113]">
                    £{tx.amount.toFixed(2)}
                  </span>
                  <span
                    className={cn(
                      "px-3 py-1 rounded-full text-xs font-semibold capitalize border",
                      statusConfig
                    )}
                  >
                    {tx.status}
                  </span>
                </div>
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
}
