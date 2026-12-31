@extends('admin.layouts.app')

@section('title', 'Bookings Operations')
@section('page_title', 'Bookings Operations')
@section('page_subtitle', 'Dispatch, engineer assignment, and real-time servicing lifecycle monitoring')

@section('content')
<div class="space-y-6">
    <!-- Status Filter Tabs -->
    <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-white/5">
        @php
            $tabs = [
                'all' => 'All Bookings',
                'unassigned' => 'Unassigned',
                'engineer_unavailable' => 'Requested Engineer Unavailable',
                'pending' => 'Pending Assignment',
                'assigned' => 'Assigned',
                'confirmed' => 'Confirmed',
                'in_progress' => 'In Progress',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled',
            ];
        @endphp
        @foreach($tabs as $key => $label)
            <a href="{{ route('admin.bookings', ['status' => $key, 'search' => $search]) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition-all {{ $status === $key ? 'bg-emerald-600 text-white font-bold shadow-md shadow-emerald-600/20' : 'text-slate-400 hover:text-white hover:bg-white/[0.04]' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Search Bar -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
        <form action="{{ route('admin.bookings') }}" method="GET" class="relative w-full sm:w-80">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search reference, customer, postcode..."
                   class="w-full bg-obsidian-800 border border-white/10 rounded-xl pl-10 pr-4 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition-colors">
            <svg class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
        </form>
        <div class="text-xs text-slate-400">
            Showing <span class="text-white font-bold">{{ $bookings->total() }}</span> bookings
        </div>
    </div>

    <!-- Bookings Table -->
    <div class="glass-panel rounded-3xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-white/5 bg-white/[0.01] text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="p-4 font-semibold">Reference</th>
                        <th class="p-4 font-semibold">Customer</th>
                        <th class="p-4 font-semibold">Vehicle</th>
                        <th class="p-4 font-semibold">Location</th>
                        <th class="p-4 font-semibold">Services</th>
                        <th class="p-4 font-semibold">Amount</th>
                        <th class="p-4 font-semibold">Status</th>
                        <th class="p-4 font-semibold">Assigned Engineer</th>
                        <th class="p-4 font-semibold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($bookings as $b)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="p-4 font-mono font-bold text-emerald-400">
                                <a href="{{ route('admin.bookings.show', $b->id) }}" class="hover:underline flex items-center gap-1">
                                    {{ $b->reference }}
                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                </a>
                            </td>
                            <td class="p-4">
                                <div class="font-semibold text-white">{{ $b->customer_name }}</div>
                                <div class="text-[10px] text-slate-400">{{ $b->customer_email }}</div>
                            </td>
                            <td class="p-4 text-slate-300">
                                {{ $b->vehicle ? $b->vehicle->make . ' ' . $b->vehicle->model : 'Motorhome' }}
                            </td>
                            <td class="p-4 font-mono text-slate-300">{{ $b->customer_postcode ?? $b->postcode ?? 'N/A' }}</td>
                            <td class="p-4 text-slate-300">
                                {{ $b->items->map(fn($i) => $i->service->name ?? 'Inspection')->join(', ') }}
                            </td>
                            <td class="p-4">
                                <div class="font-mono font-bold text-white">£{{ number_format($b->total_amount, 2) }}</div>
                                <div class="mt-0.5">
                                    <span class="inline-block text-[9px] font-mono font-semibold uppercase px-1.5 py-0.5 rounded
                                        @if($b->payment_status === 'authorized') text-emerald-400 bg-emerald-500/10 border border-emerald-500/20
                                        @elseif($b->payment_status === 'captured') text-blue-400 bg-blue-500/10 border border-blue-500/20
                                        @elseif($b->payment_status === 'refunded') text-purple-400 bg-purple-500/10 border border-purple-500/20
                                        @else text-slate-400 bg-white/5 border border-white/10 @endif">
                                        {{ $b->payment_status === 'authorized' ? 'Hold Active' : $b->payment_status }}
                                    </span>
                                </div>
                            </td>
                            <td class="p-4">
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
                            <td class="p-4">
                                @if($b->job && $b->job->engineer && $b->job->engineer->user)
                                    @if($b->status === 'assigned')
                                        <div class="flex items-center gap-1.5" title="Dispatched — Awaiting Engineer Acceptance">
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
                                @if($b->job?->requestedEngineerWasUnavailable())
                                    <div class="mt-1 text-[10px] text-amber-400" title="{{ $b->job->referred_unavailable_reason }}">
                                        {{ $b->job->auto_reassigned_at ? 'Auto-assigned · requested' : 'Requested' }} {{ $b->job->referredEngineer?->user?->name ?? 'former engineer' }}
                                    </div>
                                @endif
                            </td>
                            <td class="p-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.bookings.show', $b->id) }}"
                                       class="px-2.5 py-1 rounded-lg bg-white/5 hover:bg-white/10 text-white text-xs font-medium transition-colors">
                                        Details
                                    </a>
                                    @if(!$b->job || !$b->job->engineer_id)
                                        <button onclick="openBookingModal('{{ $b->id }}', '{{ $b->reference }}', '{{ $b->customer_name }}', '{{ $b->customer_postcode }}', '')"
                                                class="px-2.5 py-1 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/20 text-xs font-medium transition-colors cursor-pointer">
                                            Dispatch
                                        </button>
                                    @elseif(!in_array($b->status, ['completed', 'cancelled']))
                                        <button onclick="openBookingModal('{{ $b->id }}', '{{ $b->reference }}', '{{ $b->customer_name }}', '{{ $b->customer_postcode }}', '{{ $b->job->engineer_id }}')"
                                                class="px-2.5 py-1 rounded-lg bg-white/5 hover:bg-white/10 text-slate-300 hover:text-white border border-white/10 text-xs font-medium transition-colors cursor-pointer"
                                                title="Change assigned engineer">
                                            Reassign
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="p-8 text-center text-slate-400">No bookings matching filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-white/5">
            {{ $bookings->links() }}
        </div>
    </div>
</div>

<!-- Modal for Assigning Engineer -->
<div id="bookingModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="glass-panel rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-6">
        <div class="flex items-center justify-between pb-4 border-b border-white/10">
            <div>
                <span id="modalTitleBadge" class="text-[10px] font-mono text-emerald-400 font-bold uppercase tracking-wider">Booking Dispatch</span>
                <h2 id="modalRef" class="text-lg font-bold text-white font-mono">MCS-REF</h2>
                <p id="modalCustomer" class="text-xs text-slate-400 mt-0.5">Customer Name</p>
            </div>
            <button onclick="closeBookingModal()" class="p-1.5 text-slate-400 hover:text-white rounded-lg hover:bg-white/5 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Assign Engineer Form -->
        <form id="assignForm" method="POST" class="space-y-4">
            @csrf
            <div>
                <label id="assignSelectLabel" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Select Certified Engineer</label>
                <select name="engineer_id" id="engineerSelect" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3 py-2.5 text-xs text-white focus:outline-none focus:border-emerald-500">
                    <option value="">Select from active roster...</option>
                    @foreach($engineers as $eng)
                        <option value="{{ $eng->id }}">
                            {{ $eng->user->name ?? $eng->name }} — {{ $eng->postcode }} (Radius: {{ $eng->service_radius_miles }} mi{{ $eng->average_rating > 0 ? ', Rating: ★' . number_format($eng->average_rating, 2) : ', New' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs flex items-center justify-center gap-1.5 shadow-md shadow-emerald-500/20 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span id="confirmAssignBtnText">Confirm Engineer Assignment</span>
            </button>
        </form>

        <!-- Cancel Booking Form -->
        <form id="cancelForm" method="POST" class="pt-4 border-t border-white/10 flex items-center justify-between">
            @csrf
            <button type="button" onclick="confirmCancelBooking()" class="text-xs text-rose-400 hover:text-rose-300 font-semibold flex items-center gap-1 cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                Cancel Booking & Refund
            </button>
            <button type="button" onclick="closeBookingModal()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold cursor-pointer">
                Close
            </button>
        </form>
    </div>
</div>

<script>
    let activeBookingId = null;

    function openBookingModal(id, ref, customer, postcode, currentEngineerId) {
        activeBookingId = id;
        document.getElementById('modalRef').innerText = ref;
        document.getElementById('modalCustomer').innerText = customer + ' (' + (postcode || 'UK') + ')';
        document.getElementById('assignForm').action = '/admin/bookings/' + id + '/assign';
        document.getElementById('cancelForm').action = '/admin/bookings/' + id + '/cancel';

        const titleBadge = document.getElementById('modalTitleBadge');
        const btnText = document.getElementById('confirmAssignBtnText');
        const selectLabel = document.getElementById('assignSelectLabel');

        if (currentEngineerId) {
            document.getElementById('engineerSelect').value = currentEngineerId;
            if (titleBadge) titleBadge.innerText = 'Reassign Engineer';
            if (btnText) btnText.innerText = 'Update Engineer Assignment';
            if (selectLabel) selectLabel.innerText = 'Reassign to Different Engineer';
        } else {
            document.getElementById('engineerSelect').value = '';
            if (titleBadge) titleBadge.innerText = 'Booking Dispatch';
            if (btnText) btnText.innerText = 'Confirm & Dispatch Engineer';
            if (selectLabel) selectLabel.innerText = 'Select Certified Engineer';
        }

        document.getElementById('bookingModal').classList.remove('hidden');
    }

    function closeBookingModal() {
        document.getElementById('bookingModal').classList.add('hidden');
    }

    function confirmCancelBooking() {
        if (confirm("Are you sure you want to cancel this booking and issue a full refund to the customer?")) {
            document.getElementById('cancelForm').submit();
        }
    }
</script>
@endsection
