@extends('admin.layouts.app')

@section('title', 'Partner Applications')
@section('page_title', 'Engineer Applications')
@section('page_subtitle', 'Inbound candidate vetting, qualifications verification, and automated account provisioning')

@section('content')
<div class="space-y-6">
    <!-- Filter Tabs -->
    <div class="flex items-center gap-2 p-1.5 glass-panel rounded-2xl w-fit">
        <a href="{{ route('admin.applications', ['status' => 'all']) }}" 
           class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $status === 'all' ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
            All Applications
        </a>
        <a href="{{ route('admin.applications', ['status' => 'pending']) }}" 
           class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $status === 'pending' ? 'bg-amber-500 text-slate-950 font-bold shadow-md shadow-amber-500/20' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
            Pending Review
        </a>
        <a href="{{ route('admin.applications', ['status' => 'approved']) }}" 
           class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $status === 'approved' ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
            Approved
        </a>
        <a href="{{ route('admin.applications', ['status' => 'rejected']) }}" 
           class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $status === 'rejected' ? 'bg-rose-500 text-white font-bold shadow-md shadow-rose-500/20' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
            Rejected
        </a>
    </div>

    <!-- Candidate Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($applications as $app)
            <div class="glass-panel rounded-3xl p-6 flex flex-col justify-between space-y-4 hover:border-white/20 transition-all">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase {{ $app->status === 'approved' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : ($app->status === 'rejected' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : 'bg-amber-500/20 text-amber-400 border border-amber-500/30') }}">
                            {{ $app->status }}
                        </span>
                        <span class="text-[10px] font-mono text-slate-400">
                            {{ $app->created_at->format('d M Y') }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between">
                        <a href="{{ route('admin.applications.show', $app->id) }}" class="text-base font-bold text-white tracking-tight hover:text-emerald-400 transition-colors">
                            {{ $app->name }}
                        </a>
                        <a href="{{ route('admin.applications.show', $app->id) }}" class="text-xs text-slate-400 hover:text-emerald-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </a>
                    </div>

                    <div class="mt-3 space-y-1.5 text-xs text-slate-300">
                        <div class="flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            <span class="truncate">{{ $app->email }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                            {{ $app->phone }}
                        </div>
                        <div class="flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                            {{ $app->postcode }} (Radius: {{ $app->radius_miles ?? 30 }} mi)
                        </div>
                    </div>

                    @if($app->cover_note)
                        <div class="mt-4 p-3 rounded-xl bg-white/[0.02] border border-white/5 text-xs text-slate-400 italic line-clamp-2">
                            "{{ $app->cover_note }}"
                        </div>
                    @endif
                </div>

                <div class="pt-4 border-t border-white/5 space-y-2">
                    <a href="{{ route('admin.applications.show', $app->id) }}" 
                       class="w-full py-2 rounded-xl bg-white/5 hover:bg-white/10 text-white font-semibold text-xs flex items-center justify-center gap-1.5 transition-colors">
                        Review Application
                    </a>

                    @if($app->status === 'pending')
                        <div class="flex gap-2">
                            <form action="{{ route('admin.applications.approve', $app->id) }}" method="POST" class="flex-1">
                                @csrf
                                <button type="submit" onclick="return confirm('Approve {{ $app->name }}? This will provision an account and send a welcome email.')"
                                        class="w-full py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs flex items-center justify-center gap-1.5 shadow-md shadow-emerald-500/20 cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    Approve
                                </button>
                            </form>

                            <form action="{{ route('admin.applications.reject', $app->id) }}" method="POST">
                                @csrf
                                <button type="submit" onclick="return confirm('Reject application for {{ $app->name }}?')"
                                        class="px-3 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 text-xs font-semibold cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-3 py-16 text-center text-slate-400 glass-panel rounded-3xl">
                No candidate applications found for this filter.
            </div>
        @endforelse
    </div>

    <div class="p-4 border-t border-white/5">
        {{ $applications->links() }}
    </div>
</div>
@endsection
