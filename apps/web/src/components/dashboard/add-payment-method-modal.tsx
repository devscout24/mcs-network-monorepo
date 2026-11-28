/**
 * @file src/components/dashboard/add-payment-method-modal.tsx
 * @description Add Payment Method modal matching Figma node-id=777-3923.
 */

"use client";

import { useState } from "react";
import { X } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";

export interface AddPaymentMethodModalProps {
  isOpen: boolean;
  onClose: () => void;
  onAddPaymentMethod?: (data: {
    accountHolder: string;
    bankName: string;
    sortCode: string;
    accountNumber: string;
  }) => void;
}

export function AddPaymentMethodModal({
  isOpen,
  onClose,
  onAddPaymentMethod,
}: AddPaymentMethodModalProps) {
  const [accountHolder, setAccountHolder] = useState("");
  const [bankName, setBankName] = useState("");
  const [sortCode, setSortCode] = useState("");
  const [accountNumber, setAccountNumber] = useState("");

  if (!isOpen) return null;

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (accountHolder && sortCode && accountNumber) {
      onAddPaymentMethod?.({
        accountHolder,
        bankName,
        sortCode,
        accountNumber,
      });
      onClose();
    }
  };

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
          <h2 className="text-xl font-bold text-[#111113]">Add Payment Method</h2>
          <button
            type="button"
            onClick={onClose}
            aria-label="Close modal"
            className="w-8 h-8 rounded-full flex items-center justify-center text-slate-400 hover:text-[#111113] hover:bg-slate-100 transition-colors cursor-pointer"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Form */}
        <form onSubmit={handleSubmit} className="py-2 space-y-4">
          <div className="space-y-1.5">
            <Label htmlFor="accountHolder" className="text-xs font-semibold text-[#111113]">
              Account Holder Name
            </Label>
            <Input
              id="accountHolder"
              type="text"
              required
              placeholder="e.g. Account Holder Name"
              value={accountHolder}
              onChange={(e) => setAccountHolder(e.target.value)}
              className="h-11 rounded-xl border-slate-200 text-sm font-medium text-[#111113] focus:border-[#1c7d2e]"
            />
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="bankName" className="text-xs font-semibold text-[#111113]">
              Bank Name
            </Label>
            <Input
              id="bankName"
              type="text"
              required
              placeholder="e.g. Barclays"
              value={bankName}
              onChange={(e) => setBankName(e.target.value)}
              className="h-11 rounded-xl border-slate-200 text-sm font-medium text-[#111113] focus:border-[#1c7d2e]"
            />
          </div>

          <div className="grid grid-cols-2 gap-3">
            <div className="space-y-1.5">
              <Label htmlFor="sortCode" className="text-xs font-semibold text-[#111113]">
                Sort Code
              </Label>
              <Input
                id="sortCode"
                type="text"
                required
                placeholder="00-00-00"
                value={sortCode}
                onChange={(e) => setSortCode(e.target.value)}
                className="h-11 rounded-xl border-slate-200 text-sm font-medium text-[#111113] focus:border-[#1c7d2e]"
              />
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="accountNumber" className="text-xs font-semibold text-[#111113]">
                Account Number
              </Label>
              <Input
                id="accountNumber"
                type="text"
                required
                placeholder="12345678"
                value={accountNumber}
                onChange={(e) => setAccountNumber(e.target.value)}
                className="h-11 rounded-xl border-slate-200 text-sm font-medium text-[#111113] focus:border-[#1c7d2e]"
              />
            </div>
          </div>

          {/* Actions */}
          <div className="flex items-center justify-end gap-3 pt-4 mt-6">
            <Button
              type="button"
              variant="outline"
              onClick={onClose}
              className="rounded-full px-7 text-sm font-semibold h-11 border-slate-200 text-[#111113] hover:bg-slate-50 cursor-pointer"
            >
              Cancel
            </Button>

            <Button
              type="submit"
              className="rounded-full px-7 text-sm font-semibold h-11 bg-[#1c7d2e] hover:bg-[#166524] text-white shadow-xs transition-colors cursor-pointer"
            >
              Save Payment Method
            </Button>
          </div>
        </form>
      </div>
    </div>
  );
}
