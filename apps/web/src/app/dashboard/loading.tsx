export default function DashboardLoading() {
  return (
    <div className="space-y-6 w-full max-w-[1110px] animate-pulse">
      {/* Top Banner Skeleton */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-6 shadow-xs">
        <div className="space-y-3">
          <div className="h-7 w-48 bg-slate-200 rounded-lg" />
          <div className="h-4 w-72 bg-slate-100 rounded-md" />
        </div>
        <div className="h-10 w-36 bg-slate-200 rounded-full" />
      </div>

      {/* 3 Metric Stat Cards Skeleton */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        {[1, 2, 3].map((i) => (
          <div
            key={i}
            className="bg-white border border-[#edf1f3] rounded-2xl p-6 shadow-xs space-y-3"
          >
            <div className="h-4 w-28 bg-slate-200 rounded-md" />
            <div className="h-9 w-20 bg-slate-200 rounded-lg" />
            <div className="h-3 w-40 bg-slate-100 rounded-md" />
          </div>
        ))}
      </div>

      {/* Priority Job Card Skeleton */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 shadow-xs space-y-4">
        <div className="h-5 w-32 bg-slate-200 rounded-md" />
        <div className="h-20 bg-slate-100 rounded-xl" />
      </div>

      {/* Today's Jobs List Skeleton */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 shadow-xs space-y-4">
        <div className="h-5 w-40 bg-slate-200 rounded-md" />
        <div className="space-y-3">
          {[1, 2].map((i) => (
            <div key={i} className="h-24 bg-slate-50 border border-slate-100 rounded-xl" />
          ))}
        </div>
      </div>
    </div>
  );
}
