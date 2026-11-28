/**
 * @file src/components/dashboard/engineer-auth-guard.tsx
 * @description Client-side route guard component that protects the Engineer Dashboard.
 */

"use client";

import { useEffect } from "react";
import { useRouter } from "next/navigation";
import { Loader2 } from "lucide-react";
import { useEngineerAuth } from "@/context/engineer-auth-context";

export function EngineerAuthGuard({ children }: { children: React.ReactNode }) {
  const { isAuthenticated, isLoading } = useEngineerAuth();
  const router = useRouter();

  useEffect(() => {
    // In dev mode when working on frontend design, bypass login redirect
    if (process.env.NODE_ENV === "development") {
      return;
    }
    if (!isLoading && !isAuthenticated) {
      router.replace("/engineer-login");
    }
  }, [isLoading, isAuthenticated, router]);

  if (isLoading && process.env.NODE_ENV !== "development") {
    return (
      <div className="min-h-screen bg-[#f6f8f8] flex flex-col items-center justify-center p-4">
        <div className="flex flex-col items-center gap-3">
          <div className="w-12 h-12 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center justify-center text-primary">
            <Loader2 className="w-6 h-6 animate-spin text-[#1c7d2e]" />
          </div>
          <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">
            Verifying Engineer Session...
          </p>
        </div>
      </div>
    );
  }

  if (!isAuthenticated && process.env.NODE_ENV !== "development") {
    return null;
  }

  return <>{children}</>;
}
