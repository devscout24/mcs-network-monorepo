@extends('admin.layouts.app')

@section('title', $engineer->user->name . ' — Engineer Profile')
@section('page_title', $engineer->user->name)
@section('page_subtitle', 'Certified Mobile Engineer Profile, Booking Link, Performance & Payouts')

@section('content')
<div class="max-w-6xl space-y-6">

    <!-- Back Bar & Quick Status -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('admin.engineers') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            <span>Back to Engineers Roster</span>
        </a>

        <!-- Status Form -->
        <form action="{{ route('admin.engineers.status', $engineer->id) }}" method="POST" class="flex items-center gap-3">
            @csrf
            <input type="hidden" name="status" value="{{ $engineer->user->is_active ? 'suspended' : 'active' }}">
            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold transition-colors cursor-pointer {{ $engineer->user->is_active ? 'bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/30' : 'bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-600/20' }}">
                {{ $engineer->user->is_active ? 'Suspend Account' : 'Activate Account' }}
            </button>
        </form>
    </div>

    <!-- KPIs Row -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="glass-panel p-4 rounded-2xl">
            <div class="text-[10px] uppercase font-bold text-slate-400">Average Rating</div>
            @if($engineer->reviews()->whereNotNull('overall_rating')->count() > 0 && $engineer->average_rating > 0)
                <div class="text-xl font-bold text-emerald-400 mt-1">★ {{ number_format($engineer->average_rating, 2) }}</div>
                <div class="text-[10px] text-slate-500 mt-0.5">{{ $engineer->reviews()->whereNotNull('overall_rating')->count() }} feedback review(s)</div>
            @else
                <div class="text-xl font-bold text-slate-500 font-mono mt-1">—</div>
                <div class="text-[10px] text-slate-500 mt-0.5">No reviews yet</div>
            @endif
        </div>

        <div class="glass-panel p-4 rounded-2xl">
            <div class="text-[10px] uppercase font-bold text-slate-400">Jobs Completed</div>
            <div class="text-xl font-bold text-white mt-1">{{ $engineer->jobs_completed }}</div>
            <div class="text-[10px] text-slate-500 mt-0.5">Inspections signed off</div>
        </div>

        <div class="glass-panel p-4 rounded-2xl">
            <div class="text-[10px] uppercase font-bold text-slate-400">Acceptance Rate</div>
            @php
                $offered = \App\Models\Job::where('engineer_id', $engineer->id)->whereIn('status', ['accepted', 'in_progress', 'completed'])->count() + \App\Models\Job::where('declined_by_engineer_id', $engineer->id)->count();
            @endphp
            @if($offered > 0)
                <div class="text-xl font-bold text-blue-400 font-mono mt-1">{{ number_format($engineer->acceptance_rate, 1) }}%</div>
                <div class="text-[10px] text-slate-500 mt-0.5">{{ $offered }} booking dispatch offer(s)</div>
            @else
                <div class="text-xl font-bold text-slate-500 font-mono mt-1">—</div>
                <div class="text-[10px] text-slate-500 mt-0.5">No dispatch offers yet</div>
            @endif
        </div>

        <div class="glass-panel p-4 rounded-2xl">
            <div class="text-[10px] uppercase font-bold text-slate-400">On-Time Rate</div>
            @if($engineer->jobs_completed > 0)
                <div class="text-xl font-bold text-purple-400 font-mono mt-1">{{ number_format($engineer->on_time_rate, 1) }}%</div>
                <div class="text-[10px] text-slate-500 mt-0.5">Arrival punctuality</div>
            @else
                <div class="text-xl font-bold text-slate-500 font-mono mt-1">—</div>
                <div class="text-[10px] text-slate-500 mt-0.5">No completed jobs yet</div>
            @endif
        </div>
    </div>

    <!-- Main Profile & Booking Link Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left 2 Cols: Profile & Bio, Qualifications, Bank -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Profile Overview Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-emerald-500/20 border border-emerald-500/30 text-emerald-300 font-bold text-xl flex items-center justify-center shrink-0">
                        {{ substr($engineer->user->name, 0, 2) }}
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-white">{{ $engineer->user->name }}</h2>
                        <div class="text-xs text-emerald-400 font-medium">{{ $engineer->service_area }} • {{ $engineer->service_radius_miles }} Miles Radius</div>
                        <div class="text-xs text-slate-400 mt-0.5">Base Postcode: <span class="font-mono text-white">{{ $engineer->postcode }}</span></div>
                    </div>
                </div>

                @if($engineer->bio)
                    <div class="p-4 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                        <div class="text-[10px] uppercase font-bold text-slate-400">Engineer Bio (Displayed to Customer on QR scan):</div>
                        <p class="text-xs text-slate-300">{{ $engineer->bio }}</p>
                    </div>
                @endif

                <!-- Admin Edit Location, Covered Postcodes & Service Radius -->
                <form method="POST" action="{{ route('admin.engineers.location', $engineer->id) }}" class="p-4 rounded-2xl bg-white/2 border border-white/5 space-y-3">
                    @csrf
                    <div class="text-[10px] uppercase font-bold text-slate-400">Coverage Area, Postcodes &amp; Base Location (Postcode Matching)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Base Postcode</label>
                            <input type="text" name="postcode" value="{{ old('postcode', $engineer->postcode) }}" required maxlength="15" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3 py-2 text-xs text-white font-mono uppercase focus:outline-none focus:border-emerald-500">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Service Area Label</label>
                            <input type="text" name="service_area" value="{{ old('service_area', $engineer->service_area) }}" required maxlength="255" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Radius (Miles)</label>
                            <input type="number" name="service_radius_miles" value="{{ old('service_radius_miles', $engineer->service_radius_miles ?? 35) }}" required min="5" max="250" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3 py-2 text-xs text-white font-mono focus:outline-none focus:border-emerald-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">Covered Postcodes List <span class="text-slate-500">(comma or line separated — e.g. G, ML, PA, KA, FK or EH1, EH2, KY11)</span></label>
                        <textarea name="covered_postcodes" rows="2" placeholder="e.g. G, ML, PA, KA, FK, EH1, EH2" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3 py-2 text-xs text-white font-mono uppercase focus:outline-none focus:border-emerald-500">{{ old('covered_postcodes', is_array($engineer->covered_postcodes) ? implode(', ', $engineer->covered_postcodes) : '') }}</textarea>
                        @if(!empty($engineer->covered_postcodes))
                            <div class="flex flex-wrap gap-1.5 mt-2">
                                @foreach($engineer->covered_postcodes as $pc)
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[10px] font-mono font-bold">{{ $pc }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="flex items-center justify-between gap-3 pt-1">
                        <span class="text-[11px] text-slate-500">When Covered Postcodes are set, bookings match that exact list; leave blank to match by Base Postcode + Radius miles.</span>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shrink-0">Save Location &amp; Postcodes</button>
                    </div>
                </form>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs pt-2 border-t border-white/5">
                    <div>
                        <div class="text-slate-400">Email Address</div>
                        <div class="text-white font-medium mt-0.5">
                            <a href="mailto:{{ $engineer->user->email }}" class="hover:underline text-emerald-400">{{ $engineer->user->email }}</a>
                        </div>
                    </div>

                    <div>
                        <div class="text-slate-400">Phone Number</div>
                        <div class="text-white font-mono mt-0.5">
                            <a href="tel:{{ $engineer->user->phone }}" class="hover:underline">{{ $engineer->user->phone }}</a>
                        </div>
                    </div>

                    <div>
                        <div class="text-slate-400">Insurance Expiry Date</div>
                        <div class="font-mono mt-0.5 {{ $engineer->insurance_expiry && \Carbon\Carbon::parse($engineer->insurance_expiry)->isPast() ? 'text-rose-400 font-bold' : 'text-slate-300' }}">
                            {{ $engineer->insurance_expiry ? \Carbon\Carbon::parse($engineer->insurance_expiry)->format('d M Y') : 'Not Set' }}
                        </div>
                    </div>

                    <div>
                        <div class="text-slate-400">Availability Status</div>
                        <div class="mt-0.5 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full {{ $engineer->is_available ? 'bg-emerald-400' : 'bg-slate-500' }}"></span>
                            <span class="text-white font-semibold">{{ $engineer->is_available ? 'Online (Accepting Jobs)' : 'Unavailable' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Qualifications Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Verified Certifications & Accreditations</div>
                <div class="flex flex-wrap gap-2">
                    @forelse($engineer->qualifications ?? [] as $q)
                        <span class="px-3 py-1.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs font-medium flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span>{{ $q }}</span>
                        </span>
                    @empty
                        <div class="text-xs text-slate-400">No certifications recorded.</div>
                    @endforelse
                </div>
            </div>

            <!-- Bank & Payout Methods Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Registered Bank Details (Encrypted Storage)</div>

                @forelse($engineer->paymentMethods as $pm)
                    <div class="p-4 rounded-2xl bg-white/2 border border-white/5 flex items-center justify-between text-xs">
                        <div class="space-y-0.5">
                            <div class="font-bold text-white">{{ $pm->bank_name }}</div>
                            <div class="text-slate-400">Account Holder: <span class="text-slate-200">{{ $pm->account_holder_name }}</span></div>
                            <div class="font-mono text-slate-400">Account: •••• {{ substr($pm->account_number, -4) }} • Sort Code: {{ $pm->sort_code }}</div>
                        </div>
                        @if($pm->is_default)
                            <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 text-[10px] font-bold uppercase">Default Payout Method</span>
                        @endif
                    </div>
                @empty
                    <div class="text-xs text-slate-400">No payment method added yet by engineer.</div>
                @endforelse
            </div>

        </div>

        <!-- Right Col: Booking Link / QR Flyer & Quick Info -->
        <div class="space-y-6">

            <!-- Personal Booking Link Card -->
            @php
                $frontendBase = rtrim(config('services.frontend_url', env('FRONTEND_URL', 'https://mcsnetwork.co.uk')), '/');
                $publicBookingUrl = $frontendBase . '/book/' . ($engineer->slug ?? 'dave-miller');
            @endphp
            <div x-data="{ copied: false }" class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Unique QR Booking Link</div>
                <p class="text-xs text-slate-400">Unique referral URL used on engineer vehicle flyers and business card QR codes.</p>

                <div class="p-3.5 rounded-2xl bg-obsidian-850 border border-white/10 space-y-2 text-xs font-mono">
                    <div class="text-slate-500 text-[10px] uppercase">Engineer Slug:</div>
                    <div class="text-emerald-400 font-bold">{{ $engineer->slug ?? 'dave-miller' }}</div>

                    <div class="text-slate-500 text-[10px] uppercase pt-1">Public URL:</div>
                    <div class="text-white break-all text-[11px]">
                        {{ $publicBookingUrl }}
                    </div>
                </div>

                @php
                    $qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($publicBookingUrl);
                @endphp
                <div class="flex flex-col items-center gap-2 p-4 rounded-2xl bg-white text-slate-900">
                    <img src="{{ $qrImageUrl }}" alt="QR Code for {{ $engineer->user->name ?? 'Engineer' }}" class="w-40 h-40 rounded-lg" />
                    <a href="{{ $qrImageUrl }}" download="qr-{{ $engineer->slug ?? 'engineer' }}.png" target="_blank" rel="noopener noreferrer" class="text-[11px] font-bold text-emerald-700 hover:underline">
                        Download QR Code PNG
                    </a>
                </div>

                <div class="pt-2 flex flex-col sm:flex-row gap-2">
                    <a href="{{ $publicBookingUrl }}" target="_blank" rel="noopener noreferrer" class="flex-1 py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition-colors flex items-center justify-center gap-2 shadow-lg shadow-emerald-600/20">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        <span>Open Booking Page</span>
                    </a>
                    <button type="button" @click="navigator.clipboard.writeText('{{ $publicBookingUrl }}'); copied = true; setTimeout(() => copied = false, 2000)" class="py-2.5 px-3.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold text-xs transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" :class="copied ? 'text-emerald-400' : 'text-slate-300'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                        </svg>
                        <span x-text="copied ? 'Copied!' : 'Copy Link'">Copy Link</span>
                    </button>
                </div>
            </div>

            <!-- Financial Summary Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-3 text-xs">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Financial Summary</div>

                @php
                    $totalGross = $engineer->earnings->sum('gross_amount');
                    $totalNet = $engineer->earnings->sum('net_amount');
                    $totalPaid = $engineer->earnings->where('status', 'paid')->sum('net_amount');
                    $availableBalance = $engineer->earnings->where('status', 'available')->sum('net_amount');
                @endphp

                <div class="space-y-2 font-mono">
                    <div class="flex justify-between text-slate-400">
                        <span>Total Gross Billed:</span>
                        <span class="text-white font-bold">£{{ number_format($totalGross, 2) }}</span>
                    </div>

                    <div class="flex justify-between text-slate-400">
                        <span>Total Net Earned:</span>
                        <span class="text-emerald-400 font-bold">£{{ number_format($totalNet, 2) }}</span>
                    </div>

                    <div class="flex justify-between text-slate-400">
                        <span>Total Payouts Paid:</span>
                        <span class="text-white font-bold">£{{ number_format($totalPaid, 2) }}</span>
                    </div>

                    <div class="flex justify-between text-slate-400 pt-2 border-t border-white/5">
                        <span class="text-amber-400 font-bold">Pending Available:</span>
                        <span class="text-amber-400 font-bold text-sm">£{{ number_format($availableBalance, 2) }}</span>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- Recent Jobs History Table -->
    <div class="glass-panel rounded-3xl overflow-hidden space-y-4 p-6">
        <h3 class="text-sm font-bold text-white uppercase tracking-wider">Assigned Jobs History ({{ $engineer->jobs->count() }})</h3>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-white/5 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="pb-3 font-semibold">Reference</th>
                        <th class="pb-3 font-semibold">Customer</th>
                        <th class="pb-3 font-semibold">Date</th>
                        <th class="pb-3 font-semibold">Status</th>
                        <th class="pb-3 font-semibold">Referral</th>
                        <th class="pb-3 font-semibold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($engineer->jobs as $job)
                        <tr>
                            <td class="py-3 font-mono font-bold text-emerald-400">
                                {{ $job->booking ? $job->booking->reference : '#' . $job->id }}
                            </td>
                            <td class="py-3 text-white">
                                {{ $job->booking ? $job->booking->customer_name : 'N/A' }}
                            </td>
                            <td class="py-3 text-slate-300">
                                {{ $job->booking ? \Carbon\Carbon::parse($job->booking->preferred_date)->format('d M Y') : 'N/A' }}
                            </td>
                            <td class="py-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase {{ $job->status === 'completed' ? 'bg-emerald-500/20 text-emerald-400' : 'bg-blue-500/20 text-blue-400' }}">
                                    {{ $job->status }}
                                </span>
                            </td>
                            <td class="py-3">
                                @if($job->is_flyer_booking)
                                    <span class="px-2 py-0.5 rounded bg-purple-500/20 text-purple-300 text-[10px] font-bold">QR FLYER</span>
                                @elseif($job->is_referral)
                                    <span class="px-2 py-0.5 rounded bg-blue-500/20 text-blue-300 text-[10px] font-bold">REFERRAL</span>
                                @else
                                    <span class="text-slate-500 text-[10px]">Direct</span>
                                @endif
                            </td>
                            <td class="py-3 text-right">
                                <a href="{{ route('admin.jobs.show', $job->id) }}" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[11px] font-medium">
                                    View Job
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-slate-400">No jobs assigned to this engineer yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
