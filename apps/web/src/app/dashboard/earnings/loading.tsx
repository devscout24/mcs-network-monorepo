import { Skeleton } from "@/components/ui/skeleton";

export default function EarningsLoading() {
  return (
    <div className="space-y-6 animate-pulse w-full max-w-6xl">
      {/* Title */}
      <div className="space-y-2">
        <Skeleton className="h-8 w-48 rounded-xl bg-slate-200" />
        <Skeleton className="h-4 w-72 rounded-md bg-slate-100" />
      </div>

      {/* 3 Metric cards */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
        {Array.from({ length: 3 }).map((_, i) => (
          <div key={i} className="p-5 rounded-2xl border border-slate-200 bg-white space-y-3">
            <Skeleton className="h-4 w-32 rounded-md bg-slate-100" />
            <Skeleton className="h-8 w-24 rounded-lg bg-slate-200" />
            <Skeleton className="h-3 w-40 rounded-md bg-slate-100" />
          </div>
        ))}
      </div>

      {/* Bank Account / Payout card skeleton */}
      <div className="p-6 rounded-2xl border border-slate-200 bg-white space-y-4">
        <Skeleton className="h-5 w-44 rounded-md bg-slate-200" />
        <div className="flex gap-4">
          <Skeleton className="h-10 w-48 rounded-xl bg-slate-100" />
          <Skeleton className="h-10 w-32 rounded-xl bg-slate-200" />
        </div>
      </div>

      {/* Transaction table skeleton */}
      <div className="p-6 rounded-2xl border border-slate-200 bg-white space-y-4">
        <Skeleton className="h-5 w-36 rounded-md bg-slate-200" />
        <div className="space-y-3 pt-2">
          {Array.from({ length: 5 }).map((_, i) => (
            <div key={i} className="flex justify-between items-center py-2.5 border-b border-slate-100">
              <div className="space-y-1">
                <Skeleton className="h-4 w-40 rounded-md bg-slate-200" />
                <Skeleton className="h-3 w-28 rounded-md bg-slate-100" />
              </div>
              <Skeleton className="h-5 w-20 rounded-md bg-slate-200" />
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
