/**
 * @file src/app/dashboard/earnings/page.tsx
 * @description Engineer Dashboard — Earnings screen implementing Figma node-id=777-3316 & node-id=880-2556 with live backend API integration.
 */

"use client";

import { useEffect, useState, useCallback } from "react";
import { useSearchParams } from "next/navigation";
import { DashboardShell } from "@/components/dashboard/dashboard-shell";
import { EarningsView } from "@/components/dashboard/earnings-view";
import {
  MOCK_ENGINEER_PROFILE,
} from "@/constants/dashboard";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import {
  engineerDashboardService,
  mapEarningsToMetrics,
  mapApiPaymentMethod,
} from "@/lib/api/services/engineer-dashboard.service";
import type { EarningsMetric, Transaction, PaymentMethod } from "@/interface/dashboard";
import { logger } from "@/lib/logger";
import { Loader2 } from "lucide-react";
import { toast } from "sonner";

export default function EarningsPage() {
  const searchParams = useSearchParams();
  const isModalOpen = searchParams?.get("modal") === "open";

  const { profile: authProfile } = useEngineerAuth();
  const currentProfile = authProfile || MOCK_ENGINEER_PROFILE;

  const [availableAmount, setAvailableAmount] = useState<number>(0.0);
  const [metrics, setMetrics] = useState<readonly EarningsMetric[]>(() =>
    mapEarningsToMetrics({
      this_week: 0,
      this_month: 0,
      lifetime: 0,
      available_balance: 0,
      pending_balance: 0,
      total_paid_out: 0,
    })
  );
  const [transactions, setTransactions] = useState<readonly Transaction[]>([]);
  const [paymentMethods, setPaymentMethods] = useState<readonly PaymentMethod[]>([]);
  const [isLoading, setIsLoading] = useState<boolean>(true);

  const fetchEarningsData = useCallback(async () => {
    try {
      const [earningsRes, pmRes] = await Promise.all([
        engineerDashboardService.getEarnings(),
        engineerDashboardService.getPaymentMethods().catch(() => []),
      ]);

      if (earningsRes?.summary) {
        setAvailableAmount(earningsRes.summary.available_balance ?? 0);
        setMetrics(mapEarningsToMetrics(earningsRes.summary));
      } else {
        setAvailableAmount(0);
        setMetrics(
          mapEarningsToMetrics({
            this_week: 0,
            this_month: 0,
            lifetime: 0,
            available_balance: 0,
            pending_balance: 0,
            total_paid_out: 0,
          })
        );
      }

      if (earningsRes?.earnings?.data && Array.isArray(earningsRes.earnings.data)) {
        const liveTx: Transaction[] = earningsRes.earnings.data.map((item) => ({
          id: `tx-${item.id}`,
          serviceTitle: item.service_name || "Motorhome & Caravan Servicing",
          customerName: item.customer_name || item.booking_reference || `Job #${item.job_id}`,
          date: item.completed_date
            ? new Date(item.completed_date).toLocaleDateString("en-GB", {
                day: "numeric",
                month: "short",
                year: "numeric",
              })
            : "Recent",
          amount: Number(item.net_amount || item.gross_amount || 0),
          status: item.status === "paid" ? "paid" : "pending",
        }));
        setTransactions(liveTx);
      } else {
        setTransactions([]);
      }

      if (pmRes && Array.isArray(pmRes)) {
        setPaymentMethods(pmRes.map(mapApiPaymentMethod));
      } else {
        setPaymentMethods([]);
      }
    } catch (err) {
      logger.warn("[EarningsPage] Error loading earnings data:", err);
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchEarningsData();
  }, [fetchEarningsData]);

  const handlePayoutRequest = async (methodId: string) => {
    const numericMethodId = Number(methodId);
    await engineerDashboardService.requestPayout({
      amount: availableAmount,
      payment_method_id: isNaN(numericMethodId) ? undefined : numericMethodId,
    });
    toast.success(`Payout request of £${availableAmount.toFixed(2)} submitted to your bank.`);
    fetchEarningsData();
  };

  return (
    <DashboardShell
      title="Earnings"
      profile={currentProfile}
      activeRoute="/dashboard/earnings"
    >
      {isLoading ? (
        <div className="py-20 flex flex-col items-center justify-center gap-3">
          <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e]" />
          <p className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Loading earnings data...
          </p>
        </div>
      ) : (
        <EarningsView
          availableAmount={availableAmount}
          metrics={metrics}
          transactions={transactions}
          paymentMethods={paymentMethods}
          initialModalOpen={isModalOpen}
          onRequestPayoutConfirm={handlePayoutRequest}
        />
      )}
    </DashboardShell>
  );
}
