@extends('admin.layouts.app')

@section('title', 'Application: ' . $application->name)
@section('page_title', 'Engineer Partner Application')
@section('page_subtitle', 'Review candidate qualifications, service radius, and onboard into the engineer roster')

@section('content')
<div class="space-y-6">
    <!-- Top Bar Navigation & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <a href="{{ route('admin.applications') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Candidate Applications
        </a>

        <div class="flex items-center gap-3">
            <span class="text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider {{ $application->status === 'approved' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : ($application->status === 'rejected' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : 'bg-amber-500/20 text-amber-400 border border-amber-500/30') }}">
                Status: {{ $application->status }}
            </span>

            @if($application->status === 'pending')
                <form action="{{ route('admin.applications.approve', $application->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" onclick="return confirm('Approve {{ $application->name }}? This will instantly provision their Engineer account and dispatch login credentials.')"
                            class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs flex items-center gap-1.5 shadow-lg shadow-emerald-500/20 transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        Approve & Onboard
                    </button>
                </form>

                <button onclick="document.getElementById('rejectModal').classList.remove('hidden')"
                        class="px-4 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 font-semibold text-xs transition-colors cursor-pointer">
                    Reject Candidate
                </button>
            @endif
        </div>
    </div>

    <!-- Main Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Details (2 cols) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Candidate Profile Card -->
            <div class="glass-panel rounded-3xl p-6 sm:p-8 space-y-6">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-2xl bg-linear-to-tr from-emerald-500 to-teal-400 flex items-center justify-center text-slate-950 text-2xl font-black shadow-lg shadow-emerald-500/20">
                            {{ strtoupper(substr($application->name, 0, 2)) }}
                        </div>
                        <div>
                            <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight">{{ $application->name }}</h2>
                            <p class="text-xs text-slate-400 mt-1 flex items-center gap-2">
                                <span>Applied on {{ $application->created_at->format('d M Y \a\t H:i') }}</span>
                                <span>•</span>
                                <span class="font-mono text-emerald-400">APP-#{{ str_pad($application->id, 5, '0', STR_PAD_LEFT) }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Contact & Logistics Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-white/5">
                    <div class="p-4 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                        <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Email Address</div>
                        <div class="text-sm font-semibold text-white break-all flex items-center gap-2">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            <a href="mailto:{{ $application->email }}" class="hover:text-emerald-400 transition-colors">{{ $application->email }}</a>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                        <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Telephone / Mobile</div>
                        <div class="text-sm font-semibold text-white flex items-center gap-2">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                            <a href="tel:{{ $application->phone }}" class="hover:text-emerald-400 transition-colors">{{ $application->phone }}</a>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                        <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Base Operating Postcode</div>
                        <div class="text-sm font-semibold text-white flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                            <span class="font-mono">{{ $application->postcode }}</span>
                        </div>
                    </div>
                </div>

                <!-- Qualifications & Accreditations -->
                <div class="space-y-3 pt-4 border-t border-white/5">
                    <h3 class="text-xs uppercase font-bold text-slate-400 tracking-wider">Verified Certifications & Accreditations</h3>
                    <div class="flex flex-wrap gap-2">
                        @if(!empty($application->qualifications) && is_array($application->qualifications))
                            @foreach($application->qualifications as $qual)
                                <span class="px-3 py-1.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs font-semibold flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    {{ $qual }}
                                </span>
                            @endforeach
                        @else
                            <span class="text-xs text-slate-400 italic">No specific qualification list provided. Default standard inspection qualifications will be assigned upon approval.</span>
                        @endif
                    </div>
                </div>

                <!-- Cover Note / Applicant Message -->
                <div class="space-y-3 pt-4 border-t border-white/5">
                    <h3 class="text-xs uppercase font-bold text-slate-400 tracking-wider">Candidate Cover Note & Introduction</h3>
                    <div class="p-5 rounded-2xl bg-white/2 border border-white/5 text-sm text-slate-300 leading-relaxed italic">
                        "{{ $application->cover_note ?? 'Candidate did not submit an additional cover note.' }}"
                    </div>
                </div>

                @if($application->admin_notes)
                    <!-- Admin Notes Section -->
                    <div class="space-y-3 pt-4 border-t border-white/5">
                        <h3 class="text-xs uppercase font-bold text-slate-400 tracking-wider">Administrator Notes</h3>
                        <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-xs text-amber-200">
                            {{ $application->admin_notes }}
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Sidebar (1 col) -->
        <div class="space-y-6">
            <!-- Review Audit Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <h3 class="text-sm font-bold text-white tracking-tight">Review Timeline</h3>
                
                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between pb-2 border-b border-white/5">
                        <span class="text-slate-400">Application Date</span>
                        <span class="text-slate-200 font-mono">{{ $application->created_at->format('d/m/Y H:i') }}</span>
                    </div>

                    <div class="flex items-center justify-between pb-2 border-b border-white/5">
                        <span class="text-slate-400">Reviewed Status</span>
                        <span class="font-bold {{ $application->status === 'approved' ? 'text-emerald-400' : ($application->status === 'rejected' ? 'text-rose-400' : 'text-amber-400') }}">
                            {{ ucfirst($application->status) }}
                        </span>
                    </div>

                    @if($application->reviewed_at)
                        <div class="flex items-center justify-between pb-2 border-b border-white/5">
                            <span class="text-slate-400">Reviewed At</span>
                            <span class="text-slate-200 font-mono">{{ $application->reviewed_at->format('d/m/Y H:i') }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Onboarding Info Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="flex items-center gap-2 text-emerald-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <h3 class="text-sm font-bold text-white">Automated Onboarding</h3>
                </div>
                <p class="text-xs text-slate-400 leading-relaxed">
                    When you click <strong class="text-emerald-400">Approve & Onboard</strong>, the system executes an atomic transaction:
                </p>
                <ul class="text-xs text-slate-300 space-y-2 list-disc list-inside">
                    <li>Creates a new <span class="font-mono text-emerald-400">User</span> with role <span class="font-mono text-emerald-400">engineer</span></li>
                    <li>Generates a secure initial credential & active session</li>
                    <li>Configures service radius and default qualifications</li>
                    <li>Dispatches the official welcome & setup instructions email</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Rejection Modal -->
<div id="rejectModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm items-center justify-center p-4">
    <div class="glass-panel rounded-3xl p-6 max-w-md w-full space-y-4 border border-rose-500/20 shadow-2xl">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-white">Reject Candidate Application</h3>
            <button onclick="document.getElementById('rejectModal').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <form action="{{ route('admin.applications.reject', $application->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Reason / Internal Notes</label>
                <textarea name="notes" rows="4" required class="w-full px-4 py-2.5 rounded-xl bg-white/4 border border-white/10 text-white text-xs focus:outline-none focus:border-rose-500/50" placeholder="State reason for rejection (e.g. out of operational coverage area, insufficient documentation)...">Application rejected by administrator.</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" onclick="document.getElementById('rejectModal').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 text-xs font-semibold">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold shadow-lg shadow-rose-500/20">
                    Confirm Rejection
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
