/**
 * @file src/components/dashboard/settings-view.tsx
 * @description Settings composite view managing Payment Methods, Password, and modals matching Figma node-id=777-3880 & node-id=777-3923.
 */

"use client";

import { useState, useEffect } from "react";
import { useRouter } from "next/navigation";
import { ChevronLeft } from "lucide-react";
import { toast } from "sonner";
import { SettingsPaymentMethodsCard } from "./settings-payment-methods-card";
import { SettingsPasswordCard } from "./settings-password-card";
import { ChangePasswordModal } from "./change-password-modal";
import { AddPaymentMethodModal } from "./add-payment-method-modal";
import type { PaymentMethod } from "@/interface/dashboard";
import {
  engineerDashboardService,
  mapApiPaymentMethod,
} from "@/lib/api/services/engineer-dashboard.service";
import { cn } from "@/lib/utils";

export interface SettingsViewProps {
  initialPaymentMethods?: readonly PaymentMethod[];
  initialModal?: "change-password" | "add-payment-method" | null;
  className?: string;
}

export function SettingsView({
  initialPaymentMethods = [],
  initialModal = null,
  className,
}: SettingsViewProps) {
  const router = useRouter();
  const [paymentMethods, setPaymentMethods] = useState<PaymentMethod[]>([...initialPaymentMethods]);
  const [activeModal, setActiveModal] = useState<"change-password" | "add-payment-method" | null>(initialModal);

  useEffect(() => {
    setPaymentMethods([...initialPaymentMethods]);
  }, [initialPaymentMethods]);

  const handleSetDefault = (methodId: string) => {
    setPaymentMethods((prev) =>
      prev.map((pm) => ({
        ...pm,
        isDefault: pm.id === methodId,
      }))
    );
    toast.success("Default payout account updated.");
  };

  const handleAddPaymentMethod = async (data: {
    accountHolder: string;
    bankName: string;
    sortCode: string;
    accountNumber: string;
  }) => {
    try {
      const res = await engineerDashboardService.addPaymentMethod({
        account_holder_name: data.accountHolder,
        bank_name: data.bankName,
        sort_code: data.sortCode,
        account_number: data.accountNumber,
        is_default: paymentMethods.length === 0,
      });
      const mapped = mapApiPaymentMethod(res);
      setPaymentMethods((prev) => [...prev, mapped]);
      toast.success("Payment method added securely.");
      setActiveModal(null);
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to add payment method.";
      toast.error(msg);
    }
  };

  const handleChangePassword = async (currentPw: string, newPw: string) => {
    try {
      await engineerDashboardService.changePassword({
        current_password: currentPw,
        password: newPw,
        password_confirmation: newPw,
      });
      toast.success("Password changed successfully.");
      setActiveModal(null);
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to update password.";
      toast.error(msg);
    }
  };

  return (
    <div className={cn("space-y-6 w-full animate-in fade-in duration-200", className)}>
      {/* Top Header with Back Button matching Figma 777:3884 */}
      <div className="flex items-center gap-3">
        <button
          type="button"
          onClick={() => router.push("/dashboard/profile")}
          aria-label="Back to Profile"
          className="w-9 h-9 rounded-full border border-slate-200 bg-white flex items-center justify-center text-[#111113] hover:bg-slate-50 transition-colors cursor-pointer shadow-xs"
        >
          <ChevronLeft className="w-5 h-5" />
        </button>
        <span className="text-sm font-semibold text-[#111113]">
          Settings
        </span>
      </div>

      {/* Payment Methods Card matching Figma 777:3888 */}
      <SettingsPaymentMethodsCard
        paymentMethods={paymentMethods}
        onSetDefault={handleSetDefault}
        onAddPaymentMethod={() => setActiveModal("add-payment-method")}
      />

      {/* Password & Account Card matching Figma 777:3901 */}
      <SettingsPasswordCard
        onChangePassword={() => setActiveModal("change-password")}
      />

      {/* Change Password Modal matching Figma 777:3880 */}
      <ChangePasswordModal
        isOpen={activeModal === "change-password"}
        onClose={() => setActiveModal(null)}
        onSubmitPasswordChange={handleChangePassword}
      />

      {/* Add Payment Method Modal matching Figma 777:3923 */}
      <AddPaymentMethodModal
        isOpen={activeModal === "add-payment-method"}
        onClose={() => setActiveModal(null)}
        onAddPaymentMethod={handleAddPaymentMethod}
      />
    </div>
  );
}
