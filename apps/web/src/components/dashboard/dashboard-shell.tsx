/**
 * @file src/components/dashboard/dashboard-shell.tsx
 * @description Responsive shell for Engineer Dashboard providing desktop sidebar, mobile drawer, and Figma-aligned white content container.
 */

"use client";

import { useState } from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { Menu } from "lucide-react";
import { Sheet, SheetContent, SheetTrigger } from "@/components/ui/sheet";
import { EngineerSidebar } from "./engineer-sidebar";
import { cn } from "@/lib/utils";
import type { EngineerProfile } from "@/interface/dashboard";
import { MOCK_ENGINEER_PROFILE } from "@/constants/dashboard";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import { engineerDashboardService } from "@/lib/api/services/engineer-dashboard.service";
import { toast } from "sonner";

export interface DashboardShellProps {
  children: React.ReactNode;
  title?: string;
  profile?: EngineerProfile;
  activeRoute?: string;
  newJobsCount?: number;
  hideBreadcrumb?: boolean;
  onToggleAvailability?: (isAvailable: boolean) => void;
  className?: string;
}

export function DashboardShell({
  children,
  title = "Dashboard",
  profile,
  activeRoute = "/dashboard",
  newJobsCount,
  hideBreadcrumb = false,
  onToggleAvailability,
  className,
}: DashboardShellProps) {
  const { profile: authProfile, refreshProfile } = useEngineerAuth();
  const currentProfile = authProfile || profile || MOCK_ENGINEER_PROFILE;
  const [mobileOpen, setMobileOpen] = useState(false);
  const pathname = usePathname();
  const [prevPathname, setPrevPathname] = useState(pathname);

  // Close mobile drawer on route changes
  if (pathname !== prevPathname) {
    setPrevPathname(pathname);
    setMobileOpen(false);
  }

  const handleToggleAvailability = async (isAvailable: boolean) => {
    try {
      const res = await engineerDashboardService.toggleAvailability(isAvailable);
      toast.success(
        res.is_available
          ? "You are now available for new dispatch jobs."
          : "You are now offline."
      );
      await refreshProfile();
      onToggleAvailability?.(res.is_available);
    } catch {
      toast.error("Failed to update availability status. Please try again.");
    }
  };

  return (
    <div className={cn("min-h-screen bg-[#f6f8f8] flex flex-col lg:flex-row", className)}>
      {/* Desktop Sidebar (hidden on mobile/tablet) */}
      <div className="hidden lg:block shrink-0">
        <EngineerSidebar
          profile={currentProfile}
          activeRoute={activeRoute}
          newJobsCount={newJobsCount}
          onToggleAvailability={handleToggleAvailability}
          className="sticky top-0 h-screen"
        />
      </div>

      {/* Mobile Top Navigation Bar */}
      <header className="lg:hidden flex items-center justify-between p-4 bg-[#f6f8f8] border-b border-slate-200/80 sticky top-0 z-40">
        <div className="flex items-center gap-3">
          <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
            <SheetTrigger asChild>
              <button
                type="button"
                className="w-10 h-10 rounded-xl bg-white border border-slate-200/80 flex items-center justify-center text-[#111113] hover:bg-slate-50 transition-colors shadow-xs cursor-pointer"
                aria-label="Open Navigation Menu"
              >
                <Menu className="w-5 h-5" />
              </button>
            </SheetTrigger>
            <SheetContent side="left" className="p-0 w-[270px] border-r-0 bg-[#f6f8f8]">
              <EngineerSidebar
                profile={currentProfile}
                activeRoute={activeRoute}
                newJobsCount={newJobsCount}
                onToggleAvailability={handleToggleAvailability}
                onNavigate={() => setMobileOpen(false)}
                className="w-full h-full"
              />
            </SheetContent>
          </Sheet>

          <Link
            href="/dashboard"
            className="text-sm font-extrabold tracking-tight uppercase text-[#111113] hover:opacity-80 transition-opacity"
          >
            MCS NETWORK
          </Link>
        </div>

        <span className="text-xs font-bold text-[#6b7280] uppercase px-2.5 py-1 rounded-md bg-white border border-slate-200/60 shadow-xs">
          {title}
        </span>
      </header>

      {/* Main Column */}
      <main className="flex-1 min-w-0 p-3 sm:p-4 lg:p-4 lg:pl-0">
        {/* Floating White Content Container matching Figma node-id=777-3181 */}
        <div className="bg-white rounded-2xl lg:rounded-[24px] border border-[#edf1f3] shadow-xs p-6 sm:p-8 lg:p-8 w-full max-w-[1720px]">
          {/* Top Breadcrumb / Title Label */}
          {!hideBreadcrumb && title && (
            <div className="mb-6">
              <p className="text-xs sm:text-sm font-medium text-[#6b7280]">
                {title}
              </p>
            </div>
          )}

          {/* Dynamic Page Content */}
          <div>
            {children}
          </div>
        </div>
      </main>
    </div>
  );
}
