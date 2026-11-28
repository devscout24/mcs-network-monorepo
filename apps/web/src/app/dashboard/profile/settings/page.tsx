/**
 * @file src/app/dashboard/profile/settings/page.tsx
 * @description Engineer Dashboard — Settings screen implementing Figma node-id=777-3880 & node-id=777-3923 with live API integration.
 */

"use client";

import { useEffect, useState, useCallback } from "react";
import { useSearchParams } from "next/navigation";
import { DashboardShell } from "@/components/dashboard/dashboard-shell";
import { SettingsView } from "@/components/dashboard/settings-view";
import { MOCK_ENGINEER_PROFILE } from "@/constants/dashboard";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import {
  engineerDashboardService,
  mapApiPaymentMethod,
} from "@/lib/api/services/engineer-dashboard.service";
import type { PaymentMethod } from "@/interface/dashboard";
import { logger } from "@/lib/logger";
import { Loader2 } from "lucide-react";

export default function SettingsPage() {
  const searchParams = useSearchParams();
  const modal = searchParams?.get("modal");
  const initialModal =
    modal === "change-password"
      ? "change-password"
      : modal === "add-payment-method"
      ? "add-payment-method"
      : null;

  const { profile: authProfile } = useEngineerAuth();
  const currentProfile = authProfile || MOCK_ENGINEER_PROFILE;

  const [paymentMethods, setPaymentMethods] = useState<readonly PaymentMethod[]>([]);
  const [isLoading, setIsLoading] = useState<boolean>(true);

  const fetchPaymentMethods = useCallback(async () => {
    try {
      const data = await engineerDashboardService.getPaymentMethods();
      if (data && Array.isArray(data)) {
        setPaymentMethods(data.map(mapApiPaymentMethod));
      } else {
        setPaymentMethods([]);
      }
    } catch (err) {
      logger.warn("[SettingsPage] Error loading payment methods:", err);
      setPaymentMethods([]);
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchPaymentMethods();
  }, [fetchPaymentMethods]);

  return (
    <DashboardShell
      title="Settings"
      profile={currentProfile}
      activeRoute="/dashboard/profile"
      hideBreadcrumb
    >
      {isLoading ? (
        <div className="py-20 flex flex-col items-center justify-center gap-3">
          <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e]" />
          <p className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Loading settings...
          </p>
        </div>
      ) : (
        <SettingsView
          initialPaymentMethods={paymentMethods}
          initialModal={initialModal}
        />
      )}
    </DashboardShell>
  );
}
