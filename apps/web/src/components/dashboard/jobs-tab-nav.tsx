/**
 * @file src/components/dashboard/jobs-tab-nav.tsx
 * @description Tab filter pills for My Jobs screen matching Figma node-id=777-3251 & 777-3547.
 */

import { cn } from "@/lib/utils";

export type JobTabType = "new" | "accepted" | "in_progress" | "completed";

export interface JobsTabNavProps {
  activeTab: JobTabType;
  onTabChange: (tab: JobTabType) => void;
  newCount?: number;
  className?: string;
}

export function JobsTabNav({
  activeTab,
  onTabChange,
  newCount = 2,
  className,
}: JobsTabNavProps) {
  const tabs: { key: JobTabType; label: string }[] = [
    { key: "new", label: `New (${newCount})` },
    { key: "accepted", label: "Accepted" },
    { key: "in_progress", label: "In Progress" },
    { key: "completed", label: "Completed" },
  ];

  return (
    <div className={cn("flex items-center gap-2 overflow-x-auto py-1 no-scrollbar", className)}>
      {tabs.map((tab) => {
        const isActive = activeTab === tab.key;

        return (
          <button
            key={tab.key}
            type="button"
            onClick={() => onTabChange(tab.key)}
            className={cn(
              "px-4 py-2 rounded-full text-xs font-medium transition-all cursor-pointer shrink-0",
              isActive
                ? "bg-[#111113] text-white shadow-xs border border-[#111113]"
                : "bg-transparent border border-slate-200 text-[#44444a] hover:text-[#111113] hover:bg-slate-50"
            )}
          >
            {tab.label}
          </button>
        );
      })}
    </div>
  );
}
