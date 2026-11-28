/**
 * @file src/components/dashboard/engineer-sidebar.tsx
 * @description Engineer navigation sidebar matching Figma node-id=777-3458 & 777-3179.
 */

"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  LayoutGrid,
  Calendar,
  Clock,
  Banknote,
  User,
  LogOut,
} from "lucide-react";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import type { EngineerProfile } from "@/interface/dashboard";
import { MOCK_ENGINEER_PROFILE } from "@/constants/dashboard";
import { useEngineerAuth } from "@/context/engineer-auth-context";

export interface EngineerSidebarProps {
  profile?: EngineerProfile;
  activeRoute?: string;
  newJobsCount?: number;
  onToggleAvailability?: (isAvailable: boolean) => void;
  onNavigate?: () => void;
  className?: string;
}

export function EngineerSidebar({
  profile,
  activeRoute,
  newJobsCount,
  onToggleAvailability,
  onNavigate,
  className,
}: EngineerSidebarProps) {
  const { profile: authProfile, logout } = useEngineerAuth();
  const currentProfile = profile || authProfile || MOCK_ENGINEER_PROFILE;
  const pathname = usePathname();
  const currentPath = activeRoute || pathname || "/dashboard";

  const navItems = [
    { label: "Dashboard", href: "/dashboard", icon: LayoutGrid },
    { label: "My Jobs", href: "/dashboard/jobs", icon: Calendar },
    { label: "Schedule", href: "/dashboard/schedule", icon: Clock },
    { label: "Earnings", href: "/dashboard/earnings", icon: Banknote },
    { label: "Profile", href: "/dashboard/profile", icon: User },
  ];

  const handleSignOut = async () => {
    onNavigate?.();
    await logout();
  };

  return (
    <aside
      className={cn(
        "w-[250px] shrink-0 min-h-screen bg-[#f6f8f8] p-6 flex flex-col justify-between select-none",
        className
      )}
    >
      <div>
        {/* Brand Header */}
        <div className="pt-2">
          <Link href="/dashboard" onClick={onNavigate} className="block">
            <span className="text-base font-extrabold tracking-tight text-[#111113] uppercase">
              MCS NETWORK
            </span>
          </Link>
        </div>

        {/* Menu Label & Nav Items */}
        <div className="mt-8">
          <p className="text-[11px] font-bold text-[#6b7280] uppercase tracking-wider px-3 mb-2.5">
            MENU
          </p>
          <nav className="space-y-1.5">
            {navItems.map((item) => {
              const Icon = item.icon;
              const isActive =
                item.href === "/dashboard"
                  ? currentPath === "/dashboard"
                  : currentPath.startsWith(item.href);

              const isJobsNav = item.href === "/dashboard/jobs";
              const showBadge = isJobsNav && Boolean(newJobsCount && newJobsCount > 0);

              return (
                <Link
                  key={item.label}
                  href={item.href}
                  onClick={onNavigate}
                  className={cn(
                    "flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-all",
                    isActive
                      ? "bg-white text-[#111113] font-bold shadow-[0_1px_2px_rgba(0,0,0,0.05)] border border-slate-200/50"
                      : "text-[#44444a] hover:text-[#111113] hover:bg-white/60 font-medium"
                  )}
                >
                  <Icon
                    className={cn(
                      "w-4 h-4 shrink-0",
                      isActive ? "text-[#111113]" : "text-[#6b7280]"
                    )}
                  />
                  <span>{item.label}</span>
                  {showBadge && (
                    <span className="ml-auto inline-flex items-center justify-center px-2 py-0.5 text-[11px] font-bold rounded-full bg-[#16a34a] text-white animate-pulse">
                      {newJobsCount}
                    </span>
                  )}
                </Link>
              );
            })}
          </nav>
        </div>
      </div>

      {/* Bottom Controls */}
      <div className="pt-6 space-y-4">
        {/* Availability Toggle Button */}
        <Button
          type="button"
          onClick={() => onToggleAvailability?.(!currentProfile.isAvailable)}
          className={cn(
            "w-full h-12 rounded-full text-white font-semibold text-sm shadow-xs transition-all normal-case tracking-normal",
            currentProfile.isAvailable
              ? "bg-[#1c7d2e] hover:bg-[#166524]"
              : "bg-slate-700 hover:bg-slate-800"
          )}
        >
          {currentProfile.isAvailable ? "Set as Unavailable" : "Set as Available"}
        </Button>

        {/* Account Footer Card */}
        <div className="bg-white border border-slate-200/60 rounded-2xl p-3.5 shadow-xs flex items-center gap-3">
          <div
            suppressHydrationWarning
            className="w-9 h-9 rounded-full bg-[#0b1f3a] text-white font-bold text-xs flex items-center justify-center shrink-0"
          >
            {currentProfile.initials}
          </div>
          <div className="min-w-0 flex-1">
            <p
              suppressHydrationWarning
              className="text-sm font-bold text-[#111113] truncate leading-tight"
            >
              {currentProfile.name}
            </p>
            <button
              type="button"
              onClick={handleSignOut}
              className="inline-flex items-center gap-1.5 text-xs text-[#6b7280] hover:text-destructive mt-0.5 cursor-pointer transition-colors"
            >
              <LogOut className="w-3 h-3" />
              <span>Sign out</span>
            </button>
          </div>
        </div>
      </div>
    </aside>
  );
}

