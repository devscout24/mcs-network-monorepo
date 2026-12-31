@extends('admin.layouts.app')

@section('title', 'Booking #' . $booking->reference)
@section('page_title', 'Booking #' . $booking->reference)
@section('page_subtitle', 'Customer appointment details, vehicle specifications, and engineer dispatch')

@section('content')
<div class="max-w-6xl space-y-6">

    <!-- Back Bar & Quick Status -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('admin.bookings') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            <span>Back to All Bookings</span>
        </a>

        <div class="flex items-center gap-3">
            @php
                $st = $booking->status ?? 'pending';
                $badgeClass = match($st) {
                    'completed' => 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30',
                    'confirmed' => 'bg-blue-500/20 text-blue-400 border border-blue-500/30',
                    'in_progress' => 'bg-purple-500/20 text-purple-400 border border-purple-500/30',
                    'assigned' => 'bg-amber-500/20 text-amber-400 border border-amber-500/30',
                    'cancelled' => 'bg-rose-500/20 text-rose-400 border border-rose-500/30',
                    default => 'bg-slate-500/20 text-slate-300 border border-slate-500/30'
                };
            @endphp
            <span class="px-3 py-1 rounded-full text-xs font-mono font-bold uppercase tracking-wider {{ $badgeClass }}">
                {{ str_replace('_', ' ', $st) }}
            </span>

            @php
                $paySt = $booking->payment_status ?? 'pending';
                $payBadge = match($paySt) {
                    'captured' => 'bg-emerald-500/20 text-emerald-300',
                    'authorized' => 'bg-blue-500/20 text-blue-300',
                    'refunded' => 'bg-slate-700 text-slate-300',
                    default => 'bg-amber-500/20 text-amber-300'
                };
            @endphp
            <span class="px-3 py-1 rounded-full text-xs font-mono font-semibold uppercase {{ $payBadge }}">
                Payment: {{ $paySt }}
            </span>
        </div>
    </div>

    <!-- Booking Overview Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left 2 Cols: Customer, Vehicle, Services -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Customer Details Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="flex items-center gap-3 border-b border-white/5 pb-3">
                    <div class="p-2 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white uppercase tracking-wider">Customer Contact & Location</h2>
                        <p class="text-xs text-slate-400">Appointment address and direct customer communication</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <div class="text-slate-400">Customer Name</div>
                        <div class="font-bold text-white text-sm mt-0.5">{{ $booking->customer_name }}</div>
                    </div>

                    <div>
                        <div class="text-slate-400">Email Address</div>
                        <div class="font-medium text-emerald-400 mt-0.5">
                            <a href="mailto:{{ $booking->customer_email }}" class="hover:underline">{{ $booking->customer_email }}</a>
                        </div>
                    </div>

                    <div>
                        <div class="text-slate-400">Phone Number</div>
                        <div class="font-medium text-white mt-0.5">
                            <a href="tel:{{ $booking->customer_phone }}" class="hover:underline font-mono">{{ $booking->customer_phone }}</a>
                        </div>
                    </div>

                    <div>
                        <div class="text-slate-400">Service Postcode</div>
                        <div class="font-mono font-bold text-white text-sm mt-0.5">{{ $booking->customer_postcode }}</div>
                    </div>

                    <div class="sm:col-span-2">
                        <div class="text-slate-400">Street Address & Town</div>
                        <div class="text-white mt-0.5">{{ $booking->customer_address }}{{ $booking->customer_city ? ', ' . $booking->customer_city : '' }}</div>
                    </div>

                    @if($booking->notes)
                        <div class="sm:col-span-2 p-3 rounded-2xl bg-white/[0.02] border border-white/5 space-y-1">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Customer / Booking Notes:</div>
                            <div class="text-slate-300 whitespace-pre-line">{{ $booking->notes }}</div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Vehicle Details Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="flex items-center gap-3 border-b border-white/5 pb-3">
                    <div class="p-2 rounded-xl bg-purple-500/10 border border-purple-500/20 text-purple-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white uppercase tracking-wider">Leisure Vehicle Specifications</h2>
                        <p class="text-xs text-slate-400">Vehicle type, make, registration, and site parking conditions</p>
                    </div>
                </div>

                @if($booking->vehicle)
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                        <div>
                            <div class="text-slate-400">Vehicle Type</div>
                            <div class="font-bold text-white capitalize mt-0.5">{{ $booking->vehicle->vehicle_type }}</div>
                        </div>

                        <div>
                            <div class="text-slate-400">Make & Model</div>
                            <div class="font-medium text-white mt-0.5">{{ $booking->vehicle->make ?? 'N/A' }} {{ $booking->vehicle->model }}</div>
                        </div>

                        <div>
                            <div class="text-slate-400">Year / Reg Number</div>
                            <div class="font-mono font-bold text-emerald-400 mt-0.5">{{ $booking->vehicle->registration_number ?? 'No Reg Provided' }} ({{ $booking->vehicle->year ?? 'N/A' }})</div>
                        </div>

                        <div>
                            <div class="text-slate-400">Location Type</div>
                            <div class="font-medium text-white capitalize mt-0.5">{{ str_replace('_', ' ', $booking->vehicle->current_location_type) }}</div>
                        </div>

                        <div class="sm:col-span-2">
                            <div class="text-slate-400">Site Notes / Gate Access Code</div>
                            <div class="text-slate-300 mt-0.5">{{ $booking->vehicle->site_location_notes ?? 'No special access instructions.' }}</div>
                        </div>
                    </div>
                @else
                    <div class="text-xs text-slate-400">No vehicle record associated.</div>
                @endif
            </div>

            <!-- Services & Financial Breakdown Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="flex items-center gap-3 border-b border-white/5 pb-3">
                    <div class="p-2 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white uppercase tracking-wider">Requested Services & Payment</h2>
                        <p class="text-xs text-slate-400">Selected inspection packages and Stripe payment transaction</p>
                    </div>
                </div>

                <div class="divide-y divide-white/5 text-xs">
                    @foreach($booking->items as $item)
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <div class="font-semibold text-white">{{ $item->service->name ?? 'Inspection Service' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $item->service->subtitle ?? $item->service->short_description }}</div>
                            </div>
                            <span class="font-mono font-bold text-white text-sm">£{{ number_format($item->price_at_booking, 2) }}</span>
                        </div>
                    @endforeach

                    <div class="pt-3 space-y-1 font-mono text-xs">
                        <div class="flex justify-between text-slate-400">
                            <span>Pre-Auth Deposit Hold:</span>
                            <span>£{{ number_format($booking->deposit_amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-base font-bold text-emerald-400 pt-1 border-t border-white/5">
                            <span>Total Booking Value:</span>
                            <span>£{{ number_format($booking->total_amount, 2) }}</span>
                        </div>
                    </div>
                </div>

                @if($booking->stripe_payment_intent_id)
                    @php
                        $isLiveStripe = config('services.stripe.mode') === 'live' || str_starts_with((string) config('services.stripe.secret'), 'sk_live');
                        $stripeDashboardUrl = $isLiveStripe
                            ? "https://dashboard.stripe.com/payments/{$booking->stripe_payment_intent_id}"
                            : "https://dashboard.stripe.com/test/payments/{$booking->stripe_payment_intent_id}";
                    @endphp
                    <div class="mt-4 p-3 rounded-2xl bg-white/[0.02] border border-white/5 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-mono">Stripe PaymentIntent</span>
                            <a href="{{ $stripeDashboardUrl }}" target="_blank" rel="noreferrer" class="font-mono text-emerald-400 hover:underline text-xs inline-flex items-center gap-1">
                                {{ $booking->stripe_payment_intent_id }}
                                <svg class="w-3 h-3 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                            </a>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full font-mono text-[10px] font-bold uppercase border
                                @if($booking->payment_status === 'authorized') bg-emerald-500/10 text-emerald-400 border-emerald-500/30
                                @elseif($booking->payment_status === 'captured') bg-blue-500/10 text-blue-400 border-blue-500/30
                                @elseif($booking->payment_status === 'refunded') bg-purple-500/10 text-purple-400 border-purple-500/30
                                @elseif($booking->payment_status === 'failed') bg-red-500/10 text-red-400 border-red-500/30
                                @else bg-amber-500/10 text-amber-400 border-amber-500/30 @endif">
                                {{ $booking->payment_status === 'authorized' ? 'Pre-Auth Held' : $booking->payment_status }}
                            </span>
                        </div>
                    </div>
                @endif
            </div>

        </div>

        <!-- Right Col: Engineer Dispatch & Actions -->
        <div class="space-y-6">

            <!-- Appointment Schedule Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Appointment Window</div>
                <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 space-y-1">
                    <div class="text-xs text-slate-300">Preferred Date</div>
                    <div class="font-bold text-emerald-300 text-base">
                        {{ \Carbon\Carbon::parse($booking->preferred_date)->format('l, j F Y') }}
                    </div>
                    <div class="text-xs font-mono text-emerald-400 pt-1">
                        {{ $booking->preferred_time_slot ?? 'Flexible Day' }}
                    </div>
                </div>
            </div>

            <!-- Assigned Engineer Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Assigned Engineer</span>
                    @if($booking->job && $booking->job->engineer)
                        @if($booking->status === 'assigned')
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-400 border border-amber-500/30 font-bold uppercase">Awaiting Acceptance</span>
                        @else
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 font-bold uppercase">Assigned</span>
                        @endif
                    @else
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-500/20 text-slate-300 border border-slate-500/30 font-bold uppercase">Unassigned</span>
                    @endif
                </div>

                @include('admin.partials.engineer-unavailable-notice', ['job' => $booking->job])

                @if($booking->job && $booking->job->engineer && $booking->job->engineer->user)
                    @php $eng = $booking->job->engineer; @endphp
                    <div class="p-4 rounded-2xl bg-white/[0.02] border border-white/5 space-y-3 text-xs">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-300 font-bold flex items-center justify-center">
                                {{ substr($eng->user->name, 0, 2) }}
                            </div>
                            <div>
                                <a href="{{ route('admin.engineers.show', $eng->id) }}" class="font-bold text-white hover:text-emerald-400 transition-colors text-sm">
                                    {{ $eng->user->name }}
                                </a>
                                <div class="text-[11px] text-slate-400">{{ $eng->service_area }}</div>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-white/5 space-y-1 text-[11px] text-slate-300">
                            <div>Phone: <span class="font-mono text-white">{{ $eng->user->phone }}</span></div>
                            <div>Rating: <span class="font-bold text-emerald-400">{{ $eng->average_rating > 0 ? '★ ' . number_format($eng->average_rating, 2) : 'New (No reviews yet)' }}</span> ({{ $eng->jobs_completed }} jobs)</div>
                            <div>Job Status: <span class="font-mono uppercase font-bold {{ $booking->job->status === 'new' ? 'text-amber-400' : 'text-purple-400' }}">{{ $booking->job->status === 'new' ? 'New (Awaiting Acceptance)' : $booking->job->status }}</span></div>
                        </div>
                    </div>

                    @if(!in_array($booking->status, ['completed', 'cancelled']))
                        <!-- Reassign Engineer Toggle -->
                        <div class="pt-2">
                            <button type="button" onclick="document.getElementById('reassignFormContainer').classList.toggle('hidden')" class="w-full py-2 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 hover:text-white text-xs font-semibold border border-white/10 transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                                <span>Reassign to Different Engineer</span>
                            </button>

                            <div id="reassignFormContainer" class="hidden space-y-3 pt-3 mt-3 border-t border-white/10">
                                <form action="{{ route('admin.bookings.assign', $booking->id) }}" method="POST" class="space-y-3">
                                    @csrf
                                    <label class="block text-xs font-semibold text-slate-300">
                                        Select New Engineer
                                    </label>
                                    <select name="engineer_id" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500">
                                        <option value="">Select Certified Engineer...</option>
                                        @foreach($engineers as $e)
                                            <option value="{{ $e->id }}" {{ ($booking->job && $booking->job->engineer_id == $e->id) ? 'selected' : '' }}>
                                                {{ $e->user->name }} — {{ $e->service_area }}{{ $e->average_rating > 0 ? ' (★ ' . number_format($e->average_rating, 2) . ')' : ' (New)' }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition-colors cursor-pointer shadow-lg shadow-emerald-600/20">
                                        Update Assigned Engineer
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                @else
                    <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-amber-300 text-xs">
                        No engineer is currently assigned to this booking. Select an engineer below to dispatch.
                    </div>

                    <!-- Dispatch Engineer Form -->
                    <form action="{{ route('admin.bookings.assign', $booking->id) }}" method="POST" class="space-y-3 pt-2">
                        @csrf
                        <label class="block text-xs font-semibold text-slate-300">
                            Dispatch Certified Engineer
                        </label>
                        <select name="engineer_id" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500">
                            <option value="">Select Certified Engineer...</option>
                            @foreach($engineers as $e)
                                <option value="{{ $e->id }}">
                                    {{ $e->user->name }} — {{ $e->service_area }}{{ $e->average_rating > 0 ? ' (★ ' . number_format($e->average_rating, 2) . ')' : ' (New)' }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition-colors cursor-pointer shadow-lg shadow-emerald-600/20">
                            Confirm & Dispatch Engineer
                        </button>
                    </form>
                @endif
            </div>

            <!-- Cancel Booking Card -->
            @if($booking->status !== 'cancelled')
                <div class="glass-panel rounded-3xl p-6 space-y-4">
                    <div class="text-xs font-bold uppercase tracking-wider text-rose-400">Administrative Cancellation</div>
                    <p class="text-xs text-slate-400">Cancelling will release any pre-authorization holds and alert the customer.</p>

                    <form action="{{ route('admin.bookings.cancel', $booking->id) }}" method="POST" onsubmit="return confirm('Cancel booking and refund customer?')">
                        @csrf
                        <div class="space-y-3">
                            <input type="text" name="cancellation_reason" placeholder="Reason for cancellation..." class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3 py-2 text-xs text-white">
                            <button type="submit" class="w-full py-2.5 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 font-bold text-xs transition-colors cursor-pointer border border-rose-500/30">
                                Cancel Booking & Release Hold
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- Process Refund Card (for Captured / Completed Payments) -->
            @if($booking->payment_status === 'captured' && $booking->status !== 'cancelled')
                <div class="glass-panel rounded-3xl p-6 space-y-4">
                    <div class="text-xs font-bold uppercase tracking-wider text-amber-400">Process Partial or Full Refund</div>
                    <p class="text-xs text-slate-400">Issue a card refund directly to the customer through Stripe.</p>

                    <form action="{{ route('admin.bookings.refund', $booking->id) }}" method="POST" onsubmit="return confirm('Process refund for this booking?')">
                        @csrf
                        <div class="space-y-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-300 mb-1">Refund Amount (£)</label>
                                <input type="number" step="0.01" min="0.50" max="{{ $booking->total_amount }}" name="refund_amount" value="{{ $booking->total_amount }}" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3 py-2 text-xs text-white font-mono">
                                <span class="text-[10px] text-slate-400">Leave as £{{ number_format($booking->total_amount, 2) }} for full refund, or specify partial amount.</span>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-300 mb-1">Reason / Note</label>
                                <input type="text" name="reason" placeholder="Reason for refund..." class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3 py-2 text-xs text-white">
                            </div>
                            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 font-bold text-xs transition-colors cursor-pointer border border-amber-500/30">
                                Process Refund
                            </button>
                        </div>
                    </form>
                </div>
            @endif

        </div>

    </div>

</div>
@endsection
