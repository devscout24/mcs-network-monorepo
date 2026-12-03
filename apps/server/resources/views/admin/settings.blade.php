@extends('admin.layouts.app')

@section('title', 'Platform Settings')
@section('page_title', 'Platform Settings')
@section('page_subtitle', 'Decoupled SMTP relay, Stripe payment gateway credentials, commission economics, and administrative security')

@section('content')
<div class="max-w-5xl space-y-8" 
     x-data="{
        activeTab: '{{ old('_tab', request('tab', $activeTab ?? 'general')) }}',
        testEmailModal: false,
        testEmailAddress: '{{ auth()->user()->email ?? 'admin@mcsnetwork.co.uk' }}',
        testEmailLoading: false,
        testEmailSuccess: null,
        testEmailError: null,
        testStripeLoading: false,
        testStripeSuccess: null,
        testStripeError: null,
        showMailPassword: false,
        showStripeTestSecret: false,
        showStripeLiveSecret: false,
        showStripeTestWebhook: false,
        showStripeLiveWebhook: false,

        async runTestEmail() {
            if (!this.testEmailAddress) return;
            this.testEmailLoading = true;
            this.testEmailSuccess = null;
            this.testEmailError = null;

            try {
                const res = await fetch('{{ route('admin.settings.mail.test') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ test_email: this.testEmailAddress })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.testEmailSuccess = data.message;
                } else {
                    this.testEmailError = data.message || 'Failed to dispatch test email.';
                }
            } catch (err) {
                this.testEmailError = 'Network error communicating with mail dispatcher.';
            } finally {
                this.testEmailLoading = false;
            }
        },

        async runTestStripe() {
            this.testStripeLoading = true;
            this.testStripeSuccess = null;
            this.testStripeError = null;

            try {
                const res = await fetch('{{ route('admin.settings.stripe.test') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({})
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.testStripeSuccess = data.message + ' (Active: ' + (data.mode ? data.mode.toUpperCase() : 'UNKNOWN') + ', Currencies: ' + (data.currencies || 'GBP') + ')';
                } else {
                    this.testStripeError = data.message || 'Stripe API connection test failed.';
                }
            } catch (err) {
                this.testStripeError = 'Network error attempting to contact Stripe API.';
            } finally {
                this.testStripeLoading = false;
            }
        }
     }">

    <!-- Top Settings Tab Navigation -->
    <div class="flex items-center gap-2 p-1.5 rounded-2xl bg-obsidian-900 border border-white/10 overflow-x-auto">
        <button type="button" 
                @click="activeTab = 'general'" 
                :class="activeTab === 'general' ? 'bg-emerald-500 text-obsidian-950 font-bold shadow-lg shadow-emerald-500/20' : 'text-slate-400 hover:text-white'" 
                class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold transition-all whitespace-nowrap cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>
            <span>General &amp; Economics</span>
        </button>

        <button type="button" 
                @click="activeTab = 'mail'" 
                :class="activeTab === 'mail' ? 'bg-emerald-500 text-obsidian-950 font-bold shadow-lg shadow-emerald-500/20' : 'text-slate-400 hover:text-white'" 
                class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold transition-all whitespace-nowrap cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
            <span>Mail &amp; SMTP Gateway</span>
            @if(!empty($mailDiagnostics['host']) && $mailDiagnostics['mailer'] === 'smtp')
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            @endif
        </button>

        <button type="button" 
                @click="activeTab = 'stripe'" 
                :class="activeTab === 'stripe' ? 'bg-emerald-500 text-obsidian-950 font-bold shadow-lg shadow-emerald-500/20' : 'text-slate-400 hover:text-white'" 
                class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold transition-all whitespace-nowrap cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
            <span>Stripe Payment Gateway</span>
            <span class="px-1.5 py-0.5 rounded text-[9px] font-mono font-bold uppercase {{ ($stripeStats['is_live'] ?? false) ? 'bg-emerald-400/20 text-emerald-300' : 'bg-amber-400/20 text-amber-300' }}">
                {{ ($stripeStats['mode'] ?? 'test') === 'live' ? 'Live' : 'Test' }}
            </span>
        </button>

        <button type="button" 
                @click="activeTab = 'security'" 
                :class="activeTab === 'security' ? 'bg-emerald-500 text-obsidian-950 font-bold shadow-lg shadow-emerald-500/20' : 'text-slate-400 hover:text-white'" 
                class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold transition-all whitespace-nowrap cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            <span>Admin Security</span>
        </button>
    </div>

    <!-- ================================================================= -->
    <!-- TAB 1: GENERAL & ECONOMICS                                        -->
    <!-- ================================================================= -->
    <div x-show="activeTab === 'general'" x-cloak class="space-y-8">
        <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-8">
            @csrf
            <input type="hidden" name="_tab" value="general">

            <!-- Economics & Commission Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-6">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white tracking-wide uppercase">Platform Economics &amp; Commission</h2>
                        <p class="text-xs text-slate-400">Fee retained per completed inspection job &amp; payout limits</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Platform Fee Retained (%)</label>
                        <input type="number" name="platform_fee_percent" value="{{ old('platform_fee_percent', $settings['platform_fee_percent'] ?? '15') }}" min="0" max="50" step="0.5" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-emerald-500">
                        <p class="text-[11px] text-slate-400 mt-1">Platform retains fee; engineer receives net on completion.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Booking Deposit (%)</label>
                        <input type="number" name="booking_deposit_percent" value="{{ old('booking_deposit_percent', $settings['booking_deposit_percent'] ?? '25') }}" min="0" max="100" step="1" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-emerald-500">
                        <p class="text-[11px] text-slate-400 mt-1">Pre-authorized hold percentage at initial booking.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Min Payout Amount (£)</label>
                        <input type="number" name="payout_minimum_amount" value="{{ old('payout_minimum_amount', $settings['payout_minimum_amount'] ?? '50.00') }}" min="10" max="1000" step="5" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-emerald-500">
                        <p class="text-[11px] text-slate-400 mt-1">Minimum earnings balance required to request payout.</p>
                    </div>
                </div>
            </div>

            <!-- Contact & Company Information -->
            <div class="glass-panel rounded-3xl p-6 space-y-6">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white tracking-wide uppercase">Company &amp; Customer Contact</h2>
                        <p class="text-xs text-slate-400">Support channels shown on public site and customer invoices</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Company Name</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $settings['company_name'] ?? '') }}" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Company Registration Number</label>
                        <input type="text" name="company_registration_number" value="{{ old('company_registration_number', $settings['company_registration_number'] ?? '') }}" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">UK Postcode Address-List API Key (Ideal Postcodes)</label>
                        <input type="password" name="address_lookup_api_key" value="" placeholder="{{ $maskedSecrets['address_lookup_api_key'] ?: 'Not set — postcode lookup will only auto-fill town' }}" autocomplete="off" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                        <p class="text-[11px] text-slate-500 mt-1">postcodes.io (free) validates the postcode and fills the town. Add an API key from <a href="https://ideal-postcodes.co.uk" target="_blank" rel="noopener noreferrer" class="text-emerald-400 underline">ideal-postcodes.co.uk</a> to show the full UK house &amp; street address dropdown. Leave blank to keep the current key.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Registered Address</label>
                        <input type="text" name="company_registered_address" value="{{ old('company_registered_address', $settings['company_registered_address'] ?? '') }}" placeholder="" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Email Logo URL (blank = backend /logo.png)</label>
                        <input type="text" name="email_logo_url" value="{{ old('email_logo_url', $settings['email_logo_url'] ?? '') }}" placeholder="https://admin.mcsnetwork.co.uk/logo.png" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Registered Country (e.g. Scotland)</label>
                        <input type="text" name="company_registered_country" value="{{ old('company_registered_country', $settings['company_registered_country'] ?? '') }}" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Email Footer Tagline</label>
                        <input type="text" name="company_tagline" value="{{ old('company_tagline', $settings['company_tagline'] ?? '') }}" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Support Email</label>
                        <input type="email" name="contact_email" value="{{ old('contact_email', $settings['contact_email'] ?? '') }}" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Support Phone Number</label>
                        <input type="text" name="contact_phone" value="{{ old('contact_phone', $settings['contact_phone'] ?? '0330 127 6009') }}" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Emergency Out-of-Hours Phone</label>
                        <input type="text" name="emergency_phone" value="{{ old('emergency_phone', $settings['emergency_phone'] ?? '07700 900999') }}" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Office Hours Display</label>
                        <input type="text" name="office_hours" value="{{ old('office_hours', $settings['office_hours'] ?? 'Mon - Fri: 8:00 AM - 6:00 PM, Sat: 9:00 AM - 1:00 PM') }}" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Facebook Page URL (Footer Icon)</label>
                        <input type="url" name="social_facebook_url" value="{{ old('social_facebook_url', $settings['social_facebook_url'] ?? 'https://www.facebook.com/mcsnetworkuk') }}" placeholder="https://www.facebook.com/mcsnetworkuk" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Instagram URL (Footer Icon)</label>
                        <input type="url" name="social_instagram_url" value="{{ old('social_instagram_url', $settings['social_instagram_url'] ?? 'https://www.instagram.com/mcsnetworkuk?cnvx=Y3h5OGl3M3dkYXo3&utm_source=qr') }}" placeholder="https://www.instagram.com/mcsnetworkuk" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Uncovered Postcode Behaviour (Coverage Gate)</label>
                        <select name="allow_nationwide_fallback" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                            <option value="true" {{ ($settings['allow_nationwide_fallback'] ?? 'true') === 'true' ? 'selected' : '' }}>Allow nationwide dispatch fallback when no local engineer covers the postcode</option>
                            <option value="false" {{ ($settings['allow_nationwide_fallback'] ?? 'true') === 'false' ? 'selected' : '' }}>Strict engineer radius only — block uncovered postcodes (recommended for Scotland launch)</option>
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1">Switch to Strict mode during your Scotland launch to prevent customers in uncovered regions (e.g. Bristol) from completing paid bookings.</p>
                    </div>
                </div>
            </div>

            <!-- Notification Alerts -->
            <div class="glass-panel rounded-3xl p-6 space-y-6">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-purple-500/10 border border-purple-500/20 text-purple-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white tracking-wide uppercase">Administrator Alerts &amp; Email Notifications</h2>
                        <p class="text-xs text-slate-400">Configure notifications sent on key platform events</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Admin Notification Email</label>
                        <input type="email" name="admin_notification_email" value="{{ old('admin_notification_email', $settings['admin_notification_email'] ?? 'admin@mcsnetwork.co.uk') }}" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>

                    <div class="space-y-3 pt-2">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="hidden" name="notify_admin_new_booking" value="false">
                            <input type="checkbox" name="notify_admin_new_booking" value="true" {{ ($settings['notify_admin_new_booking'] ?? 'true') === 'true' ? 'checked' : '' }} class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-500 focus:ring-offset-obsidian-900 bg-obsidian-850 border-white/20">
                            <span class="text-xs text-slate-300 font-medium">Alert admin on new confirmed customer booking</span>
                        </label>

                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="hidden" name="notify_admin_new_application" value="false">
                            <input type="checkbox" name="notify_admin_new_application" value="true" {{ ($settings['notify_admin_new_application'] ?? 'true') === 'true' ? 'checked' : '' }} class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-500 focus:ring-offset-obsidian-900 bg-obsidian-850 border-white/20">
                            <span class="text-xs text-slate-300 font-medium">Alert admin on new engineer partnership application</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Booking Schedule Rules & Date Restraints Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-6">
                <div class="flex items-center justify-between border-b border-white/5 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-xl bg-cyan-500/10 border border-cyan-500/20 text-cyan-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-white tracking-wide uppercase">Booking Schedule Rules &amp; Date Restraints</h2>
                            <p class="text-xs text-slate-400">Customer booking lead times, advance scheduling horizon, and strict boundary controls</p>
                        </div>
                    </div>

                    <div class="hidden sm:flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-full font-mono text-[10px] font-bold uppercase bg-cyan-500/10 text-cyan-400 border border-cyan-500/30">
                            Restraint: 0 Days ≤ Window ≤ 365 Days
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Minimum Booking Notice (Days in Advance)</label>
                        <input type="number" name="booking_min_days_notice" value="{{ old('booking_min_days_notice', $settings['booking_min_days_notice'] ?? '2') }}" min="0" max="90" step="1" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-cyan-500">
                        <p class="text-[11px] text-slate-400 mt-1">Lead time required before appointment. Set 0 for same-day, 1 for tomorrow. <strong>Min ≥ 0 (no past dates)</strong>.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Maximum Booking Horizon (Days into Future)</label>
                        <input type="number" name="booking_max_days_advance" value="{{ old('booking_max_days_advance', $settings['booking_max_days_advance'] ?? '30') }}" min="1" max="365" step="1" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-cyan-500">
                        <p class="text-[11px] text-slate-400 mt-1">Maximum future scheduling window. E.g. 30 days, 60 days. <strong>Max ≤ 365 (cannot book &gt; 1 year)</strong>.</p>
                    </div>
                </div>
            </div>

            <!-- Testing & QA Controls Card -->
            <div class="glass-panel rounded-3xl p-6 space-y-6">
                <div class="flex items-center justify-between border-b border-white/5 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path></svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-white tracking-wide uppercase">Testing &amp; QA Controls (Validation Bypass)</h2>
                            <p class="text-xs text-slate-400">Developer staging controls for bypassing scheduled date locks and digital inspection submit gates during rapid testing</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-full font-mono text-[10px] font-bold uppercase border {{ ($settings['bypass_inspection_validation'] ?? 'false') === 'true' ? 'bg-amber-500/10 text-amber-400 border-amber-500/30' : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30' }}">
                            {{ ($settings['bypass_inspection_validation'] ?? 'false') === 'true' ? '⚠ Testing Bypass Active' : '✓ Strict Gate (Production)' }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Inspection Start &amp; Submit Validation</label>
                        <select name="bypass_inspection_validation" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                            <option value="false" {{ ($settings['bypass_inspection_validation'] ?? 'false') === 'false' ? 'selected' : '' }}>Strict Validation Active (Production — date lock &amp; 10-rule submit gate enforced)</option>
                            <option value="true" {{ ($settings['bypass_inspection_validation'] ?? 'false') === 'true' ? 'selected' : '' }}>Bypass Validation Active (Testing Mode — allow immediate start &amp; instant submission)</option>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">When enabled, engineers can immediately start inspections on jobs scheduled in the future and submit without completing every gate.</p>
                    </div>

                    <div class="p-4 rounded-2xl bg-amber-500/5 border border-amber-500/20 text-xs text-amber-200/90 space-y-1">
                        <div class="font-bold text-amber-300 flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <span>Testing Mode Guidance</span>
                        </div>
                        <p>When enabled, engineers can immediately start jobs and launch inspections regardless of appointment date, and submit forms without filling mandatory items. Use this for rapid staging and end-to-end flow testing.</p>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end">
                <button type="submit" class="px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm tracking-wide transition-all shadow-lg shadow-emerald-600/20 cursor-pointer flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span>Save General Settings</span>
                </button>
            </div>
        </form>
    </div>

    <!-- ================================================================= -->
    <!-- TAB 2: MAIL & SMTP GATEWAY                                        -->
    <!-- ================================================================= -->
    <div x-show="activeTab === 'mail'" x-cloak class="space-y-8">
        
        <!-- Mail Health & Diagnostics Bar -->
        <div class="glass-panel rounded-3xl p-6 space-y-6">
            <div class="flex items-center justify-between border-b border-white/5 pb-4">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white tracking-wide uppercase">Mail &amp; SMTP Relay Configuration</h2>
                        <p class="text-xs text-slate-400">Customer booking receipts, dispatch alerts, quote updates, and password resets</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-full font-mono text-[10px] font-bold uppercase border {{ $mailDiagnostics['mailer'] === 'smtp' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30' : 'bg-amber-500/10 text-amber-400 border-amber-500/30' }}">
                        {{ $mailDiagnostics['mailer'] === 'smtp' ? '● SMTP Relay Active' : '● Driver: ' . strtoupper($mailDiagnostics['mailer']) }}
                    </span>
                </div>
            </div>

            <!-- Diagnostics Metrics Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                    <span class="text-slate-400 text-[10px] uppercase font-mono">Driver</span>
                    <div class="font-bold text-white font-mono uppercase">{{ $mailDiagnostics['mailer'] }}</div>
                </div>

                <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                    <span class="text-slate-400 text-[10px] uppercase font-mono">SMTP Host:Port</span>
                    <div class="font-bold text-white font-mono truncate" title="{{ $mailDiagnostics['host'] }}:{{ $mailDiagnostics['port'] }}">
                        {{ $mailDiagnostics['host'] }}:{{ $mailDiagnostics['port'] }}
                    </div>
                </div>

                <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                    <span class="text-slate-400 text-[10px] uppercase font-mono">Security / Scheme</span>
                    <div class="font-bold text-white font-mono uppercase">{{ $mailDiagnostics['encryption'] }}</div>
                </div>

                <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                    <span class="text-slate-400 text-[10px] uppercase font-mono">Sender Identity</span>
                    <div class="font-bold text-white truncate" title="{{ $mailDiagnostics['from_address'] }}">
                        {{ $mailDiagnostics['from_name'] }}
                    </div>
                </div>
            </div>

            <!-- Queue & Scheduler Health Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                    <span class="text-slate-400 text-[10px] uppercase font-mono">Queue Driver</span>
                    <div class="font-bold text-white font-mono uppercase">{{ $mailDiagnostics['queue_connection'] ?? 'sync' }}</div>
                </div>

                <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                    <span class="text-slate-400 text-[10px] uppercase font-mono">Pending Queue Jobs</span>
                    <div class="font-bold font-mono {{ ($mailDiagnostics['pending_jobs'] ?? 0) > 10 ? 'text-amber-400' : 'text-emerald-400' }}">
                        {{ $mailDiagnostics['pending_jobs'] ?? 0 }}
                    </div>
                </div>

                <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                    <span class="text-slate-400 text-[10px] uppercase font-mono">Failed Jobs</span>
                    <div class="font-bold font-mono {{ ($mailDiagnostics['failed_jobs'] ?? 0) > 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                        {{ $mailDiagnostics['failed_jobs'] ?? 0 }}
                    </div>
                </div>

                <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                    <span class="text-slate-400 text-[10px] uppercase font-mono">Scheduler Heartbeat</span>
                    <div class="font-bold font-mono truncate {{ !empty($mailDiagnostics['scheduler_heartbeat']) ? 'text-emerald-400' : 'text-amber-400' }}" title="{{ $mailDiagnostics['scheduler_heartbeat'] ?? 'No cron heartbeat recorded yet' }}">
                        {{ !empty($mailDiagnostics['scheduler_heartbeat']) ? \Illuminate\Support\Carbon::parse($mailDiagnostics['scheduler_heartbeat'])->diffForHumans() : 'Not recorded' }}
                    </div>
                </div>
            </div>

            <!-- Interactive Send Test Email Bar -->
            <div class="p-4 rounded-2xl bg-blue-500/4 border border-blue-500/20 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <div class="text-xs font-bold text-blue-400 flex items-center gap-1.5 uppercase tracking-wide">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            Live SMTP Connection Test
                        </div>
                        <p class="text-[11px] text-slate-300">Dispatch a live test email directly to verify relay authentication and deliverability</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="email" 
                               x-model="testEmailAddress" 
                               placeholder="admin@mcsnetwork.co.uk" 
                               class="bg-obsidian-850 border border-white/10 rounded-xl px-3 py-1.5 text-xs text-white focus:outline-none focus:border-blue-500 w-56 font-mono">

                        <button type="button" 
                                @click="runTestEmail()" 
                                :disabled="testEmailLoading" 
                                class="px-4 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs transition-colors flex items-center gap-1.5 cursor-pointer disabled:opacity-50 shadow-lg shadow-blue-600/20">
                            <svg x-show="!testEmailLoading" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                            <svg x-show="testEmailLoading" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            <span x-text="testEmailLoading ? 'Dispatching...' : 'Send Test Mail'"></span>
                        </button>
                    </div>
                </div>

                <!-- Test Email Alert Messages -->
                <div x-show="testEmailSuccess" x-cloak class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-300 flex items-start gap-2">
                    <svg class="w-4 h-4 text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span x-text="testEmailSuccess"></span>
                </div>

                <div x-show="testEmailError" x-cloak class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-xs text-rose-300 flex items-start gap-2">
                    <svg class="w-4 h-4 text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span x-text="testEmailError"></span>
                </div>
            </div>
        </div>

        <!-- Mail Settings Form -->
        <form action="{{ route('admin.settings.mail.update') }}" method="POST" class="space-y-6">
            @csrf
            <input type="hidden" name="_tab" value="mail">

            <div class="glass-panel rounded-3xl p-6 space-y-6">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white tracking-wide uppercase">SMTP Server Connection Credentials</h2>
                        <p class="text-xs text-slate-400">Settings saved here override .env and take effect immediately across all application mailables</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Mailer Driver</label>
                        <select name="mail_mailer" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                            <option value="smtp" {{ old('mail_mailer', $settings['mail_mailer'] ?? 'smtp') === 'smtp' ? 'selected' : '' }}>SMTP (Recommended)</option>
                            <option value="log" {{ old('mail_mailer', $settings['mail_mailer'] ?? 'smtp') === 'log' ? 'selected' : '' }}>Log (Testing / Developer Mock)</option>
                            <option value="sendmail" {{ old('mail_mailer', $settings['mail_mailer'] ?? 'smtp') === 'sendmail' ? 'selected' : '' }}>Sendmail (Local Server Binary)</option>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">SMTP connects directly to Mailgun, SendGrid, Amazon SES, or Mailpit.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">SMTP Host</label>
                        <input type="text" name="mail_host" value="{{ old('mail_host', $settings['mail_host'] ?? config('mail.mailers.smtp.host')) }}" placeholder="smtp.mailgun.org" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-emerald-500">
                        <p class="text-[11px] text-slate-400 mt-1">E.g. smtp.mailgun.org, smtp.sendgrid.net, smtp.gmail.com</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">SMTP Port</label>
                        <input type="number" name="mail_port" value="{{ old('mail_port', $settings['mail_port'] ?? config('mail.mailers.smtp.port', 587)) }}" placeholder="587" min="1" max="65535" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-emerald-500">
                        <p class="text-[11px] text-slate-400 mt-1">Common ports: 587 (TLS/STARTTLS), 465 (SSL), 2525</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Encryption Protocol</label>
                        <select name="mail_encryption" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                            <option value="tls" {{ old('mail_encryption', $settings['mail_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' }}>TLS / STARTTLS (Recommended)</option>
                            <option value="ssl" {{ old('mail_encryption', $settings['mail_encryption'] ?? 'tls') === 'ssl' ? 'selected' : '' }}>SSL (Implicit)</option>
                            <option value="none" {{ old('mail_encryption', $settings['mail_encryption'] ?? 'tls') === 'none' ? 'selected' : '' }}>None (Unencrypted Localhost)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">SMTP Username</label>
                        <input type="text" name="mail_username" value="{{ old('mail_username', $settings['mail_username'] ?? config('mail.mailers.smtp.username')) }}" placeholder="postmaster@domain.com or apikey" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">SMTP Password</label>
                        <div class="relative">
                            <input :type="showMailPassword ? 'text' : 'password'" 
                                   name="mail_password" 
                                   placeholder="{{ !empty($maskedSecrets['mail_password']) ? $maskedSecrets['mail_password'] : 'Enter SMTP password or API token' }}" 
                                   class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono pr-10 focus:outline-none focus:border-emerald-500">
                            <button type="button" 
                                    @click="showMailPassword = !showMailPassword" 
                                    class="absolute right-3 top-3 text-slate-400 hover:text-white cursor-pointer">
                                <svg x-show="!showMailPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                <svg x-show="showMailPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1">Encrypted with APP_KEY. Leave blank to retain existing encrypted password.</p>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Default "From" Email Address</label>
                        <input type="email" name="mail_from_address" value="{{ old('mail_from_address', $settings['mail_from_address'] ?? config('mail.from.address', 'support@mcsnetwork.co.uk')) }}" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500 font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Default "From" Display Name</label>
                        <input type="text" name="mail_from_name" value="{{ old('mail_from_name', $settings['mail_from_name'] ?? config('mail.from.name', 'MCS Network')) }}" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    </div>
                </div>

                <div class="flex justify-end pt-4 border-t border-white/5">
                    <button type="submit" class="px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm tracking-wide transition-all shadow-lg shadow-emerald-600/20 cursor-pointer flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Save Mail / SMTP Settings</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- ================================================================= -->
    <!-- TAB 3: STRIPE PAYMENT GATEWAY                                     -->
    <!-- ================================================================= -->
    <div x-show="activeTab === 'stripe'" x-cloak class="space-y-8">

        <!-- Stripe Telemetry & Health Card -->
        <div class="glass-panel rounded-3xl p-6 space-y-6">
            <div class="flex items-center justify-between border-b border-white/5 pb-4">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white tracking-wide uppercase">Stripe Payment Gateway & Webhook Health</h2>
                        <p class="text-xs text-slate-400">Card pre-authorizations, manual fund capture on job completion, and webhook ingestion</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-full font-mono text-[10px] font-bold uppercase border {{ ($stripeStats['is_live'] ?? false) ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30' : 'bg-amber-500/10 text-amber-400 border-amber-500/30' }}">
                        {{ ($stripeStats['is_live'] ?? false) ? '● Live Production' : '● Test / Sandbox' }}
                    </span>
                </div>
            </div>

            <!-- Health & Connection Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                    <span class="text-slate-400 text-[10px] uppercase font-mono">Publishable Key</span>
                    <div class="font-bold flex items-center gap-1.5 {{ $stripeStats['has_api_key'] ? 'text-emerald-400' : 'text-rose-400' }}">
                        <span>{{ $stripeStats['has_api_key'] ? '✓ Configured' : '✕ Missing' }}</span>
                    </div>
                </div>

                <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                    <span class="text-slate-400 text-[10px] uppercase font-mono">Secret API Key</span>
                    <div class="font-bold flex items-center gap-1.5 {{ $stripeStats['has_secret'] ? 'text-emerald-400' : 'text-rose-400' }}">
                        <span>{{ $stripeStats['has_secret'] ? '✓ Configured' : '✕ Missing' }}</span>
                    </div>
                </div>

                <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                    <span class="text-slate-400 text-[10px] uppercase font-mono">Webhook Secret</span>
                    <div class="font-bold flex items-center gap-1.5 {{ $stripeStats['has_webhook_secret'] ? 'text-emerald-400' : 'text-amber-400' }}">
                        <span>{{ $stripeStats['has_webhook_secret'] ? '✓ Verified' : '⚠ Unsigned Mode' }}</span>
                    </div>
                </div>

                <div class="p-3 rounded-2xl bg-white/2 border border-white/5 space-y-1">
                    <span class="text-slate-400 text-[10px] uppercase font-mono">Events Ingested</span>
                    <div class="font-bold text-white font-mono">
                        {{ $stripeStats['total_events'] }} processed
                    </div>
                </div>
            </div>

            <!-- Financial Ledger Metrics -->
            <div class="p-4 rounded-2xl bg-white/2 border border-white/5 flex flex-wrap items-center justify-between gap-4 text-xs">
                <div class="space-y-0.5">
                    <span class="text-slate-400 text-[11px]">Realized Captured Revenue:</span>
                    <div class="font-mono font-bold text-emerald-400 text-base">£{{ number_format($stripeStats['captured_revenue'], 2) }} ({{ $stripeStats['captured_count'] }} captures)</div>
                </div>
                <div class="space-y-0.5">
                    <span class="text-slate-400 text-[11px]">Active Pre-Auth Holds:</span>
                    <div class="font-mono font-bold text-blue-400 text-base">{{ $stripeStats['authorized_holds'] }} uncaptured</div>
                </div>
                <div class="space-y-0.5">
                    <span class="text-slate-400 text-[11px]">Released / Refunded:</span>
                    <div class="font-mono font-bold text-purple-400 text-base">{{ $stripeStats['refunded_count'] }} records</div>
                </div>
            </div>

            <!-- Interactive Stripe Ping Tool -->
            <div class="p-4 rounded-2xl bg-emerald-500/4 border border-emerald-500/20 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <div class="text-xs font-bold text-emerald-400 flex items-center gap-1.5 uppercase tracking-wide">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            Live Stripe API Connection Ping
                        </div>
                        <p class="text-[11px] text-slate-300">Test credentials against Stripe servers to verify API key validity, account readiness, and balance capability</p>
                    </div>

                    <button type="button" 
                            @click="runTestStripe()" 
                            :disabled="testStripeLoading" 
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition-colors flex items-center gap-1.5 cursor-pointer disabled:opacity-50 shadow-lg shadow-emerald-600/20">
                        <svg x-show="!testStripeLoading" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <svg x-show="testStripeLoading" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <span x-text="testStripeLoading ? 'Testing API...' : 'Test Stripe Connection'"></span>
                    </button>
                </div>

                <!-- Test Stripe Alert Messages -->
                <div x-show="testStripeSuccess" x-cloak class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-300 flex items-start gap-2">
                    <svg class="w-4 h-4 text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span x-text="testStripeSuccess"></span>
                </div>

                <div x-show="testStripeError" x-cloak class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-xs text-rose-300 flex items-start gap-2">
                    <svg class="w-4 h-4 text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span x-text="testStripeError"></span>
                </div>
            </div>
        </div>

        <!-- Stripe Settings Form -->
        <form action="{{ route('admin.settings.stripe.update') }}" method="POST" class="space-y-6">
            @csrf
            <input type="hidden" name="_tab" value="stripe">

            <div class="glass-panel rounded-3xl p-6 space-y-6">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-xl bg-purple-500/10 border border-purple-500/20 text-purple-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-white tracking-wide uppercase">Gateway Environment &amp; Payment Parameters</h2>
                        <p class="text-xs text-slate-400">Control active operational mode, pre-authorization hold rules, and currency</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Stripe Environment Mode</label>
                        <select name="stripe_mode" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                            <option value="test" {{ old('stripe_mode', $settings['stripe_mode'] ?? 'test') === 'test' ? 'selected' : '' }}>Test / Sandbox Mode</option>
                            <option value="live" {{ old('stripe_mode', $settings['stripe_mode'] ?? 'test') === 'live' ? 'selected' : '' }}>Live Production</option>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Selects between Test and Live credentials automatically.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Payment Capture Method</label>
                        <select name="stripe_preauth_enabled" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                            <option value="true" {{ old('stripe_preauth_enabled', $settings['stripe_preauth_enabled'] ?? 'true') === 'true' ? 'selected' : '' }}>Pre-authorization (Hold Funds, Capture on Completion)</option>
                            <option value="false" {{ old('stripe_preauth_enabled', $settings['stripe_preauth_enabled'] ?? 'true') === 'false' ? 'selected' : '' }}>Immediate Capture on Initial Booking</option>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Holds funds until engineer completes inspection or repair.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Settlement Currency</label>
                        <input type="text" name="stripe_currency" value="{{ old('stripe_currency', $settings['stripe_currency'] ?? 'GBP') }}" required maxlength="3" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono uppercase focus:outline-none focus:border-emerald-500">
                        <p class="text-[11px] text-slate-400 mt-1">Three-letter ISO currency code (default: GBP).</p>
                    </div>
                </div>

                <!-- Webhook Endpoint Guidance Card -->
                <div class="p-4 rounded-2xl bg-white/2 border border-white/5 space-y-2 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-white flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                            Stripe Webhook Listener Endpoint URL:
                        </span>
                        <span class="text-[10px] text-slate-400 font-mono">POST listener</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="text" readonly value="{{ url('/api/stripe/webhook') }}" class="w-full bg-obsidian-950 border border-white/10 rounded-xl px-3 py-2 text-xs text-emerald-300 font-mono select-all">
                        <button type="button" onclick="navigator.clipboard.writeText('{{ url('/api/stripe/webhook') }}'); alert('Webhook URL copied to clipboard!');" class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors cursor-pointer shrink-0">
                            Copy
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-400">Add this endpoint in your Stripe Dashboard under Developers &gt; Webhooks with events: <code>payment_intent.amount_capturable_updated</code>, <code>payment_intent.succeeded</code>, <code>payment_intent.payment_failed</code>, <code>charge.refunded</code>.</p>
                </div>

                <!-- Test Mode Credentials Group -->
                <div class="pt-4 border-t border-white/5 space-y-4">
                    <h3 class="text-xs font-bold text-amber-400 uppercase tracking-wider flex items-center gap-2">
                        <span>🧪 Test / Sandbox Environment Credentials</span>
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Test Publishable Key</label>
                            <input type="text" name="stripe_test_publishable_key" value="{{ old('stripe_test_publishable_key', $settings['stripe_test_publishable_key'] ?? '') }}" placeholder="pk_test_..." class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Test Secret Key</label>
                            <div class="relative">
                                <input :type="showStripeTestSecret ? 'text' : 'password'" 
                                       name="stripe_test_secret_key" 
                                       placeholder="{{ !empty($maskedSecrets['stripe_test_secret_key']) ? $maskedSecrets['stripe_test_secret_key'] : 'sk_test_...' }}" 
                                       class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono pr-10 focus:outline-none focus:border-emerald-500">
                                <button type="button" @click="showStripeTestSecret = !showStripeTestSecret" class="absolute right-3 top-3 text-slate-400 hover:text-white cursor-pointer">
                                    <svg x-show="!showStripeTestSecret" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    <svg x-show="showStripeTestSecret" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
                                </button>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1">Leave blank to retain stored encrypted secret.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Test Webhook Signing Secret</label>
                            <div class="relative">
                                <input :type="showStripeTestWebhook ? 'text' : 'password'" 
                                       name="stripe_test_webhook_secret" 
                                       placeholder="{{ !empty($maskedSecrets['stripe_test_webhook_secret']) ? $maskedSecrets['stripe_test_webhook_secret'] : 'whsec_...' }}" 
                                       class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono pr-10 focus:outline-none focus:border-emerald-500">
                                <button type="button" @click="showStripeTestWebhook = !showStripeTestWebhook" class="absolute right-3 top-3 text-slate-400 hover:text-white cursor-pointer">
                                    <svg x-show="!showStripeTestWebhook" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    <svg x-show="showStripeTestWebhook" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Live Production Credentials Group -->
                <div class="pt-4 border-t border-white/5 space-y-4">
                    <h3 class="text-xs font-bold text-emerald-400 uppercase tracking-wider flex items-center gap-2">
                        <span>🚀 Live Production Environment Credentials</span>
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Live Publishable Key</label>
                            <input type="text" name="stripe_live_publishable_key" value="{{ old('stripe_live_publishable_key', $settings['stripe_live_publishable_key'] ?? '') }}" placeholder="pk_live_..." class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Live Secret Key</label>
                            <div class="relative">
                                <input :type="showStripeLiveSecret ? 'text' : 'password'" 
                                       name="stripe_live_secret_key" 
                                       placeholder="{{ !empty($maskedSecrets['stripe_live_secret_key']) ? $maskedSecrets['stripe_live_secret_key'] : 'sk_live_...' }}" 
                                       class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono pr-10 focus:outline-none focus:border-emerald-500">
                                <button type="button" @click="showStripeLiveSecret = !showStripeLiveSecret" class="absolute right-3 top-3 text-slate-400 hover:text-white cursor-pointer">
                                    <svg x-show="!showStripeLiveSecret" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    <svg x-show="showStripeLiveSecret" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
                                </button>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1">Leave blank to retain stored encrypted secret.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Live Webhook Signing Secret</label>
                            <div class="relative">
                                <input :type="showStripeLiveWebhook ? 'text' : 'password'" 
                                       name="stripe_live_webhook_secret" 
                                       placeholder="{{ !empty($maskedSecrets['stripe_live_webhook_secret']) ? $maskedSecrets['stripe_live_webhook_secret'] : 'whsec_...' }}" 
                                       class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white font-mono pr-10 focus:outline-none focus:border-emerald-500">
                                <button type="button" @click="showStripeLiveWebhook = !showStripeLiveWebhook" class="absolute right-3 top-3 text-slate-400 hover:text-white cursor-pointer">
                                    <svg x-show="!showStripeLiveWebhook" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    <svg x-show="showStripeLiveWebhook" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-4 border-t border-white/5">
                    <button type="submit" class="px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm tracking-wide transition-all shadow-lg shadow-emerald-600/20 cursor-pointer flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Save Stripe Gateway Settings</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- ================================================================= -->
    <!-- TAB 4: ADMINISTRATOR SECURITY                                     -->
    <!-- ================================================================= -->
    <div x-show="activeTab === 'security'" x-cloak class="space-y-8">
        <div class="glass-panel rounded-3xl p-6 space-y-6">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-white tracking-wide uppercase">Administrator Security &amp; Password</h2>
                    <p class="text-xs text-slate-400">Change your Super Admin account password</p>
                </div>
            </div>

            <form action="{{ route('admin.settings.password') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Current Password</label>
                    <input type="password" name="current_password" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-rose-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">New Password</label>
                    <input type="password" name="password" required minlength="8" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-rose-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Confirm New Password</label>
                    <input type="password" name="password_confirmation" required minlength="8" class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-rose-500">
                </div>

                <div class="sm:col-span-3 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold text-xs transition-colors cursor-pointer flex items-center gap-2">
                        <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                        <span>Update Administrator Password</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
