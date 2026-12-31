@extends('admin.layouts.app')

@section('title', 'Job #' . str_pad($job->id, 5, '0', STR_PAD_LEFT))
@section('page_title', 'Service Job Details')
@section('page_subtitle', 'Live tracking of digital inspection checklist, on-site photo evidence, and technician earnings')

@section('content')
<div class="space-y-6">
    @if(in_array($job->status, ['awaiting_mcs_signoff', 'in_progress', 'completed']))
    <div class="glass-panel rounded-2xl p-5 space-y-3">
        <h3 class="text-sm font-bold text-white">Job Verification</h3>
        @if($job->verified_at)<p class="text-xs text-emerald-400">Approved {{ $job->verified_at->format('d M Y H:i') }}</p>@endif
        @if($job->rejection_reason)<p class="text-xs text-rose-400">Last rejection: {{ $job->rejection_reason }}</p>@endif
        <div class="flex flex-col sm:flex-row gap-3">
            <form method="POST" action="{{ route('admin.jobs.verify', $job->id) }}">@csrf
                <button class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">Approve</button>
            </form>
            <form method="POST" action="{{ route('admin.jobs.reject', $job->id) }}" class="flex gap-2 flex-1">@csrf
                <input name="rejection_reason" required placeholder="Reason for rejection" class="flex-1 bg-obsidian-850 border border-white/10 rounded-xl px-3 py-2 text-xs text-white">
                <button class="px-4 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold">Reject</button>
            </form>
        </div>
    </div>
    @endif
    <!-- Top Bar Navigation & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.jobs') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Back to Jobs
            </a>
            <span class="text-slate-600">•</span>
            <span class="text-xs font-mono text-emerald-400 font-bold">#JOB-{{ str_pad($job->id, 5, '0', STR_PAD_LEFT) }}</span>
            @if($job->booking)
                <span class="text-slate-600">•</span>
                <a href="{{ route('admin.bookings.show', $job->booking->id) }}" class="text-xs font-mono text-slate-400 hover:text-white underline">
                    Booking {{ $job->booking->reference }}
                </a>
            @endif
        </div>

        <div class="flex items-center gap-3">
            @php
                $statusClasses = [
                    'new' => 'bg-amber-500/20 text-amber-400 border-amber-500/30',
                    'accepted' => 'bg-blue-500/20 text-blue-400 border-blue-500/30',
                    'in_progress' => 'bg-purple-500/20 text-purple-400 border-purple-500/30',
                    'completed' => 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30',
                    'cancelled' => 'bg-rose-500/20 text-rose-400 border-rose-500/30',
                ];
            @endphp
            <span class="text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider border {{ $statusClasses[$job->status] ?? 'bg-slate-500/20 text-slate-400' }}">
                Status: {{ str_replace('_', ' ', $job->status) }}
            </span>

            @if($job->is_flyer_booking)
                <span class="px-3 py-1 rounded-full bg-purple-500/20 text-purple-300 border border-purple-500/30 text-xs font-bold flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                    QR Flyer Booking
                </span>
            @elseif($job->is_referral)
                <span class="px-3 py-1 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 text-xs font-bold">
                    Referral Link Booking
                </span>
            @endif

            @if($job->inspection)
                <button type="button" onclick="document.getElementById('shareReportModal').classList.remove('hidden')" class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-xs font-bold flex items-center gap-1.5 hover:bg-emerald-500/30 transition-colors cursor-pointer shadow-xs">
                    <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    <span>Email Report to Customer</span>
                </button>
                <a href="{{ route('admin.jobs.inspection', $job->id) }}" class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-xs font-bold flex items-center gap-1.5 hover:bg-emerald-500/30 transition-colors">
                    <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Inspection Report</span>
                </a>
                <a href="{{ route('admin.jobs.inspection.pdf', $job->id) }}" target="_blank" class="px-3 py-1 rounded-full bg-emerald-600/30 text-emerald-300 border border-emerald-500/40 text-xs font-bold flex items-center gap-1.5 hover:bg-emerald-600/40 transition-colors">
                    <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Download PDF</span>
                </a>
            @endif
        </div>
    </div>

    @include('admin.partials.engineer-unavailable-notice', ['job' => $job])

    <!-- Quick Financial & Operational KPI Bar -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="glass-panel rounded-2xl p-4">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Gross Booking Value</div>
            <div class="text-xl font-black text-white mt-1">£{{ number_format($job->booking->total_price ?? 0, 2) }}</div>
            <div class="text-[10px] text-slate-500 mt-0.5">Charged to customer card</div>
        </div>

        <div class="glass-panel rounded-2xl p-4">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Platform Commission</div>
            <div class="text-xl font-black text-emerald-400 mt-1">
                £{{ number_format($job->earning->platform_fee ?? (($job->booking->total_price ?? 0) * 0.15), 2) }}
            </div>
            <div class="text-[10px] text-slate-500 mt-0.5">Retained platform margin</div>
        </div>

        <div class="glass-panel rounded-2xl p-4">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Engineer Payout (Net)</div>
            <div class="text-xl font-black text-blue-400 mt-1">
                £{{ number_format($job->earning->net_amount ?? (($job->booking->total_price ?? 0) * 0.85), 2) }}
            </div>
            <div class="text-[10px] text-slate-500 mt-0.5">Accrued to engineer wallet</div>
        </div>

        <div class="glass-panel rounded-2xl p-4">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Evidence Status</div>
            <div class="text-xl font-black text-purple-400 mt-1">
                {{ $job->photos->count() }} Photos
            </div>
            <div class="text-[10px] text-slate-500 mt-0.5">{{ $job->checklistResponses->count() }} checklist checkpoints</div>
        </div>
    </div>

    <!-- Main Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Execution Details & Checklist (2 cols) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Lifecycle Timeline Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <h3 class="text-sm font-bold text-white tracking-tight flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Job Execution Timeline
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-2">
                    <div class="p-3 rounded-2xl bg-white/2 border border-white/5">
                        <div class="text-[10px] uppercase font-bold text-slate-400">Created / Dispatched</div>
                        <div class="text-xs font-semibold text-white mt-1">{{ $job->created_at->format('d M Y') }}</div>
                        <div class="text-[10px] text-slate-500 font-mono">{{ $job->created_at->format('H:i') }}</div>
                    </div>

                    <div class="p-3 rounded-2xl bg-white/2 border border-white/5">
                        <div class="text-[10px] uppercase font-bold text-slate-400">Technician Accepted</div>
                        <div class="text-xs font-semibold text-white mt-1">
                            {{ $job->accepted_at ? $job->accepted_at->format('d M Y') : 'Pending' }}
                        </div>
                        <div class="text-[10px] text-slate-500 font-mono">
                            {{ $job->accepted_at ? $job->accepted_at->format('H:i') : '—' }}
                        </div>
                    </div>

                    <div class="p-3 rounded-2xl bg-white/2 border border-white/5">
                        <div class="text-[10px] uppercase font-bold text-slate-400">Inspection Started</div>
                        <div class="text-xs font-semibold text-white mt-1">
                            {{ $job->started_at ? $job->started_at->format('d M Y') : 'Pending' }}
                        </div>
                        <div class="text-[10px] text-slate-500 font-mono">
                            {{ $job->started_at ? $job->started_at->format('H:i') : '—' }}
                        </div>
                    </div>

                    <div class="p-3 rounded-2xl bg-white/2 border border-white/5">
                        <div class="text-[10px] uppercase font-bold text-slate-400">Completed & Signed</div>
                        <div class="text-xs font-semibold {{ $job->completed_at ? 'text-emerald-400' : 'text-white' }} mt-1">
                            {{ $job->completed_at ? $job->completed_at->format('d M Y') : 'Incomplete' }}
                        </div>
                        <div class="text-[10px] text-slate-500 font-mono">
                            {{ $job->completed_at ? $job->completed_at->format('H:i') : '—' }}
                        </div>
                    </div>
                </div>

                @if($job->decline_reason)
                    <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-xs text-rose-300">
                        <strong>Technician Decline Reason:</strong> {{ $job->decline_reason }}
                    </div>
                @endif
            </div>

            @if($job->isRepair())
                <!-- Repair Job Workflow & Sign-Off Panel -->
                @php
                    $latestQuote = $job->latestRepairQuote;
                    $proof = $job->repairProof;
                    $appointment = $job->repairAppointment;
                @endphp
                <div class="glass-panel rounded-3xl p-6 space-y-6 border border-emerald-500/30 bg-linear-to-br from-emerald-500/3 to-transparent">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-white/5">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-white flex items-center gap-2">
                                    Repair Job Management
                                    @if($proof && $proof->signed_off_at)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                            Signed Off & Paid Out
                                        </span>
                                    @elseif($proof)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-purple-500/20 text-purple-400 border border-purple-500/30">
                                            Proof Submitted — Awaiting Sign-Off
                                        </span>
                                    @elseif($appointment)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-blue-500/20 text-blue-400 border border-blue-500/30">
                                            Repair Visit Booked
                                        </span>
                                    @elseif($latestQuote && $latestQuote->status === 'paid')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                            Quote Paid — Order Parts
                                        </span>
                                    @elseif($latestQuote)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                            Quote v{{ $latestQuote->version }} ({{ strtoupper($latestQuote->status) }})
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-slate-500/20 text-slate-400 border border-white/10">
                                            Awaiting Engineer Quote
                                        </span>
                                    @endif
                                </h3>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    Full repair lifecycle: Assessment & Quote &rarr; Upfront Payment &rarr; Parts & Booking &rarr; Video Proof & Sign-Off
                                </p>
                            </div>
                        </div>

                        @if($latestQuote)
                            <div class="text-right">
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Quote Total</div>
                                <div class="text-lg font-black text-white">£{{ number_format($latestQuote->total_amount, 2) }}</div>
                                <div class="text-[10px] text-emerald-400 font-medium">Engineer pot: £{{ number_format($latestQuote->engineer_earnings, 2) }}</div>
                            </div>
                        @endif
                    </div>

                    @if($latestQuote)
                        <!-- Quotation Breakdown Card -->
                        <div class="p-4 rounded-2xl bg-white/2 border border-white/5 space-y-3">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-white flex items-center gap-1.5">
                                    <span>Quotation Version {{ $latestQuote->version }}</span>
                                    <span class="text-slate-500 font-mono">({{ $latestQuote->created_at->format('d M Y, H:i') }})</span>
                                </span>
                                <span class="text-slate-400">Status: <strong class="text-white uppercase">{{ $latestQuote->status }}</strong></span>
                            </div>

                            @if($latestQuote->items->count() > 0)
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-xs">
                                        <thead>
                                            <tr class="text-slate-500 border-b border-white/5 text-[10px] uppercase">
                                                <th class="pb-2">Type</th>
                                                <th class="pb-2">Description</th>
                                                <th class="pb-2 text-right">Trade / Hrs</th>
                                                <th class="pb-2 text-right">Customer Price</th>
                                                <th class="pb-2 text-right">Engineer Share</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-white/5 text-slate-300">
                                            @foreach($latestQuote->items as $item)
                                                <tr>
                                                    <td class="py-2 capitalize font-mono text-[11px] text-amber-400">{{ $item->type }}</td>
                                                    <td class="py-2 text-white">{{ $item->description }}</td>
                                                    <td class="py-2 text-right font-mono text-slate-400">
                                                        @if($item->type === 'labour')
                                                            {{ $item->hours }} hrs
                                                        @elseif($item->cost_price)
                                                            £{{ number_format($item->cost_price, 2) }}
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                    <td class="py-2 text-right font-mono text-white font-semibold">£{{ number_format($item->sell_price, 2) }}</td>
                                                    <td class="py-2 text-right font-mono text-emerald-400">
                                                        @if($item->type === 'labour')
                                                            £{{ number_format(($item->total_price ?? ($item->hours * ($item->hourly_rate ?? 80))) * 0.85, 2) }}
                                                        @elseif($item->type === 'part')
                                                            £{{ number_format(($item->cost_price ?? 0) * 0.10, 2) }}
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot class="border-t border-white/10 font-bold text-xs text-white">
                                            <tr>
                                                <td colspan="3" class="pt-2 text-right text-slate-400">Subtotal:</td>
                                                <td class="pt-2 text-right font-mono">£{{ number_format($latestQuote->subtotal, 2) }}</td>
                                                <td class="pt-2 text-right font-mono text-emerald-400">£{{ number_format($latestQuote->engineer_earnings, 2) }}</td>
                                            </tr>
                                            <tr>
                                                <td colspan="3" class="text-right text-slate-400">VAT (20%):</td>
                                                <td class="text-right font-mono">£{{ number_format($latestQuote->vat_amount, 2) }}</td>
                                                <td></td>
                                            </tr>
                                            <tr class="text-sm">
                                                <td colspan="3" class="text-right text-emerald-400">Total Billed:</td>
                                                <td class="text-right font-mono text-emerald-400 font-black">£{{ number_format($latestQuote->total_amount, 2) }}</td>
                                                <td></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            @endif

                            @if($latestQuote->customer_declined_reason)
                                <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-xs text-rose-300">
                                    <strong>Customer Decline Reason:</strong> {{ $latestQuote->customer_declined_reason }}
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($appointment)
                        <!-- Booked Repair Appointment Card -->
                        <div class="p-4 rounded-2xl bg-blue-500/4 border border-blue-500/20 space-y-2">
                            <h4 class="text-xs font-bold text-blue-400 uppercase tracking-wider flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                Repair Appointment Booked
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                <div>
                                    <div class="text-[10px] text-slate-400 uppercase">Date</div>
                                    <div class="font-bold text-white mt-0.5">
                                        @if($appointment->scheduled_date)
                                            {{ $appointment->scheduled_date instanceof \Carbon\CarbonInterface ? $appointment->scheduled_date->format('d M Y') : \Carbon\Carbon::parse($appointment->scheduled_date)->format('d M Y') }}
                                        @else
                                            Scheduled Date
                                        @endif
                                    </div>
                                </div>
                                <div>
                                    <div class="text-[10px] text-slate-400 uppercase">Time Window</div>
                                    <div class="font-bold text-white mt-0.5">
                                        {{ ucfirst($appointment->time_slot ?? 'morning') }} ({{ ($appointment->time_slot ?? 'morning') === 'afternoon' ? '12:00 PM – 4:00 PM' : '8:00 AM – 12:00 PM' }})
                                    </div>
                                </div>
                                <div>
                                    <div class="text-[10px] text-slate-400 uppercase">Status</div>
                                    <div class="font-bold text-blue-400 mt-0.5 capitalize">
                                        {{ $appointment->status ?? 'Scheduled' }}
                                    </div>
                                </div>
                            </div>
                            @if($appointment->notes)
                                <p class="text-xs text-slate-300 pt-1"><strong>Engineer notes:</strong> {{ $appointment->notes }}</p>
                            @endif
                        </div>
                    @endif

                    @if($proof)
                        <!-- Proof of Work Submission & Admin Sign-Off Card -->
                        <div class="p-4 rounded-2xl bg-purple-500/4 border border-purple-500/20 space-y-4">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold text-purple-400 uppercase tracking-wider flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                                    Proof of Work Evidence
                                </h4>
                                <span class="text-slate-400 text-xs font-mono">Submitted {{ $proof->created_at->format('d M Y, H:i') }}</span>
                            </div>

                            @if($proof->video_url)
                                <div>
                                    <div class="text-xs font-semibold text-slate-300 mb-2">Video Demonstration of Completed Repair:</div>
                                    <video src="{{ $proof->video_url }}" controls class="w-full rounded-xl bg-black max-h-72 border border-white/10 shadow-lg"></video>
                                </div>
                            @endif

                            @if(!empty($proof->photos) && is_array($proof->photos))
                                <div>
                                    <div class="text-xs font-semibold text-slate-300 mb-2">Proof Photos ({{ count($proof->photos) }}):</div>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                        @foreach($proof->photos as $photo)
                                            <a href="{{ $photo }}" target="_blank" class="block aspect-video rounded-xl overflow-hidden border border-white/10 hover:border-emerald-500 transition-colors">
                                                <img src="{{ $photo }}" alt="Repair proof" class="w-full h-full object-cover">
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if($proof->engineer_notes)
                                <div class="text-xs text-slate-300">
                                    <strong>Engineer Work Summary:</strong> {{ $proof->engineer_notes }}
                                </div>
                            @endif

                            <!-- Senior Admin Sign-Off Area -->
                            <div class="pt-4 border-t border-white/10">
                                @if($proof->signed_off_at)
                                    <div class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-between">
                                        <div>
                                            <div class="text-xs font-bold text-emerald-400 flex items-center gap-1.5">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                Signed Off by {{ $proof->signedOffBy->name ?? 'Senior MCS Admin' }}
                                            </div>
                                            <div class="text-[11px] text-slate-400 mt-0.5">
                                                Verified on {{ $proof->signed_off_at->format('d M Y, H:i') }}. Engineer earnings of £{{ number_format($latestQuote->engineer_earnings ?? 0, 2) }} released to wallet ledger.
                                            </div>
                                            @if($proof->admin_notes)
                                                <div class="text-[11px] text-slate-300 mt-1 italic">"{{ $proof->admin_notes }}"</div>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <form action="{{ route('admin.jobs.repair.signoff', $job->id) }}" method="POST" class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/20 space-y-3">
                                        @csrf
                                        <div class="flex items-center gap-2 text-xs font-bold text-amber-300">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                            Senior Admin Repair Sign-Off Required
                                        </div>
                                        <p class="text-xs text-slate-300">
                                            Review the video demonstration and photo evidence above. Once verified, click below to sign off the repair, mark the job complete, and immediately release the £{{ number_format($latestQuote->engineer_earnings ?? 0, 2) }} pot to the engineer.
                                        </p>
                                        <textarea name="admin_notes" rows="2" class="w-full text-xs rounded-xl bg-black/40 border border-white/10 text-white p-2.5 focus:border-amber-500 focus:outline-none" placeholder="Optional audit verification notes..."></textarea>
                                        <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition-colors flex items-center justify-center gap-2 cursor-pointer shadow-lg shadow-emerald-600/20">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                            <span>Verify Proof & Sign Off Repair</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            @if($job->inspection)
                <!-- Digital Inspection Report Overview Card -->
                <div class="glass-panel rounded-3xl p-6 space-y-4 border border-emerald-500/30 bg-linear-to-br from-emerald-500/3 to-transparent">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-white flex items-center gap-2">
                                    {{ $job->inspection->form->name ?? 'Standard Digital Inspection Form' }}
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider {{ $job->inspection->status === 'submitted' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-400 border border-amber-500/30' }}">
                                        {{ $job->inspection->status === 'submitted' ? 'Certified & Dual-Signed' : ucfirst(str_replace('_', ' ', $job->inspection->status)) }}
                                    </span>
                                </h3>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    Full 4-sheet digital record: Checkpoints, test readings, damp survey, and dual signature audit trail.
                                </p>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex items-center gap-2 flex-wrap">
                            <a href="{{ route('admin.jobs.inspection.pdf', $job->id) }}" target="_blank"
                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition-colors shadow-lg shadow-emerald-600/20">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                <span>Download PDF</span>
                            </a>
                            <button type="button" onclick="document.getElementById('shareReportModal').classList.remove('hidden')"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs transition-colors shadow-lg shadow-emerald-700/20 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                <span>Email to Customer</span>
                            </button>
                            <a href="{{ route('admin.jobs.inspection', $job->id) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-white font-semibold text-xs transition-colors">
                                <span>View 4 Sheets &rarr;</span>
                            </a>
                        </div>
                    </div>

                    <!-- Email Delivery Status Bar -->
                    <div class="pt-3 border-t border-white/5 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="text-slate-400">Customer Delivery:</span>
                            @if($job->inspection->last_emailed_at)
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 font-mono text-[11px] font-bold border border-emerald-500/20 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    Emailed to {{ $job->inspection->last_emailed_to }} on {{ $job->inspection->last_emailed_at->format('d M Y, H:i') }}
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-500/10 text-slate-400 font-mono text-[11px] border border-white/5">
                                    Not yet shared via email
                                </span>
                            @endif
                        </div>

                        <div class="text-[11px] text-slate-500 font-mono">
                            Job Ref: {{ $job->booking?->reference ?? 'JOB-' . $job->id }}
                        </div>
                    </div>
                </div>
            @endif

            <!-- Digital Checklist Responses -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-white tracking-tight flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Digital Inspection Checklist ({{ $job->checklistResponses->count() }} checkpoints)
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">Recorded live by mobile engineer via digital report app</p>
                    </div>

                    <!-- Filter / Summary Badges -->
                    <div class="flex items-center gap-1.5 text-[10px]">
                        @php
                            $passCount = $job->checklistResponses->where('status', 'pass')->count();
                            $failCount = $job->checklistResponses->where('status', 'fail')->count();
                            $advCount = $job->checklistResponses->where('status', 'advisory')->count();
                        @endphp
                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 font-bold border border-emerald-500/20">
                            {{ $passCount }} Pass
                        </span>
                        @if($advCount > 0)
                            <span class="px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-400 font-bold border border-amber-500/20">
                                {{ $advCount }} Advisory
                            </span>
                        @endif
                        @if($failCount > 0)
                            <span class="px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-400 font-bold border border-rose-500/20">
                                {{ $failCount }} Fail
                            </span>
                        @endif
                    </div>
                </div>

                @if($job->checklistResponses->isNotEmpty())
                    @php
                        $groupedChecklist = $job->checklistResponses->groupBy('section');
                    @endphp

                    <div class="space-y-4 pt-2">
                        @foreach($groupedChecklist as $section => $items)
                            <div class="rounded-2xl border border-white/5 bg-white/1 overflow-hidden">
                                <div class="px-4 py-2.5 bg-white/3 border-b border-white/5 flex items-center justify-between">
                                    <span class="text-xs font-bold text-white uppercase tracking-wider">{{ $section }}</span>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $items->count() }} items</span>
                                </div>
                                <div class="divide-y divide-white/5">
                                    @foreach($items as $item)
                                        <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-white/1">
                                            <div class="space-y-1">
                                                <div class="text-xs font-semibold text-slate-200">{{ $item->item_name }}</div>
                                                @if($item->notes)
                                                    <div class="text-[11px] text-slate-400 italic">
                                                        Note: "{{ $item->notes }}"
                                                    </div>
                                                @endif
                                            </div>

                                            <div>
                                                @if($item->status === 'pass')
                                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-[10px] font-bold uppercase">
                                                        ✓ Pass
                                                    </span>
                                                @elseif($item->status === 'fail')
                                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-500/20 text-rose-400 border border-rose-500/30 text-[10px] font-bold uppercase">
                                                        ✗ Fail
                                                    </span>
                                                @elseif($item->status === 'advisory')
                                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-400 border border-amber-500/30 text-[10px] font-bold uppercase">
                                                        ! Advisory
                                                    </span>
                                                @else
                                                    <span class="px-2.5 py-0.5 rounded-full bg-slate-500/20 text-slate-400 text-[10px] font-bold uppercase">
                                                        N/A
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center text-slate-400 text-xs italic bg-white/1 rounded-2xl border border-white/5">
                        No checklist items submitted yet. Technician will complete inspection checklist upon vehicle arrival.
                    </div>
                @endif
            </div>

            <!-- Photo & Video Evidence Gallery -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-white tracking-tight flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            On-Site Photo &amp; Video Evidence ({{ $job->photos->count() }})
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">Photos and videos captured during inspection — click to open or play</p>
                    </div>
                </div>

                @if($job->photos->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 pt-2">
                        @foreach($job->photos as $photo)
                            @php
                                $isVideo = ($photo->media_type === 'video') || preg_match('/\.(mp4|mov|webm|m4v|avi)$/i', (string) $photo->photo_url);
                            @endphp
                            @if($isVideo)
                                <div class="rounded-2xl overflow-hidden border border-white/10 bg-slate-900/80 flex flex-col">
                                    <div class="aspect-video bg-black">
                                        <video src="{{ $photo->photo_url }}" controls preload="metadata" class="w-full h-full object-contain bg-black"></video>
                                    </div>
                                    <div class="p-3 flex items-center justify-between gap-2 border-t border-white/5">
                                        <div class="min-w-0">
                                            <div class="text-[11px] text-white font-medium truncate">{{ $photo->caption ?? 'Inspection Video' }}</div>
                                            <div class="text-[9px] text-slate-400 font-mono">{{ $photo->created_at->format('d M Y H:i') }}</div>
                                        </div>
                                        <a href="{{ $photo->photo_url }}" target="_blank" rel="noopener noreferrer"
                                           class="px-2.5 py-1 rounded-lg bg-emerald-600/20 hover:bg-emerald-600/30 text-emerald-400 text-[10px] font-bold shrink-0">
                                            Open ↗
                                        </a>
                                    </div>
                                </div>
                            @else
                                <a href="{{ $photo->photo_url }}" target="_blank" rel="noopener noreferrer"
                                   class="group relative rounded-2xl overflow-hidden border border-white/10 bg-slate-900/60 aspect-video flex flex-col justify-end">
                                    <img src="{{ $photo->photo_url }}" alt="{{ $photo->caption ?? 'Inspection photo' }}"
                                         class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    <div class="absolute inset-0 bg-linear-to-t from-black/80 via-black/20 to-transparent"></div>
                                    <div class="relative p-3">
                                        <div class="text-[11px] text-white font-medium truncate">{{ $photo->caption ?? 'Inspection Photo' }}</div>
                                        <div class="text-[9px] text-slate-400 font-mono">{{ $photo->created_at->format('d M Y H:i') }}</div>
                                    </div>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center text-slate-400 text-xs italic bg-white/1 rounded-2xl border border-white/5">
                        No inspection photos or videos have been uploaded for this job yet.
                    </div>
                @endif
            </div>

            <!-- Technician Engineer Notes -->
            @if($job->engineer_notes)
                <div class="glass-panel rounded-3xl p-6 space-y-3">
                    <h3 class="text-sm font-bold text-white tracking-tight">Technician Comprehensive Summary</h3>
                    <div class="p-4 rounded-2xl bg-white/2 border border-white/5 text-xs text-slate-300 leading-relaxed">
                        {{ $job->engineer_notes }}
                    </div>
                </div>
            @endif
        </div>

        <!-- Right: Engineer, Customer, Vehicle & Finance Sidebar (1 col) -->
        <div class="space-y-6">
            <!-- Assigned Engineer Details -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <h3 class="text-sm font-bold text-white tracking-tight flex items-center justify-between">
                    <span>Assigned Mobile Engineer</span>
                    @if($job->engineer)
                        <a href="{{ route('admin.engineers.show', $job->engineer->id) }}" class="text-xs text-emerald-400 hover:underline">
                            View Profile
                        </a>
                    @endif
                </h3>

                @if($job->engineer && $job->engineer->user)
                    <div class="flex items-center gap-3.5 pt-1">
                        <div class="w-12 h-12 rounded-xl bg-linear-to-tr from-emerald-500 to-teal-400 flex items-center justify-center text-slate-950 text-base font-bold shadow-md shadow-emerald-500/20 shrink-0">
                            {{ strtoupper(substr($job->engineer->user->name, 0, 2)) }}
                        </div>
                        <div>
                            <div class="font-bold text-white text-sm">{{ $job->engineer->user->name }}</div>
                            <div class="text-xs text-slate-400">{{ $job->engineer->user->email }}</div>
                            <div class="text-xs text-slate-400">{{ $job->engineer->user->phone }}</div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-white/5 space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">Postcode / Radius:</span>
                            <span class="text-white font-mono">{{ $job->engineer->postcode }} ({{ $job->engineer->service_radius_miles }} mi)</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">Rating:</span>
                            <span class="text-amber-400 font-bold">★ {{ number_format($job->engineer->average_rating ?? 5.0, 1) }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">Total Completed:</span>
                            <span class="text-white font-bold">{{ $job->engineer->jobs_completed }} jobs</span>
                        </div>
                    </div>
                @else
                    <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/20 text-xs text-amber-300">
                        No engineer is currently assigned to this job.
                    </div>
                @endif
            </div>

            <!-- Customer & Vehicle Details -->
            @if($job->booking)
                <div class="glass-panel rounded-3xl p-6 space-y-4">
                    <h3 class="text-sm font-bold text-white tracking-tight flex items-center justify-between">
                        <span>Customer & Vehicle</span>
                        <a href="{{ route('admin.bookings.show', $job->booking->id) }}" class="text-xs text-emerald-400 hover:underline">
                            Booking Details
                        </a>
                    </h3>

                    <div class="space-y-3 text-xs">
                        <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                            <div class="text-[10px] uppercase font-bold text-slate-400">Customer</div>
                            <div class="font-bold text-white text-sm">{{ $job->booking->customer_name }}</div>
                            <div class="text-slate-400">{{ $job->booking->customer_email }}</div>
                            <div class="text-slate-400">{{ $job->booking->customer_phone }}</div>
                            <div class="text-emerald-400 mt-1 flex items-center gap-1 font-mono text-[11px]">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                                {{ $job->booking->customer_postcode }}
                            </div>
                        </div>

                        @if($job->booking->vehicle)
                            <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                                <div class="text-[10px] uppercase font-bold text-slate-400">Inspected Vehicle</div>
                                <div class="font-bold text-white text-sm">
                                    {{ $job->booking->vehicle->year }} {{ $job->booking->vehicle->make }} {{ $job->booking->vehicle->model }}
                                </div>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="px-2 py-0.5 rounded bg-amber-400 text-slate-950 font-bold font-mono text-xs">
                                        {{ $job->booking->vehicle->registration_number }}
                                    </span>
                                    <span class="text-slate-400 text-[11px]">{{ ucfirst($job->booking->vehicle->vehicle_type ?? 'Vehicle') }}</span>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Customer Feedback & Review -->
            @if($job->review)
                <div class="glass-panel rounded-3xl p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-white tracking-tight">Customer Review</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $job->review->is_published ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-500/20 text-slate-400' }}">
                            {{ $job->review->is_published ? 'Published' : 'Hidden' }}
                        </span>
                    </div>

                    <div class="p-4 rounded-2xl bg-white/2 border border-white/5 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center text-amber-400 text-base">
                                @for($i = 1; $i <= 5; $i++)
                                    <span>{{ $i <= ($job->review->overall_rating ?? 5) ? '★' : '☆' }}</span>
                                @endfor
                            </div>
                            <span class="font-bold text-white text-sm">{{ $job->review->overall_rating ?? 5 }}.0</span>
                        </div>

                        @if($job->review->comment)
                            <div class="text-xs text-slate-300 italic">
                                "{{ $job->review->comment }}"
                            </div>
                        @endif

                        <div class="pt-2 border-t border-white/5 flex items-center justify-between">
                            <span class="text-[10px] text-slate-500 font-mono">{{ $job->review->created_at->format('d M Y') }}</span>
                            <form action="{{ route('admin.reviews.toggle', $job->review->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="text-[10px] font-semibold text-emerald-400 hover:underline">
                                    {{ $job->review->is_published ? 'Hide Review' : 'Publish Review' }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Share Inspection Report via Email Modal -->
@if($job->inspection)
<div id="shareReportModal" class="fixed inset-0 z-50 bg-obsidian-950/80 backdrop-blur-sm hidden">
    <div class="w-full h-full flex items-center justify-center p-4">
    <div class="glass-panel w-full max-w-lg rounded-3xl p-6 border border-white/10 shadow-2xl space-y-5 bg-[#0e1726]">
        <div class="flex items-center justify-between border-b border-white/10 pb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Email Inspection Report</h3>
                    <p class="text-xs text-slate-400">Dispatch official certified PDF directly to the customer</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('shareReportModal').classList.add('hidden')" class="text-slate-400 hover:text-white p-1">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <form action="{{ route('admin.jobs.inspection.email', $job->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Recipient Customer Email</label>
                <input type="email" name="email" value="{{ $job->booking?->customer_email }}" required
                       class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                <span class="text-[11px] text-slate-400 mt-1 block">Default: {{ $job->booking?->customer_email ?? 'No email on booking' }}</span>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Custom Message Notes (Optional)</label>
                <textarea name="custom_notes" rows="3" placeholder="e.g. Hi {{ explode(' ', $job->booking?->customer_name ?? 'there')[0] }}, please find attached your official vehicle habitation and damp survey certificate."
                          class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"></textarea>
                <span class="text-[11px] text-slate-400 mt-1 block">This note will appear prominently in a green callout box in the customer's email.</span>
            </div>

            <div class="p-3.5 rounded-xl bg-white/2 border border-white/5 space-y-1.5">
                <div class="flex items-center gap-2 text-xs font-semibold text-emerald-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span>Official 4-Sheet PDF Certificate Attached</span>
                </div>
                <p class="text-[11px] text-slate-400">
                    Filename: <span class="font-mono text-white">MCS_Inspection_Report_{{ $job->booking?->reference ?? $job->id }}.pdf</span>
                </p>
                @if($job->review)
                    <div class="flex items-center gap-2 text-xs font-semibold text-cyan-400 pt-1 border-t border-white/5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Single-Use Review Invitation Link Included</span>
                    </div>
                @endif
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-white/10">
                <button type="button" onclick="document.getElementById('shareReportModal').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-medium cursor-pointer">
                    Cancel
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/30 cursor-pointer flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                    <span>Send Report to Customer</span>
                </button>
            </div>
        </form>
    </div>
    </div>
</div>
@endif
@endsection
