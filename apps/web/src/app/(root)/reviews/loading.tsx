import { Skeleton } from "@/components/ui/skeleton";

export default function ReviewsLoading() {
  return (
    <div className="w-full max-w-6xl mx-auto py-12 px-4 sm:px-6 space-y-10 animate-pulse">
      {/* Header */}
      <div className="text-center space-y-3">
        <Skeleton className="h-4 w-28 mx-auto rounded-full bg-slate-200" />
        <Skeleton className="h-8 w-64 mx-auto rounded-xl bg-slate-200" />
        <Skeleton className="h-4 w-96 max-w-full mx-auto rounded-md bg-slate-100" />
      </div>

      {/* Aggregate Score Card */}
      <div className="p-6 rounded-2xl border border-slate-200 bg-white max-w-md mx-auto text-center space-y-3">
        <Skeleton className="h-12 w-24 mx-auto rounded-lg bg-slate-200" />
        <Skeleton className="h-5 w-32 mx-auto rounded-md bg-slate-200" />
        <Skeleton className="h-3 w-48 mx-auto rounded-md bg-slate-100" />
      </div>

      {/* Review cards grid */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 pt-4">
        {Array.from({ length: 6 }).map((_, i) => (
          <div key={i} className="p-6 rounded-2xl border border-slate-200 bg-white space-y-4">
            <div className="flex justify-between items-center">
              <div className="flex gap-1">
                {Array.from({ length: 5 }).map((_, j) => (
                  <Skeleton key={j} className="w-4 h-4 rounded-full bg-slate-200" />
                ))}
              </div>
              <Skeleton className="h-3 w-16 rounded-md bg-slate-100" />
            </div>
            <Skeleton className="h-4 w-full rounded-md bg-slate-200" />
            <Skeleton className="h-4 w-5/6 rounded-md bg-slate-200" />
            <Skeleton className="h-4 w-2/3 rounded-md bg-slate-100" />
            <div className="pt-2 flex items-center gap-3">
              <Skeleton className="w-9 h-9 rounded-full bg-slate-200" />
              <div className="space-y-1">
                <Skeleton className="h-3.5 w-24 rounded-md bg-slate-200" />
                <Skeleton className="h-2.5 w-20 rounded-md bg-slate-100" />
              </div>
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}
