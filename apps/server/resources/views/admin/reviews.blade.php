@extends('admin.layouts.app')

@section('title', 'Customer Reviews Moderation')
@section('page_title', 'Customer Reviews Moderation')
@section('page_subtitle', 'Audit customer ratings, manage public testimonials, and monitor engineer quality standards')

@section('content')
<div class="space-y-6">
    <!-- KPI Header Stats Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="glass-panel rounded-2xl p-5 space-y-1">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Average Platform Rating</div>
            <div class="flex items-center gap-2 mt-1">
                <span class="text-2xl font-black text-amber-400">★ {{ number_format($stats['average_rating'], 2) }}</span>
                <span class="text-xs text-slate-400">/ 5.0</span>
            </div>
            <div class="text-[10px] text-slate-500">Across verified completions</div>
        </div>

        <div class="glass-panel rounded-2xl p-5 space-y-1">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Customer Reviews</div>
            <div class="text-2xl font-black text-white mt-1">{{ number_format($stats['total_reviews']) }}</div>
            <div class="text-[10px] text-slate-500">Inbound feedback submissions</div>
        </div>

        <div class="glass-panel rounded-2xl p-5 space-y-1">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Publicly Published</div>
            <div class="text-2xl font-black text-emerald-400 mt-1">{{ number_format($stats['published_count']) }}</div>
            <div class="text-[10px] text-slate-500">Live on public engineer profiles</div>
        </div>

        <div class="glass-panel rounded-2xl p-5 space-y-1">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Hidden / Moderated</div>
            <div class="text-2xl font-black text-slate-400 mt-1">{{ number_format($stats['hidden_count']) }}</div>
            <div class="text-[10px] text-slate-500">Hidden from public view</div>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="flex items-center gap-2 p-1.5 glass-panel rounded-2xl w-fit">
        <a href="{{ route('admin.reviews', ['status' => 'all']) }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $status === 'all' ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-600/20' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
            All Reviews ({{ $stats['total_reviews'] }})
        </a>
        <a href="{{ route('admin.reviews', ['status' => 'published']) }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $status === 'published' ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-600/20' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
            Published ({{ $stats['published_count'] }})
        </a>
        <a href="{{ route('admin.reviews', ['status' => 'hidden']) }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $status === 'hidden' ? 'bg-amber-500 text-slate-950 font-bold shadow-md shadow-amber-500/20' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
            Hidden / Pending ({{ $stats['hidden_count'] }})
        </a>
    </div>

    <!-- Reviews Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($reviews as $review)
            <div class="glass-panel rounded-3xl p-6 flex flex-col justify-between space-y-4 hover:border-white/20 transition-all">
                <div class="space-y-3">
                    <!-- Header: Stars & Publish Status -->
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-1.5">
                            <div class="flex items-center text-amber-400 text-base">
                                @for($i = 1; $i <= 5; $i++)
                                    <span>{{ $i <= ($review->overall_rating ?? 5) ? '★' : '☆' }}</span>
                                @endfor
                            </div>
                            <span class="text-xs font-bold text-white">{{ number_format($review->overall_rating ?? 5, 1) }}</span>
                        </div>

                        <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase {{ $review->is_published ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-slate-500/20 text-slate-400 border border-slate-500/30' }}">
                            {{ $review->is_published ? 'Published' : 'Hidden' }}
                        </span>
                    </div>

                    <!-- Sub-ratings -->
                    <div class="grid grid-cols-3 gap-2 py-2 px-3 rounded-xl bg-white/[0.02] border border-white/5 text-[10px]">
                        <div>
                            <span class="text-slate-400">Punctuality:</span>
                            <span class="text-white font-bold ml-1">{{ $review->punctuality_rating ?? '—' }}/5</span>
                        </div>
                        <div>
                            <span class="text-slate-400">Quality:</span>
                            <span class="text-white font-bold ml-1">{{ $review->quality_rating ?? '—' }}/5</span>
                        </div>
                        <div>
                            <span class="text-slate-400">Comms:</span>
                            <span class="text-white font-bold ml-1">{{ $review->communication_rating ?? '—' }}/5</span>
                        </div>
                    </div>

                    <!-- Customer Comment -->
                    <div class="text-xs text-slate-300 leading-relaxed italic bg-white/[0.01] p-3 rounded-xl border border-white/5 min-h-[50px]">
                        "{{ $review->comment ?? 'Customer provided a star rating without textual comments.' }}"
                    </div>

                    <!-- Linked Engineer & Customer -->
                    <div class="space-y-1.5 pt-2 text-xs">
                        @if($review->engineer && $review->engineer->user)
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Technician:</span>
                                <a href="{{ route('admin.engineers.show', $review->engineer->id) }}" class="font-semibold text-emerald-400 hover:underline">
                                    {{ $review->engineer->user->name }}
                                </a>
                            </div>
                        @endif

                        @if($review->job && $review->job->booking)
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Customer:</span>
                                <span class="font-medium text-white">{{ $review->job->booking->customer_name }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Booking Ref:</span>
                                <a href="{{ route('admin.jobs.show', $review->job->id) }}" class="font-mono text-slate-300 hover:text-white underline">
                                    #{{ $review->job->booking->reference }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Footer: Actions & Date -->
                <div class="pt-4 border-t border-white/5 flex items-center justify-between gap-2">
                    <span class="text-[10px] text-slate-500 font-mono">
                        {{ $review->created_at->format('d M Y') }}
                    </span>

                    <div class="flex items-center gap-2">
                        <form action="{{ route('admin.reviews.toggle', $review->id) }}" method="POST">
                            @csrf
                            <button type="submit" 
                                    class="px-3 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $review->is_published ? 'bg-amber-500/10 hover:bg-amber-500/20 text-amber-300 border border-amber-500/20' : 'bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/20' }}">
                                {{ $review->is_published ? 'Hide' : 'Publish' }}
                            </button>
                        </form>

                        <form action="{{ route('admin.reviews.delete', $review->id) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" 
                                    data-confirm="Permanently delete this customer review? This action cannot be undone."
                                    data-confirm-title="Delete Customer Review"
                                    data-confirm-variant="destructive"
                                    data-confirm-button="Delete Review"
                                    class="p-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 transition-colors cursor-pointer" title="Delete Review">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-3 py-16 text-center text-slate-400 glass-panel rounded-3xl">
                No customer reviews found matching the selected filter.
            </div>
        @endforelse
    </div>

    <div class="p-4 border-t border-white/5">
        {{ $reviews->links() }}
    </div>
</div>
@endsection
