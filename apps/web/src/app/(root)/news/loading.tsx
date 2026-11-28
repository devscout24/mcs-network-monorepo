export default function NewsLoading() {
  return (
    <div className="w-full min-h-[60vh] py-12 sm:py-16 animate-pulse">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        {/* News Header Skeleton */}
        <div className="text-center max-w-3xl mx-auto space-y-4">
          <div className="h-4 w-24 bg-slate-200 rounded-full mx-auto" />
          <div className="h-10 w-72 bg-slate-200 rounded-xl mx-auto" />
          <div className="h-4 w-96 max-w-full bg-slate-100 rounded-md mx-auto" />
        </div>

        {/* Featured Hero Article Skeleton */}
        <div className="bg-white border border-[#edf1f3] rounded-3xl overflow-hidden shadow-xs grid grid-cols-1 lg:grid-cols-12 min-h-[340px]">
          <div className="lg:col-span-7 bg-slate-100 min-h-[220px]" />
          <div className="lg:col-span-5 p-8 flex flex-col justify-center space-y-4">
            <div className="h-4 w-28 bg-slate-200 rounded-md" />
            <div className="h-7 w-full bg-slate-200 rounded-md" />
            <div className="h-4 w-4/5 bg-slate-100 rounded-md" />
            <div className="h-4 w-2/3 bg-slate-100 rounded-md" />
          </div>
        </div>

        {/* Article Cards Grid Skeleton */}
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
          {[1, 2, 3].map((i) => (
            <div
              key={i}
              className="bg-white border border-[#edf1f3] rounded-3xl overflow-hidden shadow-xs space-y-4"
            >
              <div className="h-48 w-full bg-slate-100" />
              <div className="p-6 space-y-3">
                <div className="h-3 w-20 bg-slate-200 rounded-md" />
                <div className="h-5 w-full bg-slate-200 rounded-md" />
                <div className="h-3 w-3/4 bg-slate-100 rounded-md" />
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
