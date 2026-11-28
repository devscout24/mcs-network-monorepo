import { Skeleton } from "@/components/ui/skeleton";

export default function BookingLoading() {
  return (
    <div className="w-full max-w-4xl mx-auto py-10 px-4 sm:px-6 space-y-8 animate-pulse">
      {/* Header skeleton */}
      <div className="text-center space-y-3">
        <Skeleton className="h-4 w-28 mx-auto rounded-full bg-slate-200" />
        <Skeleton className="h-8 w-72 mx-auto rounded-xl bg-slate-200" />
        <Skeleton className="h-4 w-96 max-w-full mx-auto rounded-md bg-slate-100" />
      </div>

      {/* Progress bar skeleton */}
      <div className="flex gap-2">
        {Array.from({ length: 5 }).map((_, i) => (
          <Skeleton key={i} className="h-2 flex-1 rounded-full bg-slate-200" />
        ))}
      </div>

      {/* Service cards grid skeleton */}
      <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 pt-4">
        {Array.from({ length: 6 }).map((_, i) => (
          <div key={i} className="p-5 rounded-2xl border border-slate-200 bg-white space-y-4">
            <Skeleton className="w-12 h-12 rounded-xl bg-slate-200" />
            <Skeleton className="h-5 w-3/4 rounded-md bg-slate-200" />
            <Skeleton className="h-4 w-full rounded-md bg-slate-100" />
            <Skeleton className="h-4 w-2/3 rounded-md bg-slate-100" />
            <div className="pt-2 flex justify-between items-center">
              <Skeleton className="h-5 w-16 rounded-md bg-slate-200" />
              <Skeleton className="h-8 w-24 rounded-xl bg-slate-200" />
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}
