/**
 * @file src/components/dashboard/earnings-view.tsx
 * @description Composite view for Engineer Dashboard Earnings matching Figma node-id=777-3316 and node-id=880-2556.
 */

"use client";

import { useState } from "react";
import { toast } from "sonner";
import { EarningsOverviewBanner } from "./earnings-overview-banner";
import { EarningsMetricsGrid } from "./earnings-metrics-grid";
import { EarningsTransactionsCard } from "./earnings-transactions-card";
import { RequestPayoutModal } from "./request-payout-modal";
import type { EarningsMetric, Transaction, PaymentMethod } from "@/interface/dashboard";
import { cn } from "@/lib/utils";

export interface EarningsViewProps {
  availableAmount?: number;
  metrics?: readonly EarningsMetric[];
  transactions?: readonly Transaction[];
  paymentMethods?: readonly PaymentMethod[];
  initialModalOpen?: boolean;
  onRequestPayoutConfirm?: (methodId: string) => Promise<void> | void;
  className?: string;
}

export function EarningsView({
  availableAmount = 0.0,
  metrics = [],
  transactions = [],
  paymentMethods = [],
  initialModalOpen = false,
  onRequestPayoutConfirm,
  className,
}: EarningsViewProps) {
  const [isModalOpen, setIsModalOpen] = useState(initialModalOpen);

  const handleConfirmPayout = async (methodId: string) => {
    try {
      if (onRequestPayoutConfirm) {
        await onRequestPayoutConfirm(methodId);
      } else {
        toast.success("Payout request submitted! Transfer will process to your bank.");
      }
      setIsModalOpen(false);
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to submit payout request.";
      toast.error(msg);
    }
  };

  return (
    <div className={cn("space-y-6 animate-in fade-in duration-200", className)}>
      {/* Page Title matching Figma 777:3323 */}
      <h1 className="text-2xl sm:text-[30px] lg:text-[32px] font-extrabold tracking-tight text-[#111113]">
        Earnings
      </h1>

      {/* Payout Banner matching Figma 777:3324 */}
      <EarningsOverviewBanner
        availableAmount={availableAmount}
        onRequestPayout={() => setIsModalOpen(true)}
      />

      {/* 3 Metric Cards matching Figma 777:3328 */}
      <EarningsMetricsGrid metrics={metrics} />

      {/* Recent Transactions List matching Figma 777:3344 & 777:3345 */}
      <EarningsTransactionsCard transactions={transactions} />

      {/* Request Payout Modal Dialog matching Figma 880:2556 */}
      <RequestPayoutModal
        isOpen={isModalOpen}
        onClose={() => setIsModalOpen(false)}
        availableAmount={availableAmount}
        paymentMethods={paymentMethods}
        onConfirmPayout={handleConfirmPayout}
      />
    </div>
  );
}
