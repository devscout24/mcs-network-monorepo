@extends('admin.layouts.app')

@section('title', 'Jobs Lifecycle Monitor')
@section('page_title', 'Jobs Lifecycle Monitor')
@section('page_subtitle', 'End-to-end service job tracking from dispatch through checklist completion, photo evidence, and payout')

@section('content')
<div class="space-y-6">
    <!-- Header Controls: Search & Status Filters -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <!-- Status Filter Tabs -->
        <div class="flex items-center gap-1.5 p-1.5 glass-panel rounded-2xl overflow-x-auto w-fit max-w-full">
            @php
                $statusTabs = [
                    'all' => 'All Jobs',
                    'new' => 'New / Dispatched',
                    'accepted' => 'Accepted',
                    'in_progress' => 'In Progress',
                    'awaiting_mcs_signoff' => 'Awaiting Verification',
                    'completed' => 'Completed',
                    'cancelled' => 'Cancelled',
                ];
            @endphp
            @foreach($statusTabs as $tabKey => $tabLabel)
                <a href="{{ route('admin.jobs', array_merge(request()->query(), ['status' => $tabKey, 'page' => 1])) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition-all {{ $status === $tabKey ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-600/20' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>

        <!-- Search Bar -->
        <form method="GET" action="{{ route('admin.jobs') }}" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative w-full sm:w-72">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Search ref, customer, postcode, engineer..."
                       class="w-full pl-9 pr-4 py-2 rounded-xl bg-white/4 border border-white/10 text-white text-xs placeholder:text-slate-500 focus:outline-none focus:border-emerald-500/50">
                <svg class="w-4 h-4 text-slate-500 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-white text-xs font-semibold transition-colors">
                Filter
            </button>
            @if($search)
                <a href="{{ route('admin.jobs', ['status' => $status]) }}" class="px-3 py-2 rounded-xl bg-rose-500/10 text-rose-400 text-xs font-semibold hover:bg-rose-500/20 transition-colors">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Jobs Table -->
    <div class="glass-panel rounded-3xl overflow-hidden border border-white/5">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-white/5 text-[11px] uppercase tracking-wider text-slate-400 bg-white/1">
                        <th class="py-4 px-6 font-bold">Job / Booking Ref</th>
                        <th class="py-4 px-6 font-bold">Customer & Location</th>
                        <th class="py-4 px-6 font-bold">Assigned Engineer</th>
                        <th class="py-4 px-6 font-bold">Channel / Type</th>
                        <th class="py-4 px-6 font-bold">Status</th>
                        <th class="py-4 px-6 font-bold">Date & Price</th>
                        <th class="py-4 px-6 font-bold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5 text-xs text-slate-300">
                    @forelse($jobs as $job)
                        <tr class="hover:bg-white/2 transition-colors">
                            <!-- Ref & Vehicle -->
                            <td class="py-4 px-6">
                                <div class="font-bold text-white font-mono flex items-center gap-1.5">
                                    <a href="{{ route('admin.jobs.show', $job->id) }}" class="hover:text-emerald-400 transition-colors">
                                        #JOB-{{ str_pad($job->id, 5, '0', STR_PAD_LEFT) }}
                                    </a>
                                </div>
                                @if($job->booking)
                                    <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                        Ref: {{ $job->booking->reference }}
                                    </div>
                                    @if($job->booking->vehicle)
                                        <div class="text-[11px] text-emerald-400 font-medium mt-1">
                                            {{ $job->booking->vehicle->year }} {{ $job->booking->vehicle->make }} {{ $job->booking->vehicle->model }}
                                            <span class="font-mono text-slate-400 text-[10px]">({{ $job->booking->vehicle->registration_number }})</span>
                                        </div>
                                    @endif
                                @else
                                    <div class="text-[11px] text-slate-500 italic">No linked booking</div>
                                @endif
                            </td>

                            <!-- Customer & Location -->
                            <td class="py-4 px-6">
                                @if($job->booking)
                                    <div class="font-semibold text-white">{{ $job->booking->customer_name }}</div>
                                    <div class="text-[11px] text-slate-400 flex items-center gap-1 mt-0.5">
                                        <svg class="w-3 h-3 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                                        {{ $job->booking->customer_postcode }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">{{ $job->booking->customer_phone }}</div>
                                @else
                                    <span class="text-slate-500">—</span>
                                @endif
                            </td>

                            <!-- Assigned Engineer -->
                            <td class="py-4 px-6">
                                @if($job->engineer && $job->engineer->user)
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-xs shrink-0">
                                            {{ strtoupper(substr($job->engineer->user->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <a href="{{ route('admin.engineers.show', $job->engineer->id) }}" class="font-semibold text-white hover:text-emerald-400 transition-colors">
                                                {{ $job->engineer->user->name }}
                                            </a>
                                            <div class="text-[10px] text-slate-400 font-mono">{{ $job->engineer->postcode }}</div>
                                        </div>
                                    </div>
                                @else
                                    <span class="px-2 py-0.5 rounded-lg bg-amber-500/10 text-amber-400 text-[10px] font-semibold">
                                        Unassigned
                                    </span>
                                @endif
                            </td>

                            <!-- Channel / Flyer Badge -->
                            <td class="py-4 px-6">
                                <div class="space-y-1">
                                    @if($job->is_flyer_booking)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-purple-500/20 border border-purple-500/30 text-purple-300 text-[10px] font-bold">
                                            <svg class="w-3 h-3 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                                            QR Flyer
                                        </span>
                                    @elseif($job->is_referral)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-cyan-500/20 border border-cyan-500/30 text-cyan-300 text-[10px] font-bold">
                                            Referral Link
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-white/5 text-slate-400 text-[10px]">
                                            Direct Booking
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Status Badge -->
                            <td class="py-4 px-6">
                                @php
                                    $statusClasses = [
                                        'new' => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
                                        'accepted' => 'bg-blue-500/10 text-blue-400 border-blue-500/20',
                                        'in_progress' => 'bg-purple-500/10 text-purple-400 border-purple-500/20',
                                        'completed' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
                                        'cancelled' => 'bg-rose-500/10 text-rose-400 border-rose-500/20',
                                    ];
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $statusClasses[$job->status] ?? 'bg-slate-500/10 text-slate-400' }}">
                                    {{ str_replace('_', ' ', $job->status) }}
                                </span>
                            </td>

                            <!-- Booking Date & Price -->
                            <td class="py-4 px-6">
                                @if($job->booking)
                                    <div class="font-bold text-white">£{{ number_format($job->booking->total_price, 2) }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                        {{ $job->booking->booking_date ? \Carbon\Carbon::parse($job->booking->booking_date)->format('d M Y') : 'TBD' }}
                                        <span class="text-slate-500">({{ $job->booking->time_slot ?? 'Anytime' }})</span>
                                    </div>
                                @else
                                    <span class="text-slate-500">—</span>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="py-4 px-6 text-right">
                                <div class="inline-flex items-center gap-1.5 justify-end">
                                    @if($job->inspection)
                                        <a href="{{ route('admin.jobs.inspection.pdf', $job->id) }}"
                                           target="_blank"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-cyan-500/10 hover:bg-cyan-500 hover:text-slate-950 text-cyan-400 text-xs font-semibold transition-all"
                                           title="Download Inspection Certificate (PDF)">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                            <span>PDF</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('admin.jobs.show', $job->id) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/5 hover:bg-emerald-500 hover:text-slate-950 text-white text-xs font-semibold transition-all">
                                        <span>Details</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-16 text-center text-slate-400">
                                No service jobs found matching the active criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-white/5">
            {{ $jobs->links() }}
        </div>
    </div>
</div>
@endsection
