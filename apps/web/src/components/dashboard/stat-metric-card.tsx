/**
 * @file src/components/dashboard/stat-metric-card.tsx
 * @description KPI metric card for Engineer Dashboard home matching Figma node-id=777-3188.
 */

import { LayoutGrid, Banknote, CheckCircle2, Star } from "lucide-react";
import { cn } from "@/lib/utils";
import type { DashboardMetric } from "@/interface/dashboard";

export interface StatMetricCardProps {
  metric: DashboardMetric;
  className?: string;
}

export function StatMetricCard({ metric, className }: StatMetricCardProps) {
  const iconConfig = {
    jobs: {
      icon: LayoutGrid,
      bg: "bg-[#eaf3ff] text-[#2563eb]",
    },
    earnings: {
      icon: Banknote,
      bg: "bg-[#eaf8ee] text-[#16a34a]",
    },
    completed: {
      icon: CheckCircle2,
      bg: "bg-[#fef6ee] text-[#d97706]",
    },
    rating: {
      icon: Star,
      bg: "bg-[#fffbeb] text-[#f59e0b]",
    },
  }[metric.iconType] || {
    icon: LayoutGrid,
    bg: "bg-slate-100 text-slate-700",
  };

  const Icon = iconConfig.icon;

  return (
    <div
      className={cn(
        "bg-white border border-[#edf1f3] rounded-2xl p-6 shadow-xs flex flex-col justify-between transition-all hover:border-slate-300",
        className
      )}
    >
      <div className={cn("w-9 h-9 rounded-xl flex items-center justify-center", iconConfig.bg)}>
        <Icon className="w-5 h-5" />
      </div>

      <div className="mt-4">
        <p className="text-3xl font-extrabold tracking-tight text-[#111113]">
          {metric.value}
        </p>
        <p className="text-xs font-normal text-[#6b7280] mt-1">
          {metric.label}
        </p>
      </div>
    </div>
  );
}
