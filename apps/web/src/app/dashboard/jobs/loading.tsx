export default function DashboardJobsLoading() {
  return (
    <div className="space-y-6 w-full max-w-[1110px] animate-pulse">
      {/* Header and Title Skeleton */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div className="space-y-2">
          <div className="h-7 w-32 bg-slate-200 rounded-lg" />
          <div className="h-4 w-60 bg-slate-100 rounded-md" />
        </div>
      </div>

      {/* Tabs Bar Skeleton */}
      <div className="flex gap-2 border-b border-slate-200 pb-2">
        {[1, 2, 3, 4].map((i) => (
          <div key={i} className="h-9 w-24 bg-slate-100 rounded-full" />
        ))}
      </div>

      {/* Jobs List Items Skeleton */}
      <div className="space-y-4">
        {[1, 2, 3].map((i) => (
          <div
            key={i}
            className="bg-white border border-[#edf1f3] rounded-2xl p-6 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4"
          >
            <div className="space-y-3 flex-1">
              <div className="flex items-center gap-2">
                <div className="h-5 w-44 bg-slate-200 rounded-md" />
                <div className="h-5 w-16 bg-slate-100 rounded-full" />
              </div>
              <div className="h-3 w-64 bg-slate-100 rounded-md" />
              <div className="h-3 w-36 bg-slate-100 rounded-md" />
            </div>
            <div className="h-10 w-28 bg-slate-200 rounded-xl shrink-0" />
          </div>
        ))}
      </div>
    </div>
  );
}
