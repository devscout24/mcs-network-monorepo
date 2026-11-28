import { Skeleton } from "@/components/ui/skeleton";

export default function InspectionLoading() {
  return (
    <div className="w-full max-w-[1200px] mx-auto space-y-4 font-sans animate-pulse pb-16">
      {/* Top back button */}
      <Skeleton className="h-4 w-24 rounded-md bg-slate-200" />

      {/* Top Header Card */}
      <div className="p-5 rounded-2xl bg-white border border-slate-200 flex justify-between items-center">
        <div className="flex items-center gap-3">
          <Skeleton className="w-10 h-10 rounded-xl bg-slate-200 shrink-0" />
          <div className="space-y-1.5">
            <Skeleton className="h-5 w-64 rounded-md bg-slate-200" />
            <Skeleton className="h-3 w-40 rounded-md bg-slate-100" />
          </div>
        </div>
        <div className="flex items-center gap-2">
          <Skeleton className="h-7 w-24 rounded-full bg-slate-200" />
          <Skeleton className="h-7 w-28 rounded-xl bg-slate-100" />
        </div>
      </div>

      {/* 7-Step Stepper Rail */}
      <div className="flex gap-2 overflow-x-auto py-1">
        {Array.from({ length: 7 }).map((_, i) => (
          <Skeleton key={i} className="h-9 w-32 rounded-xl bg-slate-200 shrink-0" />
        ))}
      </div>

      {/* Vehicle Overview Strip */}
      <div className="flex gap-4 p-3 rounded-xl bg-slate-50 border border-slate-200">
        <Skeleton className="h-3.5 w-32 rounded-md bg-slate-200" />
        <Skeleton className="h-3.5 w-40 rounded-md bg-slate-200" />
        <Skeleton className="h-3.5 w-48 rounded-md bg-slate-200" />
      </div>

      {/* Main Form Content */}
      <div className="bg-white border border-slate-200 rounded-2xl p-7 space-y-6">
        <Skeleton className="h-6 w-52 rounded-md bg-slate-200" />
        <div className="space-y-3">
          {Array.from({ length: 8 }).map((_, i) => (
            <div key={i} className="p-3.5 rounded-xl border border-slate-100 flex justify-between items-center">
              <Skeleton className="h-4 w-3/4 rounded-md bg-slate-200" />
              <div className="flex gap-1.5">
                <Skeleton className="h-7 w-12 rounded-lg bg-slate-100" />
                <Skeleton className="h-7 w-12 rounded-lg bg-slate-100" />
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
