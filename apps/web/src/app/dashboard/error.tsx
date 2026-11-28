"use client";

import { useEffect } from "react";
import Link from "next/link";
import { AlertTriangle, RotateCcw, LayoutDashboard, PhoneCall } from "lucide-react";
import { Button } from "@/components/ui/button";
import { logger } from "@/lib/logger";

export interface DashboardErrorProps {
  error: Error & { digest?: string };
  reset: () => void;
}

/**
 * Runtime error boundary for the certified engineer dashboard.
 * Prevents full-application crashes and allows engineers to retry or navigate back to safety.
 */
export default function DashboardError({ error, reset }: DashboardErrorProps) {
  useEffect(() => {
    logger.error("Engineer dashboard error captured:", error);
  }, [error]);

  return (
    <div className="min-h-[70vh] flex flex-col items-center justify-center p-6 text-center">
      <div className="w-full max-w-md bg-white border border-[#E2E8F0] rounded-3xl p-8 sm:p-10 shadow-xs space-y-6">
        <div className="w-16 h-16 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center mx-auto border border-amber-500/20">
          <AlertTriangle className="w-8 h-8 stroke-[2]" />
        </div>

        <div className="space-y-2">
          <span className="text-[11px] font-extrabold uppercase tracking-widest text-amber-600">
            Engineer Portal Error
          </span>
          <h1 className="text-xl sm:text-2xl font-black text-[#0F172A] tracking-tight">
            Something went wrong
          </h1>
          <p className="text-xs sm:text-sm text-[#64748B] leading-relaxed">
            An unexpected error occurred while loading this dashboard view. Your
            saved inspection data is cached and safe.
          </p>
        </div>

        {error.digest && (
          <div className="py-1.5 px-3 rounded-lg bg-[#F8FAFC] border border-[#E2E8F0] text-[11px] font-mono text-[#64748B]">
            Ref: {error.digest}
          </div>
        )}

        <div className="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
          <Button
            type="button"
            onClick={reset}
            className="w-full sm:w-auto rounded-xl bg-[#15803D] hover:bg-[#166534] text-white font-bold text-xs h-11 px-5 shadow-xs flex items-center justify-center gap-2 cursor-pointer"
          >
            <RotateCcw className="w-4 h-4" />
            <span>Try Again</span>
          </Button>

          <Link
            href="/dashboard"
            className="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-[#0F172A] font-bold text-xs h-11 px-5 shadow-xs transition-colors cursor-pointer"
          >
            <LayoutDashboard className="w-4 h-4 text-[#64748B]" />
            <span>Dashboard Home</span>
          </Link>
        </div>

        <div className="pt-4 border-t border-[#F1F5F9] flex items-center justify-center gap-2 text-[11px] text-[#64748B]">
          <PhoneCall className="w-3.5 h-3.5 text-[#15803D]" />
          <span>Need help? Call MCS Operations Support</span>
        </div>
      </div>
    </div>
  );
}
