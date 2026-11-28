export default function ServicesLoading() {
  return (
    <div className="w-full min-h-[60vh] py-12 sm:py-16 animate-pulse">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        {/* Services Page Header Skeleton */}
        <div className="text-center max-w-3xl mx-auto space-y-4">
          <div className="h-4 w-28 bg-slate-200 rounded-full mx-auto" />
          <div className="h-10 w-80 bg-slate-200 rounded-xl mx-auto" />
          <div className="h-4 w-96 max-w-full bg-slate-100 rounded-md mx-auto" />
        </div>

        {/* Services Grid Skeleton */}
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
          {[1, 2, 3, 4, 5, 6].map((i) => (
            <div
              key={i}
              className="bg-white border border-[#edf1f3] rounded-3xl p-6 sm:p-8 shadow-xs space-y-5"
            >
              <div className="w-12 h-12 rounded-2xl bg-slate-100" />
              <div className="space-y-2">
                <div className="h-6 w-48 bg-slate-200 rounded-md" />
                <div className="h-4 w-full bg-slate-100 rounded-md" />
                <div className="h-4 w-3/4 bg-slate-100 rounded-md" />
              </div>
              <div className="pt-4 border-t border-slate-100 flex items-center justify-between">
                <div className="h-6 w-20 bg-slate-200 rounded-md" />
                <div className="h-9 w-24 bg-slate-200 rounded-xl" />
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
