/**
 * @file src/components/dashboard/settings-password-card.tsx
 * @description Password and Account management card in Settings matching Figma node-id=777-3880.
 */

import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

export interface SettingsPasswordCardProps {
  lastChangedText?: string;
  onChangePassword?: () => void;
  className?: string;
}

export function SettingsPasswordCard({
  lastChangedText = "Last changed: 2 months ago",
  onChangePassword,
  className,
}: SettingsPasswordCardProps) {
  return (
    <div className={cn("space-y-6", className)}>
      {/* Password Card matching Figma 777:3901 */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h3 className="text-base font-bold text-[#111113]">Password</h3>
          <p className="text-xs text-[#6b7280] mt-1">
            {lastChangedText}
          </p>
        </div>

        <Button
          type="button"
          variant="outline"
          onClick={onChangePassword}
          className="rounded-full px-6 text-sm font-semibold h-11 border-slate-200 text-[#111113] hover:bg-slate-50 transition-colors shrink-0 w-fit cursor-pointer"
        >
          Change Password
        </Button>
      </div>

      {/* Account Info Card matching Figma 777:3908 */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs space-y-2">
        <h3 className="text-base font-bold text-[#111113]">Account</h3>
        <p className="text-xs text-[#6b7280] leading-relaxed">
          Your account is managed by MCS Network. To request account changes, contact the MCS Network team directly.
        </p>
      </div>
    </div>
  );
}
