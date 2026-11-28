import { Skeleton } from "@/components/ui/skeleton";

export default function JobDetailLoading() {
  return (
    <div className="space-y-6 w-full max-w-[1110px] animate-pulse">
      {/* Breadcrumb */}
      <div className="flex items-center gap-3">
        <Skeleton className="w-10 h-10 rounded-full bg-slate-200" />
        <Skeleton className="h-4 w-48 rounded-md bg-slate-200" />
      </div>

      {/* Overview card */}
      <div className="bg-white border border-slate-200 rounded-2xl p-6 flex justify-between items-center">
        <div className="space-y-2">
          <Skeleton className="h-7 w-64 rounded-lg bg-slate-200" />
          <Skeleton className="h-4 w-40 rounded-md bg-slate-100" />
        </div>
        <Skeleton className="h-6 w-24 rounded-full bg-slate-200" />
      </div>

      {/* Customer card */}
      <div className="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
        <Skeleton className="h-5 w-24 rounded-md bg-slate-200" />
        <div className="flex items-center gap-4">
          <Skeleton className="w-11 h-11 rounded-full bg-slate-200" />
          <div className="space-y-1.5">
            <Skeleton className="h-4 w-36 rounded-md bg-slate-200" />
            <Skeleton className="h-3 w-28 rounded-md bg-slate-100" />
          </div>
        </div>
        <Skeleton className="h-4 w-56 rounded-md bg-slate-100" />
      </div>

      {/* Inspection banner card */}
      <div className="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
        <Skeleton className="h-5 w-60 rounded-md bg-slate-200" />
        <div className="p-4 rounded-xl border border-slate-100 bg-slate-50 flex justify-between items-center">
          <div className="space-y-1.5">
            <Skeleton className="h-4 w-48 rounded-md bg-slate-200" />
            <Skeleton className="h-3 w-72 rounded-md bg-slate-100" />
          </div>
          <Skeleton className="h-10 w-36 rounded-xl bg-slate-200" />
        </div>
      </div>
    </div>
  );
}
