import { Skeleton } from "@/components/ui/skeleton";

export default function ProfileLoading() {
  return (
    <div className="space-y-6 animate-pulse w-full max-w-4xl">
      <div className="space-y-2">
        <Skeleton className="h-8 w-44 rounded-xl bg-slate-200" />
        <Skeleton className="h-4 w-60 rounded-md bg-slate-100" />
      </div>

      <div className="bg-white border border-slate-200 rounded-2xl p-6 space-y-6">
        <div className="flex items-center gap-4">
          <Skeleton className="w-16 h-16 rounded-full bg-slate-200" />
          <div className="space-y-2">
            <Skeleton className="h-5 w-48 rounded-md bg-slate-200" />
            <Skeleton className="h-4 w-32 rounded-md bg-slate-100" />
          </div>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-slate-100">
          <div className="space-y-1.5">
            <Skeleton className="h-4 w-28 rounded-md bg-slate-200" />
            <Skeleton className="h-10 w-full rounded-xl bg-slate-100" />
          </div>
          <div className="space-y-1.5">
            <Skeleton className="h-4 w-28 rounded-md bg-slate-200" />
            <Skeleton className="h-10 w-full rounded-xl bg-slate-100" />
          </div>
        </div>
      </div>
    </div>
  );
}
