/**
 * @file src/components/dashboard/earnings-metrics-grid.tsx
 * @description 3-card metric grid for Engineer Dashboard Earnings matching Figma node-id=777-3328.
 */

import { Banknote, LayoutGrid, Wallet } from "lucide-react";
import { cn } from "@/lib/utils";
import type { EarningsMetric } from "@/interface/dashboard";
import { MOCK_EARNINGS_METRICS } from "@/constants/dashboard";

export interface EarningsMetricsGridProps {
  metrics?: readonly EarningsMetric[];
  className?: string;
}

export function EarningsMetricsGrid({
  metrics = MOCK_EARNINGS_METRICS,
  className,
}: EarningsMetricsGridProps) {
  const getIconConfig = (iconType: EarningsMetric["iconType"]) => {
    switch (iconType) {
      case "week":
        return {
          icon: Banknote,
          bg: "bg-[#eaf8ee] text-[#16a34a]",
        };
      case "month":
        return {
          icon: LayoutGrid,
          bg: "bg-[#eaf3ff] text-[#2563eb]",
        };
      case "lifetime":
        return {
          icon: Wallet,
          bg: "bg-[#fef6ee] text-[#d97706]",
        };
      default:
        return {
          icon: Banknote,
          bg: "bg-slate-100 text-slate-700",
        };
    }
  };

  return (
    <div className={cn("grid grid-cols-1 md:grid-cols-3 gap-4", className)}>
      {metrics.map((metric) => {
        const config = getIconConfig(metric.iconType);
        const Icon = config.icon;

        return (
          <div
            key={metric.id}
            className="bg-white border border-[#edf1f3] rounded-2xl p-6 shadow-xs flex flex-col justify-between transition-all hover:border-slate-300"
          >
            <div
              className={cn(
                "w-9 h-9 rounded-xl flex items-center justify-center shrink-0",
                config.bg
              )}
            >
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
      })}
    </div>
  );
}
