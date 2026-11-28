/**
 * @file src/components/dashboard/change-password-modal.tsx
 * @description Change Password modal matching Figma node-id=777-3880.
 */

"use client";

import { useState } from "react";
import { X } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";

export interface ChangePasswordModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSubmitPasswordChange?: (currentPw: string, newPw: string) => void;
}

export function ChangePasswordModal({
  isOpen,
  onClose,
  onSubmitPasswordChange,
}: ChangePasswordModalProps) {
  const [currentPassword, setCurrentPassword] = useState("");
  const [newPassword, setNewPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");

  if (!isOpen) return null;

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (newPassword && newPassword === confirmPassword) {
      onSubmitPasswordChange?.(currentPassword, newPassword);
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
          <h2 className="text-xl font-bold text-[#111113]">Change Password</h2>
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
            <Label htmlFor="currentPassword" className="text-xs font-semibold text-[#111113]">
              Current Password
            </Label>
            <Input
              id="currentPassword"
              type="password"
              required
              placeholder="Enter current password"
              value={currentPassword}
              onChange={(e) => setCurrentPassword(e.target.value)}
              className="h-11 rounded-xl border-slate-200 text-sm font-medium text-[#111113] focus:border-[#1c7d2e]"
            />
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="newPassword" className="text-xs font-semibold text-[#111113]">
              New Password
            </Label>
            <Input
              id="newPassword"
              type="password"
              required
              placeholder="Minimum 8 characters"
              value={newPassword}
              onChange={(e) => setNewPassword(e.target.value)}
              className="h-11 rounded-xl border-slate-200 text-sm font-medium text-[#111113] focus:border-[#1c7d2e]"
            />
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="confirmPassword" className="text-xs font-semibold text-[#111113]">
              Confirm New Password
            </Label>
            <Input
              id="confirmPassword"
              type="password"
              required
              placeholder="Re-enter new password"
              value={confirmPassword}
              onChange={(e) => setConfirmPassword(e.target.value)}
              className="h-11 rounded-xl border-slate-200 text-sm font-medium text-[#111113] focus:border-[#1c7d2e]"
            />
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
              Update Password
            </Button>
          </div>
        </form>
      </div>
    </div>
  );
}
