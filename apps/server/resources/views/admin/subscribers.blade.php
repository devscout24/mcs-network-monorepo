@extends('admin.layouts.app')

@section('title', 'Newsletter & Marketing Hub')
@section('page_title', 'Newsletter & Marketing Hub')
@section('page_subtitle', 'Manage subscriber audience, broadcast marketing campaigns, and monitor dispatch history')

@section('content')
<div x-data="{ showComposer: false, showTestModal: false, activeTab: 'subscribers' }" class="space-y-6">

    <!-- Top KPI Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-panel p-5 rounded-2xl border border-white/5 space-y-1">
            <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Total Subscribers</div>
            <div class="text-2xl font-extrabold text-white flex items-center justify-between">
                <span>{{ number_format($stats['total'] ?? 0) }}</span>
                <span class="p-2 rounded-xl bg-blue-500/10 text-blue-400 text-xs font-mono">CRM</span>
            </div>
            <div class="text-[11px] text-slate-400">All registered email leads</div>
        </div>

        <div class="glass-panel p-5 rounded-2xl border border-emerald-500/20 space-y-1">
            <div class="text-[10px] uppercase font-bold text-emerald-400 tracking-wider">Active Deliverable Opt-Ins</div>
            <div class="text-2xl font-extrabold text-white flex items-center justify-between">
                <span class="text-emerald-400">{{ number_format($stats['active'] ?? 0) }}</span>
                <span class="p-2 rounded-xl bg-emerald-500/10 text-emerald-400 text-xs font-mono">Live</span>
            </div>
            <div class="text-[11px] text-slate-400">Eligible to receive broadcasts</div>
        </div>

        <div class="glass-panel p-5 rounded-2xl border border-white/5 space-y-1">
            <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Unsubscribed (GDPR)</div>
            <div class="text-2xl font-extrabold text-white flex items-center justify-between">
                <span>{{ number_format($stats['unsubscribed'] ?? 0) }}</span>
                <span class="p-2 rounded-xl bg-slate-500/10 text-slate-400 text-xs font-mono">Opt-Out</span>
            </div>
            <div class="text-[11px] text-slate-400">Opted out from newsletters</div>
        </div>

        <div class="glass-panel p-5 rounded-2xl border border-white/5 space-y-1">
            <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Campaigns Dispatched</div>
            <div class="text-2xl font-extrabold text-white flex items-center justify-between">
                <span>{{ number_format($stats['campaigns_count'] ?? 0) }}</span>
                <span class="p-2 rounded-xl bg-amber-500/10 text-amber-400 text-xs font-mono">Sent</span>
            </div>
            <div class="text-[11px] text-slate-400">Total broadcasts sent</div>
        </div>
    </div>

    <!-- Action Header & Tabs -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <!-- Tab Switcher -->
        <div class="flex items-center gap-2 p-1 rounded-2xl bg-white/[0.03] border border-white/5 w-fit">
            <button @click="activeTab = 'subscribers'" 
                    :class="activeTab === 'subscribers' ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20' : 'text-slate-400 hover:text-white'"
                    class="px-4 py-2 rounded-xl text-xs transition-all cursor-pointer">
                Subscriber Audience ({{ $subscribers->total() }})
            </button>
            <button @click="activeTab = 'campaigns'" 
                    :class="activeTab === 'campaigns' ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20' : 'text-slate-400 hover:text-white'"
                    class="px-4 py-2 rounded-xl text-xs transition-all cursor-pointer">
                Campaign Broadcast History ({{ count($campaigns) }})
            </button>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-3">
            <button @click="showComposer = true"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs shadow-lg shadow-emerald-500/20 transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                <span>Compose Broadcast</span>
            </button>

            <a href="{{ route('admin.subscribers.export') }}" class="flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-white font-semibold text-xs border border-white/10 transition-all cursor-pointer">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    <!-- TAB 1: Subscribers List -->
    <div x-show="activeTab === 'subscribers'" class="glass-panel rounded-3xl overflow-hidden border border-white/5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-white/5 bg-white/[0.01] text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="p-4 font-semibold">Subscriber Email</th>
                        <th class="p-4 font-semibold">Audience Status</th>
                        <th class="p-4 font-semibold">Subscribed Date</th>
                        <th class="p-4 font-semibold">Unsubscribed At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($subscribers as $sub)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="p-4 font-medium text-white flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 {{ $sub->is_active ? 'text-emerald-400' : 'text-slate-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                <span>{{ $sub->email }}</span>
                            </td>
                            <td class="p-4">
                                @if($sub->is_active)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                        ACTIVE DELIVERABLE
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-500/10 text-slate-400 border border-slate-500/20">
                                        OPTED OUT
                                    </span>
                                @endif
                            </td>
                            <td class="p-4 text-slate-400 font-mono text-[11px]">{{ $sub->created_at->format('d M Y, H:i') }}</td>
                            <td class="p-4 text-slate-400 font-mono text-[11px]">
                                {{ $sub->unsubscribed_at ? $sub->unsubscribed_at->format('d M Y, H:i') : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-8 text-center text-slate-400">No subscribers registered yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-white/5">
            {{ $subscribers->links() }}
        </div>
    </div>

    <!-- TAB 2: Campaign History -->
    <div x-show="activeTab === 'campaigns'" style="display: none;" class="glass-panel rounded-3xl overflow-hidden border border-white/5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-white/5 bg-white/[0.01] text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="p-4 font-semibold">Subject / Campaign Title</th>
                        <th class="p-4 font-semibold">Dispatched To</th>
                        <th class="p-4 font-semibold">Sender</th>
                        <th class="p-4 font-semibold">Dispatch Date</th>
                        <th class="p-4 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($campaigns as $camp)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="p-4 font-medium text-white">
                                <div class="font-bold text-slate-100">{{ $camp->subject }}</div>
                                @if($camp->preview_text)
                                    <div class="text-[11px] text-slate-400 italic line-clamp-1 mt-0.5">"{{ $camp->preview_text }}"</div>
                                @endif
                            </td>
                            <td class="p-4 text-emerald-400 font-bold font-mono">
                                {{ number_format($camp->recipient_count) }} subscribers
                            </td>
                            <td class="p-4 text-slate-300">
                                {{ $camp->sender->name ?? 'Admin User' }}
                            </td>
                            <td class="p-4 text-slate-400 font-mono text-[11px]">
                                {{ $camp->sent_at ? $camp->sent_at->format('d M Y, H:i') : $camp->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="p-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                    DISPATCHED
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-slate-400">No campaigns broadcast yet. Click "Compose Broadcast" to create your first email campaign!</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- COMPOSE BROADCAST CAMPAIGN MODAL -->
    <div x-show="showComposer" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         style="display: none;"
         class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
        
        <div class="glass-panel rounded-3xl p-6 sm:p-8 max-w-2xl w-full border border-white/10 shadow-2xl space-y-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-4 border-b border-white/5">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        <span>Compose Newsletter Broadcast</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-0.5">Send a branded technical bulletin, safety advisory, or servicing promotion</p>
                </div>
                <button @click="showComposer = false" class="text-slate-400 hover:text-white transition-colors cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Audience Notice Banner -->
            <div class="p-3.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-300 flex items-center gap-3">
                <svg class="w-5 h-5 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <div>
                    This email will be automatically formatted in the MCS Network brand template and dispatched to <strong class="text-white">{{ $stats['active'] ?? 0 }} active opt-in subscribers</strong>. Each email includes a personal one-click GDPR unsubscribe link.
                </div>
            </div>

            <form action="{{ route('admin.subscribers.broadcast') }}" method="POST" id="broadcastForm" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Email Subject Line <span class="text-rose-400">*</span></label>
                    <input type="text" name="subject" required placeholder="e.g. Essential Spring Caravan De-Winterisation Checklist & Gas Safety Advice" class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs focus:outline-none focus:border-emerald-500/50">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Preheader / Inbox Preview Text (Optional)</label>
                    <input type="text" name="preview_text" placeholder="e.g. Ensure damp-free touring and leak-free gas pipes before your Easter journey." class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs focus:outline-none focus:border-emerald-500/50">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Campaign Content / Body <span class="text-rose-400">*</span></label>
                    <textarea name="content" rows="8" required placeholder="Dear Leisure Vehicle Owner,&#10;&#10;As the touring season gets underway, our network of certified mobile engineers has put together the key safety inspections every caravan and motorhome owner should carry out...&#10;&#10;1. Habitation & Damp Testing&#10;2. Gas Appliance Pressure Checks&#10;3. Chassis, Hitch & Brake Adjustments" class="w-full px-4 py-3 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs focus:outline-none focus:border-emerald-500/50 leading-relaxed font-sans"></textarea>
                    <p class="text-[11px] text-slate-400 mt-1">Paragraphs and line breaks are automatically formatted cleanly for all modern email clients.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-white/5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Call-to-Action Button Label (Optional)</label>
                        <input type="text" name="cta_text" placeholder="e.g. Book Habitation Check" class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs focus:outline-none focus:border-emerald-500/50">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Call-to-Action Button Link (Optional)</label>
                        <input type="url" name="cta_url" placeholder="https://mcsnetwork.co.uk/services" class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs focus:outline-none focus:border-emerald-500/50">
                    </div>
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-white/5">
                    <button type="button" @click="showTestModal = true" class="px-4 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 text-xs font-semibold flex items-center gap-1.5 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        <span>Send Test to My Inbox</span>
                    </button>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="showComposer = false" class="px-4 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 text-xs font-semibold transition-colors cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" onclick="return confirm('Ready to send? This broadcast will be queued immediately to all active subscribers.')" class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs shadow-lg shadow-emerald-500/20 flex items-center gap-1.5 transition-all cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                            <span>Send Broadcast Campaign</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- SEND TEST EMAIL PREVIEW MODAL -->
    <div x-show="showTestModal" 
         style="display: none;"
         class="fixed inset-0 z-50 bg-black/85 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="glass-panel rounded-3xl p-6 max-w-md w-full border border-amber-500/20 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-white/5">
                <h3 class="text-sm font-bold text-white flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span>Send Test Preview</span>
                </h3>
                <button @click="showTestModal = false" class="text-slate-400 hover:text-white">&times;</button>
            </div>

            <p class="text-xs text-slate-300 leading-relaxed">
                Enter your email address to receive an immediate test preview of the broadcast before sending to subscribers:
            </p>

            <form action="{{ route('admin.subscribers.test') }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="subject" :value="document.querySelector('#broadcastForm input[name=subject]')?.value || 'Test Subject'">
                <input type="hidden" name="preview_text" :value="document.querySelector('#broadcastForm input[name=preview_text]')?.value || ''">
                <input type="hidden" name="content" :value="document.querySelector('#broadcastForm textarea[name=content]')?.value || 'Test content preview'">
                <input type="hidden" name="cta_text" :value="document.querySelector('#broadcastForm input[name=cta_text]')?.value || ''">
                <input type="hidden" name="cta_url" :value="document.querySelector('#broadcastForm input[name=cta_url]')?.value || ''">

                <div>
                    <label class="block text-[11px] font-semibold text-slate-400 mb-1">Recipient Test Email</label>
                    <input type="email" name="test_email" required value="{{ auth()->user()->email ?? 'admin@mcsnetwork.co.uk' }}" class="w-full px-4 py-2.5 rounded-xl bg-white/[0.04] border border-white/10 text-white text-xs focus:outline-none focus:border-amber-500/50">
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="showTestModal = false" class="px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 text-xs">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-md shadow-amber-500/20">
                        Dispatch Test Preview
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
