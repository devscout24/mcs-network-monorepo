import { Skeleton } from "@/components/ui/skeleton";

export default function ScheduleLoading() {
  return (
    <div className="space-y-6 animate-pulse w-full max-w-4xl">
      <div className="space-y-2">
        <Skeleton className="h-8 w-44 rounded-xl bg-slate-200" />
        <Skeleton className="h-4 w-72 rounded-md bg-slate-100" />
      </div>

      <div className="bg-white border border-slate-200 rounded-2xl p-6 space-y-5">
        <Skeleton className="h-5 w-40 rounded-md bg-slate-200" />
        <div className="space-y-3">
          {["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"].map((day) => (
            <div key={day} className="flex items-center justify-between p-3.5 rounded-xl border border-slate-100">
              <div className="flex items-center gap-3">
                <Skeleton className="w-10 h-6 rounded-full bg-slate-200" />
                <Skeleton className="h-4 w-24 rounded-md bg-slate-200" />
              </div>
              <div className="flex items-center gap-2">
                <Skeleton className="h-9 w-28 rounded-lg bg-slate-100" />
                <Skeleton className="h-4 w-4 rounded-md bg-slate-200" />
                <Skeleton className="h-9 w-28 rounded-lg bg-slate-100" />
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
