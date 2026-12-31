@extends('admin.layouts.app')

@section('title', 'Platform Overview')
@section('page_title', 'Platform Overview')
@section('page_subtitle', 'Executive telemetry and real-time operations feed')

@section('content')
<div class="space-y-8">
    <!-- Top Metric Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Revenue -->
        <div class="glass-panel rounded-2xl p-5 relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-300 tracking-wide uppercase">Gross Platform Revenue</span>
                <div class="p-2 rounded-xl border text-emerald-400 bg-emerald-500/10 border-emerald-500/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-2xl font-bold text-white tracking-tight font-mono">
                    £{{ number_format($kpis['total_revenue'], 2) }}
                </div>
            </div>
        </div>

        <!-- Bookings -->
        <div class="glass-panel rounded-2xl p-5 relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-300 tracking-wide uppercase">Total Bookings</span>
                <div class="p-2 rounded-xl border text-blue-400 bg-blue-500/10 border-blue-500/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-2xl font-bold text-white tracking-tight font-mono">
                    {{ $kpis['total_bookings'] }}
                </div>
            </div>
        </div>

        <!-- Active Engineers -->
        <div class="glass-panel rounded-2xl p-5 relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-300 tracking-wide uppercase">Active Engineers</span>
                <div class="p-2 rounded-xl border text-purple-400 bg-purple-500/10 border-purple-500/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-white tracking-tight font-mono">
                    {{ $kpis['active_engineers'] }}
                </div>
                <div class="text-xs font-semibold text-purple-400">
                    Certified Roster
                </div>
            </div>
        </div>

        <!-- Pending Payouts -->
        <div class="glass-panel rounded-2xl p-5 relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-300 tracking-wide uppercase">Pending Payouts</span>
                <div class="p-2 rounded-xl border text-amber-400 bg-amber-500/10 border-amber-500/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
            </div>
            <div class="mt-4 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-white tracking-tight font-mono">
                    £{{ number_format($kpis['pending_payouts_amount'], 2) }}
                </div>
                <div class="text-xs font-semibold text-amber-400">
                    {{ $kpis['pending_payouts_count'] }} requests
                </div>
            </div>
        </div>
    </div>

    <!-- Urgent Operator Queue -->
    <div class="glass-panel rounded-3xl p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-sm font-bold text-white tracking-wide uppercase">Urgent Operator Queue</h2>
                <p class="text-xs text-slate-400 mt-0.5">Direct actions requiring administrative dispatch or approval</p>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-400">
                <span>Completed Jobs:</span>
                <span class="font-mono font-bold text-white">{{ $kpis['completed_jobs'] }}</span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="{{ route('admin.bookings', ['status' => 'unassigned']) }}" class="flex items-center justify-between p-3.5 rounded-2xl bg-amber-500/10 border border-amber-500/20 hover:bg-amber-500/15 transition-all group">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-amber-500/20 text-amber-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div>
                        <div class="text-xs font-bold text-white">{{ $kpis['unassigned_bookings'] }} Unassigned Bookings</div>
                        <div class="text-[11px] text-slate-400">Requires engineer dispatch</div>
                    </div>
                </div>
                <svg class="w-4 h-4 text-amber-400 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>

            <a href="{{ route('admin.applications') }}" class="flex items-center justify-between p-3.5 rounded-2xl bg-blue-500/10 border border-blue-500/20 hover:bg-blue-500/15 transition-all group">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-blue-500/20 text-blue-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                    </div>
                    <div>
                        <div class="text-xs font-bold text-white">{{ $kpis['pending_applications'] }} Partner Applications</div>
                        <div class="text-[11px] text-slate-400">Review candidate credentials</div>
                    </div>
                </div>
                <svg class="w-4 h-4 text-blue-400 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>

            <a href="{{ route('admin.payouts') }}" class="flex items-center justify-between p-3.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 hover:bg-emerald-500/15 transition-all group">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-emerald-500/20 text-emerald-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </div>
                    <div>
                        <div class="text-xs font-bold text-white">{{ $kpis['pending_payouts_count'] }} Payouts Awaiting Wire</div>
                        <div class="text-[11px] text-slate-400">£{{ number_format($kpis['pending_payouts_amount'], 2) }} ready for BACS</div>
                    </div>
                </div>
                <svg class="w-4 h-4 text-emerald-400 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>
    </div>

    <!-- Requested (QR / direct link) engineer was unavailable -->
    @if($engineer_unavailable_bookings->isNotEmpty())
        <div class="glass-panel rounded-3xl p-6">
            <div class="flex items-center justify-between gap-4 mb-4">
                <div>
                    <h2 class="text-sm font-bold text-white tracking-wide uppercase">Requested Engineer Unavailable ({{ $kpis['engineer_unavailable_bookings'] }})</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Customers who booked a specific engineer who was not free. A nearby engineer is assigned automatically when one is available.</p>
                </div>
                <a href="{{ route('admin.bookings', ['status' => 'engineer_unavailable']) }}" class="text-xs text-emerald-400 hover:text-emerald-300 font-semibold whitespace-nowrap">View All</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-white/5 text-slate-400 uppercase tracking-wider text-[10px]">
                            <th class="pb-3 pr-4 font-semibold">Reference</th>
                            <th class="pb-3 pr-4 font-semibold">Customer</th>
                            <th class="pb-3 pr-4 font-semibold">Appointment</th>
                            <th class="pb-3 pr-4 font-semibold">Requested</th>
                            <th class="pb-3 pr-4 font-semibold">Reason</th>
                            <th class="pb-3 font-semibold">Now With</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @foreach($engineer_unavailable_bookings as $b)
                            <tr class="hover:bg-white/[0.02] transition-colors">
                                <td class="py-3.5 pr-4 font-mono font-bold text-emerald-400"><a href="{{ route('admin.bookings.show', $b->id) }}" class="hover:underline">{{ $b->reference }}</a></td>
                                <td class="py-3.5 pr-4 font-medium text-white">{{ $b->customer_name }} <span class="font-mono text-slate-400">{{ $b->customer_postcode }}</span></td>
                                <td class="py-3.5 pr-4 text-slate-300">{{ $b->preferred_date->format('D j M Y') }}<div class="text-[10px] text-slate-400">{{ $b->preferred_time_slot }}</div></td>
                                <td class="py-3.5 pr-4 text-slate-300">{{ $b->job->referredEngineer?->user?->name ?? 'Former engineer' }}</td>
                                <td class="py-3.5 pr-4 text-slate-300">{{ $b->job->referred_unavailable_reason }}</td>
                                <td class="py-3.5 font-semibold {{ $b->job->engineer ? 'text-white' : 'text-amber-400' }}">{{ $b->job->engineer?->user?->name ?? 'Needs an engineer' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Recent Bookings Feed -->
    <div class="glass-panel rounded-3xl p-6">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h2 class="text-sm font-bold text-white tracking-wide uppercase">Recent Bookings Feed</h2>
                <p class="text-xs text-slate-400 mt-0.5">Real-time service bookings across United Kingdom postcodes</p>
            </div>
            <a href="{{ route('admin.bookings') }}" class="text-xs text-emerald-400 hover:text-emerald-300 font-semibold flex items-center gap-1">
                View All Bookings <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-white/5 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="pb-3 font-semibold">Reference</th>
                        <th class="pb-3 font-semibold">Customer</th>
                        <th class="pb-3 font-semibold">Postcode</th>
                        <th class="pb-3 font-semibold">Amount</th>
                        <th class="pb-3 font-semibold">Status</th>
                        <th class="pb-3 font-semibold">Assigned Engineer</th>
                        <th class="pb-3 font-semibold">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($recent_bookings as $b)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="py-3.5 font-mono font-bold text-emerald-400">{{ $b->reference }}</td>
                            <td class="py-3.5 font-medium text-white">{{ $b->customer_name }}</td>
                            <td class="py-3.5 font-mono text-slate-300">{{ $b->customer_postcode ?? $b->postcode ?? 'N/A' }}</td>
                            <td class="py-3.5 font-mono text-white font-bold">£{{ number_format($b->total_amount, 2) }}</td>
                            <td class="py-3.5">
                                @php
                                    $st = $b->status ?? 'pending';
                                    $badgeClass = match($st) {
                                        'completed' => 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30',
                                        'confirmed' => 'bg-blue-500/20 text-blue-400 border border-blue-500/30',
                                        'in_progress' => 'bg-purple-500/20 text-purple-400 border border-purple-500/30',
                                        'assigned' => 'bg-amber-500/20 text-amber-400 border border-amber-500/30',
                                        'cancelled' => 'bg-rose-500/20 text-rose-400 border border-rose-500/30',
                                        default => 'bg-slate-500/20 text-slate-300 border border-slate-500/30'
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $badgeClass }}">
                                    {{ strtoupper(str_replace('_', ' ', $st)) }}
                                </span>
                            </td>
                            <td class="py-3.5 text-slate-300">
                                @if($b->job && $b->job->engineer && $b->job->engineer->user)
                                    @if($b->status === 'assigned')
                                        <div class="flex items-center gap-1.5" title="Dispatched — Awaiting Acceptance">
                                            <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                                            <span class="text-white font-medium">{{ $b->job->engineer->user->name }}</span>
                                            <span class="text-[10px] text-amber-400/90 font-normal">(Awaiting)</span>
                                        </div>
                                    @else
                                        <span class="text-white font-medium flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                            {{ $b->job->engineer->user->name }}
                                        </span>
                                    @endif
                                @else
                                    <span class="text-slate-400 font-semibold text-[11px] bg-white/5 border border-white/10 px-2 py-0.5 rounded">
                                        Unassigned
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 text-slate-400 font-mono text-[11px]">{{ $b->created_at->format('d M Y, H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">No bookings recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
