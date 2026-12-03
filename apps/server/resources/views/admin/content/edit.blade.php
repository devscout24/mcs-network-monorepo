@extends('admin.layouts.app')

@section('title', 'Edit ' . $page->name . ' — Page Content')
@section('header', 'Edit ' . $page->name)

@section('content')
<div class="space-y-6">
    <!-- Top Action & Navigation Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-1">
                <a href="{{ route('admin.overview') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">Dashboard</a>
                <span>/</span>
                <a href="{{ route('admin.content.index') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">Page Content CMS</a>
                <span>/</span>
                <span class="text-slate-700 dark:text-slate-200">{{ $page->name }}</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
                <span>{{ $page->name }}</span>
                <span class="font-mono text-xs px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-white/[0.06] border border-slate-200 dark:border-white/10 text-emerald-700 dark:text-emerald-400 font-semibold">
                    /{{ $page->slug === 'home' ? '' : $page->slug }}
                </span>
                @if($page->is_dynamic)
                <span class="text-[10px] px-2 py-0.5 rounded-full bg-purple-50 dark:bg-purple-500/20 text-purple-700 dark:text-purple-300 font-semibold border border-purple-200 dark:border-purple-500/30">Dynamic Page</span>
                @endif
            </h1>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('admin.content.index') }}" class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-white/[0.04] border border-slate-200 dark:border-white/10 text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white text-xs font-medium transition-all">
                &larr; Back to Pages
            </a>
            @php
                $frontendBase = rtrim(config('services.frontend_url', env('FRONTEND_URL', 'https://mcsnetwork.co.uk')), '/');
                $publicPageUrl = $page->slug === 'home' ? $frontendBase : ($page->slug === 'services' ? "{$frontendBase}/services" : "{$frontendBase}/{$page->slug}");
            @endphp
            <a href="{{ $publicPageUrl }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-white/[0.04] border border-slate-200 dark:border-white/10 text-slate-700 dark:text-slate-300 hover:text-emerald-600 dark:hover:text-emerald-400 text-xs font-semibold transition-all flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                <span>View on Website</span>
            </a>
            <button form="content-edit-form" type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/20 transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                <span>Save & Publish Live</span>
            </button>
        </div>
    </div>

    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 text-emerald-800 dark:text-emerald-300 text-xs flex items-center justify-between shadow-2xs">
        <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-600 dark:text-emerald-400 hover:text-emerald-800 text-xs font-bold">&times;</button>
    </div>
    @endif

    @if($page->slug === 'services')
    <div class="p-4.5 rounded-2xl bg-amber-500/10 border border-amber-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
        <div class="flex items-start sm:items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center flex-shrink-0 border border-amber-500/30">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
            </div>
            <div>
                <h4 class="text-xs font-bold text-amber-900 dark:text-amber-300">Centralized Services & Checklists Catalog</h4>
                <p class="text-[11px] text-amber-800 dark:text-amber-400/90 mt-0.5 max-w-2xl leading-relaxed">
                    Individual service items, pricing, durations, features, and digital checklist templates are managed in the central Services Catalog. Any changes made there reflect automatically on both the Services Page and Homepage!
                </p>
            </div>
        </div>
        <a href="{{ route('admin.services') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-obsidian-950 font-bold text-xs shadow-md shadow-amber-500/20 transition-all flex-shrink-0 cursor-pointer">
            <span>Open Services Catalog &rarr;</span>
        </a>
    </div>
    @endif

    <form id="content-edit-form" action="{{ route('admin.content.update', $page->slug) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        @if($page->is_dynamic)
        <!-- ============================================================== -->
        <!-- A. DYNAMIC PAGE EDITOR (Terms, Privacy, Custom Policy)         -->
        <!-- ============================================================== -->
        <div class="glass-panel rounded-2xl border border-slate-200/90 dark:border-white/10 overflow-hidden shadow-xs" x-data="{ activeTab: 'body' }">
            <!-- Tabs Header -->
            <div class="flex items-center gap-1.5 p-2 bg-slate-100/90 dark:bg-obsidian-900/80 border-b border-slate-200 dark:border-white/10 overflow-x-auto select-none">
                <button type="button" @click="activeTab = 'body'" :class="activeTab === 'body' ? 'bg-white dark:bg-emerald-500/20 text-slate-900 dark:text-emerald-300 border-slate-200 dark:border-emerald-500/40 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border-transparent'" class="px-4 py-2 rounded-xl text-xs border transition-all flex items-center gap-2 cursor-pointer font-medium">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Page Content & Body (HTML / Markdown)</span>
                </button>

                <button type="button" @click="activeTab = 'seo'" :class="activeTab === 'seo' ? 'bg-white dark:bg-emerald-500/20 text-slate-900 dark:text-emerald-300 border-slate-200 dark:border-emerald-500/40 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border-transparent'" class="px-4 py-2 rounded-xl text-xs border transition-all flex items-center gap-2 cursor-pointer font-medium">
                    <svg class="w-4 h-4 text-cyan-600 dark:text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <span>SEO & Navigation Options</span>
                </button>
            </div>

            <div class="p-6">
                <!-- Tab 1: Body Content -->
                <div x-show="activeTab === 'body'" class="space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Document Title *</label>
                            <input type="text" name="name" value="{{ old('name', $page->name) }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">URL Route</label>
                            <input type="text" readonly value="/{{ $page->slug }}" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 dark:bg-white/[0.04] border border-slate-200 dark:border-white/10 text-slate-500 dark:text-slate-400 font-mono text-xs cursor-not-allowed">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 flex items-center justify-between">
                            <span>Document Body Content (`bodyHtml`)</span>
                            <span class="text-[10px] text-slate-500">Rendered directly as LegalDocument in frontend</span>
                        </label>
                        <textarea rows="16" name="content" placeholder="Enter page text, policy statements, terms, or markdown..." class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all leading-relaxed">{{ old('content', $page->content) }}</textarea>
                    </div>
                </div>

                <!-- Tab 2: SEO & Navigation -->
                <div x-show="activeTab === 'seo'" class="space-y-5">
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">SEO Meta Title</label>
                        <input type="text" name="meta_title" value="{{ old('meta_title', $page->meta_title) }}" placeholder="e.g. Terms & Services — MCS Network" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all font-medium">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">SEO Meta Description / Subtitle</label>
                        <textarea rows="3" name="meta_description" placeholder="Brief summary for Google search engine listings and document subtitle..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all leading-relaxed">{{ old('meta_description', $page->meta_description) }}</textarea>
                    </div>

                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-200 dark:border-white/10 space-y-3">
                        <label class="flex items-center gap-2.5 cursor-pointer text-xs text-slate-700 dark:text-slate-300">
                            <input type="checkbox" name="show_in_footer" value="1" {{ $page->show_in_footer ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <span class="font-bold text-slate-900 dark:text-white">Display in Website Footer</span>
                                <span class="text-slate-500 dark:text-slate-400 block text-[11px]">When checked, this link is included dynamically in the website footer under Dynamic Legal Pages.</span>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Bottom Action Footer -->
            <div class="p-4 bg-slate-50 dark:bg-obsidian-900/90 border-t border-slate-200 dark:border-white/10 flex items-center justify-between">
                <span class="text-xs text-slate-500 dark:text-slate-400">Edits update `/api/content/pages/{{ $page->slug }}` immediately.</span>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/20 transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    <span>Save & Publish Live</span>
                </button>
            </div>
        </div>

        @elseif($page->slug === 'global')
        <!-- ============================================================== -->
        <!-- B. GLOBAL LAYOUT (Header Logo + Footer Config)                 -->
        <!-- ============================================================== -->
        @php
            $headerSec = $page->sections->firstWhere('section_key', 'header') ?? $page->sections->firstWhere('section_key', 'header_announcement');
            $footerSec = $page->sections->firstWhere('section_key', 'footer');
            $dynamicFooterPages = \App\Models\Page::where('is_dynamic', true)->where('show_in_footer', true)->get();

            $footerServices = $footerSec?->items ?? [
                ['label' => 'Motorhome Habitation Check', 'url' => '/services#motorhome-habitation-check'],
                ['label' => 'Caravan Servicing', 'url' => '/services#caravan-servicing'],
                ['label' => 'Twin Axle Caravan Servicing', 'url' => '/services#twin-axle-caravan-servicing'],
                ['label' => 'Gas Safety Checks', 'url' => '/services#gas-safety-checks'],
                ['label' => 'Electrical Checks', 'url' => '/services#electrical-checks'],
                ['label' => 'Water & Damp Checks', 'url' => '/services#water-damp-checks'],
                ['label' => 'Repairs', 'url' => '/services#repairs'],
            ];
        @endphp

        <div class="glass-panel rounded-2xl border border-slate-200/90 dark:border-white/10 overflow-hidden shadow-xs" x-data="{ activeTab: 'header' }">
            <!-- Tabs Header -->
            <div class="flex items-center gap-1.5 p-2 bg-slate-100/90 dark:bg-obsidian-900/80 border-b border-slate-200 dark:border-white/10 overflow-x-auto select-none">
                <button type="button" @click="activeTab = 'header'" :class="activeTab === 'header' ? 'bg-white dark:bg-emerald-500/20 text-slate-900 dark:text-emerald-300 border-slate-200 dark:border-emerald-500/40 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border-transparent'" class="px-4 py-2 rounded-xl text-xs border transition-all flex items-center gap-2 cursor-pointer font-medium">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                    <span>Header (Logo)</span>
                </button>

                <button type="button" @click="activeTab = 'footer'" :class="activeTab === 'footer' ? 'bg-white dark:bg-emerald-500/20 text-slate-900 dark:text-emerald-300 border-slate-200 dark:border-emerald-500/40 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border-transparent'" class="px-4 py-2 rounded-xl text-xs border transition-all flex items-center gap-2 cursor-pointer font-medium">
                    <svg class="w-4 h-4 text-cyan-600 dark:text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    <span>Footer (Logo, Services, Contact & Copyright)</span>
                </button>
            </div>

            <div class="p-6">
                <!-- Tab 1: Header (Logo Only) -->
                <div x-show="activeTab === 'header'" class="space-y-5">
                    <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-emerald-800 dark:text-emerald-300 text-xs flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>The website header is streamlined strictly for brand identity (logo). Navigation links are managed cleanly in the frontend layout.</span>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Header Logo URL</label>
                        <div class="flex items-center gap-3">
                            <input type="text" id="header-logo-input" name="sections[header][background_image]" value="{{ old('sections.header.background_image', $headerSec?->metadata['logo_url'] ?? ($headerSec?->background_image ?? '/logo.png')) }}" placeholder="/logo.png" class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all">
                            <label class="px-3.5 py-2.5 rounded-xl bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200 dark:hover:bg-white/[0.1] border border-slate-200 dark:border-white/10 text-slate-700 dark:text-slate-200 text-xs font-semibold cursor-pointer transition-all flex items-center gap-1.5 flex-shrink-0">
                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                <span>Upload Logo</span>
                                <input type="file" accept="image/*" class="hidden" onchange="uploadSectionImage(event, 'header-logo-input')">
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Footer -->
                <div x-show="activeTab === 'footer'" class="space-y-6">
                    <!-- Footer Logo -->
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Footer Logo URL</label>
                        <div class="flex items-center gap-3">
                            <input type="text" id="footer-logo-input" name="sections[footer][background_image]" value="{{ old('sections.footer.background_image', $footerSec?->metadata['footer_logo'] ?? ($footerSec?->background_image ?? '/assets/logo-white.svg')) }}" placeholder="/assets/logo-white.svg" class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all">
                            <label class="px-3.5 py-2.5 rounded-xl bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200 dark:hover:bg-white/[0.1] border border-slate-200 dark:border-white/10 text-slate-700 dark:text-slate-200 text-xs font-semibold cursor-pointer transition-all flex items-center gap-1.5 flex-shrink-0">
                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                <span>Upload Logo</span>
                                <input type="file" accept="image/*" class="hidden" onchange="uploadSectionImage(event, 'footer-logo-input')">
                            </label>
                        </div>
                    </div>

                    <!-- Short Description & Copyright -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Short Description</label>
                            <textarea rows="3" name="sections[footer][description]" placeholder="Short description of MCS Network for footer..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all leading-relaxed">{{ old('sections.footer.description', $footerSec?->description ?? 'Certified mobile motorhome and caravan servicing with full video walk-throughs and digital reports — launching across Scotland, coming soon UK-wide.') }}</textarea>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Copyright Text</label>
                            <input type="text" name="sections[footer][subtitle]" value="{{ old('sections.footer.subtitle', $footerSec?->subtitle ?? '© 2026 MCS Network. All rights reserved.') }}" placeholder="© 2026 MCS Network. All rights reserved." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all font-medium">
                        </div>
                    </div>

                    <!-- Footer Contact Details -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-200 dark:border-white/10 space-y-4">
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                            <span>Footer Contact Details (Column 4)</span>
                        </h4>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div class="space-y-1">
                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Telephone</label>
                                <input type="text" name="sections[footer][phone]" value="{{ old('sections.footer.phone', $footerSec?->metadata['phone'] ?? '0330 127 6009') }}" placeholder="0330 127 6009" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs">
                            </div>
                            <div class="space-y-1">
                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Email Address</label>
                                <input type="text" name="sections[footer][email]" value="{{ old('sections.footer.email', $footerSec?->metadata['email'] ?? 'info@mcsnetwork.co.uk') }}" placeholder="info@mcsnetwork.co.uk" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs">
                            </div>
                            <div class="space-y-1">
                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Coverage Note</label>
                                <input type="text" name="sections[footer][coverage]" value="{{ old('sections.footer.coverage', $footerSec?->metadata['coverage'] ?? 'Launching across Scotland, coming soon UK-wide') }}" placeholder="Launching across Scotland, coming soon UK-wide" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs">
                            </div>
                            <div class="space-y-1 md:col-span-3">
                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Postal Address (One line per row)</label>
                                @php
                                    $currentAddress = $footerSec?->metadata['address'] ?? "Rogart Street Campus\n4 Rogart Street\nGlasgow\nG40 2AA";
                                    if (is_array($currentAddress)) {
                                        $currentAddress = implode("\n", $currentAddress);
                                    }
                                @endphp
                                <textarea name="sections[footer][address]" rows="4" placeholder="Rogart Street Campus&#10;4 Rogart Street&#10;Glasgow&#10;G40 2AA" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs leading-relaxed font-mono">{{ old('sections.footer.address', $currentAddress) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Services Column Links Manager -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-200 dark:border-white/10 space-y-3" x-data="{
                        links: {{ json_encode($footerServices) }},
                        addLink() {
                            this.links.push({ label: '', url: '/services' });
                        },
                        removeLink(idx) {
                            this.links.splice(idx, 1);
                        }
                    }">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-cyan-600 dark:text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                                <span>Footer Services Links (Column 2)</span>
                            </h4>
                            <button type="button" @click="addLink()" class="px-2.5 py-1 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-[11px] font-bold transition-all flex items-center gap-1 cursor-pointer">
                                <span>+ Add Service Link</span>
                            </button>
                        </div>

                        <div class="space-y-2">
                            <template x-for="(link, idx) in links" :key="idx">
                                <div class="flex items-center gap-2 p-2 rounded-xl bg-white dark:bg-obsidian-950 border border-slate-200 dark:border-white/10">
                                    <input type="text" :name="'sections[footer][items][' + idx + '][label]'" x-model="link.label" placeholder="Service Label (e.g. Gas Safety Checks)" class="flex-1 px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs font-medium text-slate-900 dark:text-white">
                                    <input type="text" :name="'sections[footer][items][' + idx + '][url]'" x-model="link.url" placeholder="URL / Anchor (e.g. /services#gas)" class="w-1/3 px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs font-mono text-slate-900 dark:text-white">
                                    <button type="button" @click="removeLink(idx)" class="p-1.5 text-rose-500 hover:text-rose-700" title="Delete">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Dynamic Legal Pages (Terms & Services, Privacy Policy) Preview in Footer -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-200 dark:border-white/10 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                                <span>Footer Dynamic Legal Links (Bottom Bar)</span>
                            </span>
                            <a href="{{ route('admin.content.index') }}" class="text-[11px] text-emerald-600 dark:text-emerald-400 hover:underline font-semibold">+ Add/Manage Dynamic Pages</a>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">All dynamic pages with "Show in Website Footer" enabled are automatically served in the footer API:</p>
                        
                        <div class="flex flex-wrap gap-2 pt-1">
                            @forelse($dynamicFooterPages as $dp)
                            <span class="px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-xs font-medium text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>{{ $dp->name }}</span>
                                <span class="text-[10px] text-slate-400 font-mono">(/{{ $dp->slug }})</span>
                            </span>
                            @empty
                            <span class="text-xs text-slate-400 italic">No dynamic pages marked for footer.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Action Footer -->
            <div class="p-4 bg-slate-50 dark:bg-obsidian-900/90 border-t border-slate-200 dark:border-white/10 flex items-center justify-between">
                <span class="text-xs text-slate-500 dark:text-slate-400">Edits update `/api/content/global` immediately.</span>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/20 transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    <span>Save Global Layout</span>
                </button>
            </div>
        </div>

        @else
        <!-- ============================================================== -->
        <!-- C. SYSTEM PAGES (Home, About, Services, Contact, Engineer)     -->
        <!-- ============================================================== -->
        <div class="glass-panel rounded-2xl border border-slate-200/90 dark:border-white/10 overflow-hidden shadow-xs" x-data="{ activeTab: '{{ $page->sections->first()?->section_key ?? 'seo' }}' }">
            
            <!-- Section Tabs Header -->
            <div class="flex items-center gap-1.5 p-2 bg-slate-100/90 dark:bg-obsidian-900/80 border-b border-slate-200 dark:border-white/10 overflow-x-auto select-none">
                @foreach($page->sections as $sec)
                @if($sec->section_key === 'form_config') @continue @endif
                <button type="button" 
                        @click="activeTab = '{{ $sec->section_key }}'"
                        :class="activeTab === '{{ $sec->section_key }}' ? 'bg-white dark:bg-emerald-500/20 text-slate-900 dark:text-emerald-300 border-slate-200 dark:border-emerald-500/40 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border-transparent'"
                        class="px-4 py-2 rounded-xl text-xs border transition-all whitespace-nowrap flex items-center gap-2 cursor-pointer font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 dark:bg-emerald-400"></span>
                    <span>{{ ucwords(str_replace('_', ' ', $sec->section_key)) }}</span>
                    @if(in_array($sec->section_key, ['why_choose', 'training_cta']))
                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">Shared</span>
                    @endif
                </button>
                @endforeach

                <button type="button" 
                        @click="activeTab = 'seo'"
                        :class="activeTab === 'seo' ? 'bg-white dark:bg-emerald-500/20 text-slate-900 dark:text-emerald-300 border-slate-200 dark:border-emerald-500/40 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border-transparent'"
                        class="px-4 py-2 rounded-xl text-xs border transition-all whitespace-nowrap flex items-center gap-2 cursor-pointer font-medium">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <span>SEO & Meta Details</span>
                </button>
            </div>

            <!-- Tab Panels -->
            <div class="p-6">
                @foreach($page->sections as $sec)
                @if($sec->section_key === 'form_config') @continue @endif
                <div x-show="activeTab === '{{ $sec->section_key }}'" class="space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-200 dark:border-white/5 gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                    <span>Section: {{ ucwords(str_replace('_', ' ', $sec->section_key)) }}</span>
                                    <span class="font-mono text-[10px] text-slate-400">({{ $sec->section_key }})</span>
                                </h3>
                                @if(in_array($sec->section_key, ['why_choose', 'training_cta']))
                                <span class="px-2.5 py-0.5 rounded-full bg-blue-500/10 text-blue-600 dark:text-blue-400 text-[10px] font-bold border border-blue-500/20 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                    <span>Shared Global Section (Auto-Synced Across Pages)</span>
                                </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Customize headlines, descriptions, CTAs, background media, and items for this section.</p>
                        </div>
                    </div>

                    @if(in_array($sec->section_key, ['why_choose', 'training_cta']))
                    <div class="p-3.5 rounded-xl bg-blue-50/80 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/30 text-blue-900 dark:text-blue-200 text-xs flex items-center gap-3">
                        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <div class="leading-relaxed">
                            <span class="font-bold">Global Shared Component:</span> This section is shared across multiple pages (<strong>Homepage</strong>, <strong>About Us</strong>, and <strong>Services</strong>). Changing and saving any field here will automatically reflect across all of these pages in real time!
                        </div>
                    </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        {{-- 1. HOME HERO --}}
                        @if($page->slug === 'home' && $sec->section_key === 'hero')
                            <!-- Headline / Title -->
                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 flex items-center justify-between">
                                    <span>Headline / Title</span>
                                    <span class="text-[10px] text-slate-400">Main hero title</span>
                                </label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="MOBILE MOTORHOME & CARAVAN SERVICING" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white placeholder-slate-400 text-xs focus:border-emerald-500 transition-all font-medium">
                            </div>

                            <!-- Highlight Text -->
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 flex items-center justify-between">
                                    <span>Highlight Text (Green Highlight)</span>
                                    <span class="text-[10px] text-emerald-600 dark:text-emerald-400">Highlighted in green</span>
                                </label>
                                <input type="text" name="sections[{{ $sec->section_key }}][highlight_text]" value="{{ old('sections.'.$sec->section_key.'.highlight_text', $sec->highlight_text) }}" placeholder="MOTORHOME & CARAVAN SERVICING" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-emerald-700 dark:text-emerald-300 placeholder-slate-400 text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <!-- Subtitle / Eyebrow Tag -->
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 flex items-center justify-between">
                                    <span>Eyebrow Tag / Subtitle</span>
                                    <span class="text-[10px] text-slate-400">Above or below title</span>
                                </label>
                                <input type="text" name="sections[{{ $sec->section_key }}][subtitle]" value="{{ old('sections.'.$sec->section_key.'.subtitle', $sec->subtitle) }}" placeholder="Launching across Scotland, coming soon UK-wide." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white placeholder-slate-400 text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <!-- Description Body -->
                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 flex items-center justify-between">
                                    <span>Description / Paragraph Copy</span>
                                    <span class="text-[10px] text-slate-400">Hero introductory text</span>
                                </label>
                                <textarea rows="3" name="sections[{{ $sec->section_key }}][description]" placeholder="Enter descriptive text..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white placeholder-slate-400 text-xs focus:border-emerald-500 transition-all leading-relaxed">{{ old('sections.'.$sec->section_key.'.description', $sec->description) }}</textarea>
                            </div>

                            <!-- Button 1 (Primary CTA) -->
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Primary Button Label (`buttonText`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][button_text]" value="{{ old('sections.'.$sec->section_key.'.button_text', $sec->button_text) }}" placeholder="Book a Service" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Primary Button Link (`buttonHref`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][button_url]" value="{{ old('sections.'.$sec->section_key.'.button_url', $sec->button_url) }}" placeholder="/booking" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all font-mono">
                            </div>

                            <!-- Button 2 (Secondary CTA) -->
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Secondary Button Label (`secondaryButtonText`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][secondary_button_text]" value="{{ old('sections.'.$sec->section_key.'.secondary_button_text', $sec->secondary_button_text) }}" placeholder="Find an Engineer" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Secondary Button Link (`secondaryButtonHref`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][secondary_button_url]" value="{{ old('sections.'.$sec->section_key.'.secondary_button_url', $sec->secondary_button_url) }}" placeholder="/services" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all font-mono">
                            </div>

                            <!-- Background Image (Desktop) -->
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 flex items-center justify-between">
                                    <span>Desktop Background Image URL</span>
                                </label>
                                <div class="flex items-center gap-2">
                                    <input type="text" id="img-{{ $sec->section_key }}" name="sections[{{ $sec->section_key }}][background_image]" value="{{ old('sections.'.$sec->section_key.'.background_image', $sec->background_image) }}" placeholder="/images/home-hero-bg.png" class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all">
                                    <label class="px-3 py-2.5 rounded-xl bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200 dark:hover:bg-white/[0.1] border border-slate-200 dark:border-white/10 text-slate-700 dark:text-slate-200 text-xs font-semibold cursor-pointer transition-all flex items-center gap-1 flex-shrink-0">
                                        <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                        <span>Upload</span>
                                        <input type="file" accept="image/*" class="hidden" onchange="uploadSectionImage(event, 'img-{{ $sec->section_key }}')">
                                    </label>
                                </div>
                            </div>

                            <!-- Mobile Background Image -->
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 flex items-center justify-between">
                                    <span>Mobile Background Image URL</span>
                                </label>
                                <div class="flex items-center gap-2">
                                    <input type="text" id="mimg-{{ $sec->section_key }}" name="sections[{{ $sec->section_key }}][mobile_background_image]" value="{{ old('sections.'.$sec->section_key.'.mobile_background_image', $sec->mobile_background_image) }}" placeholder="/images/hero-motorhome-mobile.png" class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all">
                                    <label class="px-3 py-2.5 rounded-xl bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200 dark:hover:bg-white/[0.1] border border-slate-200 dark:border-white/10 text-slate-700 dark:text-slate-200 text-xs font-semibold cursor-pointer transition-all flex items-center gap-1 flex-shrink-0">
                                        <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                        <span>Upload</span>
                                        <input type="file" accept="image/*" class="hidden" onchange="uploadSectionImage(event, 'mimg-{{ $sec->section_key }}')">
                                    </label>
                                </div>
                            </div>

                        {{-- 2. STANDARD HERO HEADERS (About, Services, Contact) --}}
                        @elseif($sec->section_key === 'hero' && in_array($page->slug, ['about', 'services', 'contact']))
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Eyebrow Tag / Pill Badge (`tag`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][subtitle]" value="{{ old('sections.'.$sec->section_key.'.subtitle', $sec->subtitle) }}" placeholder="e.g. ABOUT US" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Headline / Title (`title`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="e.g. Built by Engineers, for Owners Who Travel" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Header Description Copy (`description`)</label>
                                <textarea rows="3" name="sections[{{ $sec->section_key }}][description]" placeholder="Enter header introductory text..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all leading-relaxed">{{ old('sections.'.$sec->section_key.'.description', $sec->description) }}</textarea>
                            </div>

                        {{-- 3. ENGINEER TRAINING HERO --}}
                        @elseif($sec->section_key === 'hero' && $page->slug === 'engineer-training')
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Eyebrow Tag (`tag`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][subtitle]" value="{{ old('sections.'.$sec->section_key.'.subtitle', $sec->subtitle) }}" placeholder="JOIN MCS NETWORK" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Headline / Title</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="Train to Become a MCS Network Engineer" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Description Copy</label>
                                <textarea rows="3" name="sections[{{ $sec->section_key }}][description]" placeholder="Start your own mobile business..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all leading-relaxed">{{ old('sections.'.$sec->section_key.'.description', $sec->description) }}</textarea>
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Button Label (`buttonText`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][button_text]" value="{{ old('sections.'.$sec->section_key.'.button_text', $sec->button_text) }}" placeholder="Apply Now" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Button Link (`buttonHref`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][button_url]" value="{{ old('sections.'.$sec->section_key.'.button_url', $sec->button_url) }}" placeholder="/engineer-application" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Side Photo URL (`imageSrc`)</label>
                                <div class="flex items-center gap-2">
                                    <input type="text" id="img-{{ $sec->section_key }}" name="sections[{{ $sec->section_key }}][background_image]" value="{{ old('sections.'.$sec->section_key.'.background_image', $sec->background_image) }}" placeholder="/images/engineer-training-hero.png" class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all">
                                    <label class="px-3 py-2.5 rounded-xl bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200 border border-slate-200 dark:border-white/10 text-slate-700 dark:text-slate-200 text-xs font-semibold cursor-pointer transition-all flex items-center gap-1 flex-shrink-0">
                                        <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                        <span>Upload</span>
                                        <input type="file" accept="image/*" class="hidden" onchange="uploadSectionImage(event, 'img-{{ $sec->section_key }}')">
                                    </label>
                                </div>
                            </div>

                        {{-- 4. WHY CHOOSE (Shared) --}}
                        @elseif($sec->section_key === 'why_choose')
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Eyebrow Tag (`tag`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][subtitle]" value="{{ old('sections.'.$sec->section_key.'.subtitle', $sec->subtitle) }}" placeholder="WHY CHOOSE MCS NETWORK?" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Headline / Title</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="EXPERTS YOU CAN TRUST" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">CTA Button Text (`buttonText`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][button_text]" value="{{ old('sections.'.$sec->section_key.'.button_text', $sec->button_text) }}" placeholder="ABOUT US" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">CTA Button Link (`buttonHref`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][button_url]" value="{{ old('sections.'.$sec->section_key.'.button_url', $sec->button_url) }}" placeholder="/about-us" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Van Side Image URL (`imageSrc`)</label>
                                <div class="flex items-center gap-2">
                                    <input type="text" id="img-{{ $sec->section_key }}" name="sections[{{ $sec->section_key }}][background_image]" value="{{ old('sections.'.$sec->section_key.'.background_image', $sec->background_image) }}" placeholder="/images/mcs-van.png" class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all">
                                    <label class="px-3 py-2.5 rounded-xl bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200 border border-slate-200 dark:border-white/10 text-slate-700 dark:text-slate-200 text-xs font-semibold cursor-pointer transition-all flex items-center gap-1 flex-shrink-0">
                                        <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                        <span>Upload</span>
                                        <input type="file" accept="image/*" class="hidden" onchange="uploadSectionImage(event, 'img-{{ $sec->section_key }}')">
                                    </label>
                                </div>
                            </div>

                            <!-- Dedicated Why Choose Benefits Checklist Manager -->
                            @php
                                $existingBenefits = [];
                                if (is_array($sec->items)) {
                                    foreach ($sec->items as $bItem) {
                                        if (is_string($bItem) && trim($bItem) !== '') {
                                            $existingBenefits[] = $bItem;
                                        } elseif (is_array($bItem) && !empty($bItem['title'])) {
                                            $existingBenefits[] = $bItem['title'];
                                        }
                                    }
                                }
                                if (empty($existingBenefits)) {
                                    $existingBenefits = [
                                        'Network of fully trained and insured engineers',
                                        'High quality workmanship and attention to detail',
                                        'Transparent pricing with no hidden costs',
                                        'Convenient service at your location',
                                        'Support local businesses and independent engineers',
                                    ];
                                }
                            @endphp
                            <div class="space-y-3 md:col-span-2 pt-4 border-t border-slate-200 dark:border-white/5" x-data="{
                                benefits: {{ json_encode($existingBenefits) }},
                                addBenefit() { this.benefits.push(''); },
                                removeBenefit(index) { this.benefits.splice(index, 1); },
                                moveUp(index) {
                                    if (index > 0) {
                                        const temp = this.benefits[index];
                                        this.benefits[index] = this.benefits[index - 1];
                                        this.benefits[index - 1] = temp;
                                    }
                                },
                                moveDown(index) {
                                    if (index < this.benefits.length - 1) {
                                        const temp = this.benefits[index];
                                        this.benefits[index] = this.benefits[index + 1];
                                        this.benefits[index + 1] = temp;
                                    }
                                }
                            }">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            <span>Why Choose Checklist Benefits (<span x-text="benefits.length"></span>)</span>
                                        </label>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block pt-0.5">These bullet points render with green checks beside the van image on the frontend.</span>
                                    </div>
                                    <button type="button" @click="addBenefit()" class="px-3.5 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                                        <span>Add Benefit</span>
                                    </button>
                                </div>

                                <div class="space-y-2 pt-1">
                                    <template x-for="(benefit, index) in benefits" :key="index">
                                        <div class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 shadow-2xs">
                                            <span class="w-6 h-6 rounded-lg bg-emerald-100 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 text-xs font-mono font-bold flex items-center justify-center flex-shrink-0" x-text="index + 1"></span>
                                            <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + index + ']'" x-model="benefits[index]" placeholder="e.g. Transparent pricing with no hidden costs" class="flex-1 px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all font-medium">
                                            <button type="button" @click="moveUp(index)" :disabled="index === 0" class="p-1 text-slate-400 hover:text-slate-600 dark:hover:text-white disabled:opacity-25" title="Move Up">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
                                            </button>
                                            <button type="button" @click="moveDown(index)" :disabled="index === benefits.length - 1" class="p-1 text-slate-400 hover:text-slate-600 dark:hover:text-white disabled:opacity-25" title="Move Down">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                            </button>
                                            <button type="button" @click="removeBenefit(index)" class="p-1 text-rose-500 hover:text-rose-700" title="Delete Benefit">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>

                        {{-- 5. TRAINING CTA BANNER (Shared) --}}
                        @elseif($sec->section_key === 'training_cta')
                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Banner Headline / Title</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="TRAIN TO BECOME A MCS NETWORK ENGINEER" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Highlight Phrase (`highlight`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][highlight_text]" value="{{ old('sections.'.$sec->section_key.'.highlight_text', $sec->highlight_text) }}" placeholder="MCS NETWORK ENGINEER" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-emerald-700 dark:text-emerald-300 text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Side Photo Image URL (`imageSrc`)</label>
                                <div class="flex items-center gap-2">
                                    <input type="text" id="img-{{ $sec->section_key }}" name="sections[{{ $sec->section_key }}][background_image]" value="{{ old('sections.'.$sec->section_key.'.background_image', $sec->background_image) }}" placeholder="/images/engineer-training-panel.png" class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all">
                                    <label class="px-3 py-2.5 rounded-xl bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200 border border-slate-200 dark:border-white/10 text-slate-700 dark:text-slate-200 text-xs font-semibold cursor-pointer transition-all flex items-center gap-1 flex-shrink-0">
                                        <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                        <span>Upload</span>
                                        <input type="file" accept="image/*" class="hidden" onchange="uploadSectionImage(event, 'img-{{ $sec->section_key }}')">
                                    </label>
                                </div>
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Description Copy</label>
                                <textarea rows="3" name="sections[{{ $sec->section_key }}][description]" placeholder="Start your own mobile business..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all leading-relaxed">{{ old('sections.'.$sec->section_key.'.description', $sec->description) }}</textarea>
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Button Label (`buttonText`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][button_text]" value="{{ old('sections.'.$sec->section_key.'.button_text', $sec->button_text) }}" placeholder="FIND OUT MORE" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Button Link (`buttonHref`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][button_url]" value="{{ old('sections.'.$sec->section_key.'.button_url', $sec->button_url) }}" placeholder="/engineer-training" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all">
                            </div>

                        {{-- 6. FEATURES STRIP (Home) --}}
                        @elseif($sec->section_key === 'features_strip')
                            @php
                                $featuresItems = $sec->items ?? [
                                    ['id' => 'qualified-engineers', 'title' => 'QUALIFIED ENGINEERS', 'description' => 'Fully trained and certified professionals.', 'iconSrc' => '/assets/qualified-engineers.svg', 'iconAlt' => 'Qualified Engineers Shield Icon'],
                                    ['id' => 'scotland-coverage', 'title' => 'LAUNCHING IN SCOTLAND', 'description' => 'Mobile engineers across Scotland, expanding UK-wide soon.', 'iconSrc' => '/assets/nationwide-coverage.svg', 'iconAlt' => 'Scotland Coverage Map Check Icon'],
                                    ['id' => 'quality-assured', 'title' => 'QUALITY ASSURED', 'description' => 'High standard you can rely on.', 'iconSrc' => '/assets/quality-assured.svg', 'iconAlt' => 'Quality Assured Thumbs Up Icon'],
                                    ['id' => 'convenient-service', 'title' => 'CONVENIENT SERVICE', 'description' => 'At your location when it suits you.', 'iconSrc' => '/assets/convenient-service.svg', 'iconAlt' => 'Convenient Service Clock Icon'],
                                ];
                            @endphp
                            <div class="space-y-4 md:col-span-2" x-data="{
                                items: {{ json_encode($featuresItems) }},
                                addItem() {
                                    this.items.push({ id: 'feature-' + (this.items.length + 1), title: '', description: '', iconSrc: '/assets/qualified-engineers.svg', iconAlt: '' });
                                },
                                removeItem(idx) { this.items.splice(idx, 1); }
                            }">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                            <span>Feature Strip Trust Cards (<span x-text="items.length"></span>)</span>
                                        </label>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block pt-0.5">The 4 high-impact trust items rendered directly below the hero banner.</span>
                                    </div>
                                    <button type="button" @click="addItem()" class="px-3.5 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs">
                                        <span>+ Add Card</span>
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <template x-for="(item, idx) in items" :key="idx">
                                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 space-y-2.5 relative">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 font-bold" x-text="'Card #' + (idx + 1)"></span>
                                                <button type="button" @click="removeItem(idx)" class="text-rose-500 hover:text-rose-700 text-xs" title="Remove Card">&times; Remove</button>
                                            </div>
                                            <input type="hidden" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][id]'" :value="item.id || ('feature-' + (idx + 1))">
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Card Title</label>
                                                <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][title]'" x-model="item.title" placeholder="QUALIFIED ENGINEERS" class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs font-medium text-slate-900 dark:text-white">
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Description</label>
                                                <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][description]'" x-model="item.description" placeholder="Fully trained and certified professionals." class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs text-slate-900 dark:text-white">
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Icon SVG URL (`iconSrc`)</label>
                                                <div class="flex items-center gap-2">
                                                    <input type="text" :id="'feat-icon-' + idx" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][iconSrc]'" x-model="item.iconSrc" placeholder="/assets/qualified-engineers.svg" class="flex-1 px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs font-mono text-slate-900 dark:text-white">
                                                    <label class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200 border border-slate-200 dark:border-white/10 text-xs cursor-pointer">
                                                        <span>Upload</span>
                                                        <input type="file" accept="image/*" class="hidden" @change="uploadSectionImage($event, 'feat-icon-' + idx)">
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                        {{-- 7. SERVICES SHOWCASE (Home) --}}
                        @elseif($sec->section_key === 'services' && $page->slug === 'home')
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Eyebrow Tag (`tag`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][subtitle]" value="{{ old('sections.'.$sec->section_key.'.subtitle', $sec->subtitle) }}" placeholder="OUR SERVICES" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Section Title</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="COMPLETE CARE FOR YOUR LEISURE VEHICLE" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Section Subtitle / Description</label>
                                <textarea rows="2" name="sections[{{ $sec->section_key }}][description]" placeholder="From full annual habitation inspections to urgent gas appliance testing..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all leading-relaxed">{{ old('sections.'.$sec->section_key.'.description', $sec->description) }}</textarea>
                            </div>

                            <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 md:col-span-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-amber-900 dark:text-amber-200">
                                <div>
                                    <span class="font-bold">Live Synchronized Services Catalog:</span> The service cards shown in the homepage carousel are loaded dynamically from the central Services Catalog. Pricing, images, and descriptions are updated in real time.
                                </div>
                                <a href="{{ route('admin.services') }}" class="px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-obsidian-950 font-bold whitespace-nowrap transition-all flex-shrink-0">
                                    Manage Services &rarr;
                                </a>
                            </div>

                        {{-- 8. OUR STORY (About) --}}
                        @elseif($sec->section_key === 'story')
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Headline / Title</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="Our Story" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Team Photo URL (`imageSrc`)</label>
                                <div class="flex items-center gap-2">
                                    <input type="text" id="img-{{ $sec->section_key }}" name="sections[{{ $sec->section_key }}][background_image]" value="{{ old('sections.'.$sec->section_key.'.background_image', $sec->background_image) }}" placeholder="/images/about-team.png" class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all">
                                    <label class="px-3 py-2.5 rounded-xl bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200 border border-slate-200 dark:border-white/10 text-slate-700 dark:text-slate-200 text-xs font-semibold cursor-pointer transition-all flex items-center gap-1 flex-shrink-0">
                                        <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                        <span>Upload</span>
                                        <input type="file" accept="image/*" class="hidden" onchange="uploadSectionImage(event, 'img-{{ $sec->section_key }}')">
                                    </label>
                                </div>
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Team Photo Alt Text (`imageAlt`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][image_alt]" value="{{ old('sections.'.$sec->section_key.'.image_alt', $sec->metadata['imageAlt'] ?? 'MCS Network engineer team in front of motorhome') }}" placeholder="MCS Network engineer team in front of motorhome" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs">
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 flex items-center justify-between">
                                    <span>Story Narrative Paragraphs (`description` / `paragraphs`)</span>
                                    <span class="text-[10px] text-slate-400">Separate paragraphs with a blank line</span>
                                </label>
                                <textarea rows="6" name="sections[{{ $sec->section_key }}][description]" placeholder="Enter story paragraphs..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all leading-relaxed">{{ old('sections.'.$sec->section_key.'.description', $sec->description) }}</textarea>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Tip: Each double line break in the textarea above creates a separate story paragraph in the API `paragraphs` array.</p>
                            </div>

                        {{-- 9. STATS (About) --}}
                        @elseif($sec->section_key === 'stats')
                            @php
                                $statItems = $sec->items ?? [
                                    ['id' => 'jobs', 'value' => '500+', 'label' => 'Jobs Completed'],
                                    ['id' => 'rating', 'value' => '4.9★', 'label' => 'Average Rating'],
                                    ['id' => 'coverage', 'value' => 'UK-Wide', 'label' => 'Coverage'],
                                    ['id' => 'certified', 'value' => '100%', 'label' => 'Certified Engineers'],
                                ];
                            @endphp
                            <div class="space-y-4 md:col-span-2" x-data="{
                                stats: {{ json_encode($statItems) }},
                                addStat() { this.stats.push({ id: 'stat-' + (this.stats.length + 1), value: '', label: '' }); },
                                removeStat(idx) { this.stats.splice(idx, 1); }
                            }">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                                            <span>Statistical Metrics Strip (<span x-text="stats.length"></span>)</span>
                                        </label>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block pt-0.5">Key numerical milestones displayed in the mint-green stats strip.</span>
                                    </div>
                                    <button type="button" @click="addStat()" class="px-3.5 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-xs font-bold transition-all flex items-center gap-1 cursor-pointer shadow-2xs">
                                        <span>+ Add Stat</span>
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                                    <template x-for="(st, idx) in stats" :key="idx">
                                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 space-y-2 relative">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[10px] font-mono text-slate-400" x-text="st.id || ('#' + (idx + 1))"></span>
                                                <button type="button" @click="removeStat(idx)" class="text-rose-500 text-xs">&times;</button>
                                            </div>
                                            <input type="hidden" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][id]'" :value="st.id">
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Value (e.g. 500+)</label>
                                                <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][value]'" x-model="st.value" placeholder="500+" class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Label (e.g. Jobs)</label>
                                                <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][label]'" x-model="st.label" placeholder="Jobs Completed" class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs text-slate-900 dark:text-white">
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                        {{-- 10. WHAT WE STAND FOR (About Values) --}}
                        @elseif($sec->section_key === 'values')
                            @php
                                $brandValues = $sec->items ?? [
                                    ['id' => 'trained-insured', 'title' => 'Fully Trained & Insured', 'description' => 'Every engineer is vetted, trained, and covered by insurance before joining the network.'],
                                    ['id' => 'transparent-pricing', 'title' => 'Transparent Pricing', 'description' => 'No hidden costs — you see the price before you book, every time.'],
                                    ['id' => 'supporting-local', 'title' => 'Supporting Local Engineers', 'description' => 'We help independent engineers build their own mobile business, not replace them.'],
                                ];
                            @endphp
                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Section Headline (`title`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="What We Stand For" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-4 md:col-span-2 pt-2 border-t border-slate-200 dark:border-white/5" x-data="{
                                values: {{ json_encode($brandValues) }},
                                addValue() { this.values.push({ id: 'val-' + (this.values.length + 1), title: '', description: '' }); },
                                removeValue(idx) { this.values.splice(idx, 1); }
                            }">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                            <span>Brand Values Cards (<span x-text="values.length"></span>)</span>
                                        </label>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block pt-0.5">Core principles of MCS Network rendered with checkmarks.</span>
                                    </div>
                                    <button type="button" @click="addValue()" class="px-3.5 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-xs font-bold transition-all flex items-center gap-1 cursor-pointer shadow-2xs">
                                        <span>+ Add Value</span>
                                    </button>
                                </div>

                                <div class="space-y-3">
                                    <template x-for="(val, idx) in values" :key="idx">
                                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 space-y-2">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[10px] font-mono font-bold text-emerald-600 dark:text-emerald-400" x-text="'Value #' + (idx + 1)"></span>
                                                <button type="button" @click="removeValue(idx)" class="text-rose-500 text-xs">&times; Remove</button>
                                            </div>
                                            <input type="hidden" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][id]'" :value="val.id || ('val-' + (idx + 1))">
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Value Title</label>
                                                <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][title]'" x-model="val.title" placeholder="Fully Trained & Insured" class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs font-medium text-slate-900 dark:text-white">
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Description</label>
                                                <textarea rows="2" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][description]'" x-model="val.description" placeholder="Every engineer is vetted..." class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs text-slate-900 dark:text-white"></textarea>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                        {{-- 11. CONTACT DETAILS PANEL (Contact) --}}
                        @elseif($sec->section_key === 'contact_details')
                            @php
                                $contactItems = $sec->items ?? [
                                    ['id' => 'phone', 'label' => 'PHONE', 'value' => '0330 127 6009', 'href' => 'tel:03301276009', 'iconSrc' => '/assets/icons/contact-phone.svg', 'iconAlt' => 'Phone Icon'],
                                    ['id' => 'email', 'label' => 'EMAIL', 'value' => 'info@mcsnetwork.co.uk', 'href' => 'mailto:info@mcsnetwork.co.uk', 'iconSrc' => '/assets/icons/contact-mail.svg', 'iconAlt' => 'Email Icon'],
                                    ['id' => 'coverage', 'label' => 'COVERAGE', 'value' => 'Launching across Scotland, coming soon UK-wide', 'iconSrc' => '/assets/icons/contact-coverage.svg', 'iconAlt' => 'Coverage Map Pin Icon'],
                                    ['id' => 'hours', 'label' => 'HOURS', 'value' => 'Mon–Sat, 8am–6pm', 'iconSrc' => '/assets/icons/contact-hours.svg', 'iconAlt' => 'Opening Hours Clock Icon'],
                                ];
                            @endphp
                            <div class="space-y-4 md:col-span-2" x-data="{
                                items: {{ json_encode($contactItems) }},
                                addItem() { this.items.push({ id: 'item-' + (this.items.length + 1), label: '', value: '', href: '', iconSrc: '/assets/icons/contact-phone.svg', iconAlt: '' }); },
                                removeItem(idx) { this.items.splice(idx, 1); }
                            }">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                            <span>Contact Info Panel Rows (<span x-text="items.length"></span>)</span>
                                        </label>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block pt-0.5">Telephone, email, coverage area, and operating hours.</span>
                                    </div>
                                    <button type="button" @click="addItem()" class="px-3.5 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs">
                                        <span>+ Add Row</span>
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <template x-for="(item, idx) in items" :key="idx">
                                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 space-y-2">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[10px] font-mono font-bold text-emerald-600" x-text="item.id || ('Row #' + (idx + 1))"></span>
                                                <button type="button" @click="removeItem(idx)" class="text-rose-500 text-xs">&times; Remove</button>
                                            </div>
                                            <input type="hidden" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][id]'" :value="item.id">
                                            <div class="grid grid-cols-2 gap-2">
                                                <div class="space-y-1">
                                                    <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Label (e.g. PHONE)</label>
                                                    <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][label]'" x-model="item.label" placeholder="PHONE" class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs font-bold uppercase text-slate-900 dark:text-white">
                                                </div>
                                                <div class="space-y-1">
                                                    <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Display Value</label>
                                                    <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][value]'" x-model="item.value" placeholder="0330 127 6009" class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs font-medium text-slate-900 dark:text-white">
                                                </div>
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Hyperlink (e.g. tel:03301276009)</label>
                                                <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][href]'" x-model="item.href" placeholder="tel:03301276009" class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs font-mono text-slate-900 dark:text-white">
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        {{-- 12. ENGINEER CHECKLIST (Engineer Application - Left Column) --}}
                        @elseif($sec->section_key === 'checklist')
                            @php
                                $checklistBullets = [];
                                if (is_array($sec->items)) {
                                    foreach ($sec->items as $cItem) {
                                        if (is_string($cItem) && trim($cItem) !== '') {
                                            $checklistBullets[] = $cItem;
                                        } elseif (is_array($cItem) && !empty($cItem['title'])) {
                                            $checklistBullets[] = $cItem['title'];
                                        }
                                    }
                                }
                                if (empty($checklistBullets)) {
                                    $checklistBullets = [
                                        'Flexible, self-employed working — you choose your own diary',
                                        'Work from wherever you\'re based — no fixed office required',
                                        'One shared service catalogue — every engineer works the same jobs',
                                        'A simple first step — send your details and we\'ll take it from there',
                                    ];
                                }
                            @endphp
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Category Tag (`tag`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][subtitle]" value="{{ old('sections.'.$sec->section_key.'.subtitle', $sec->subtitle) }}" placeholder="JOIN OUR NETWORK" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Headline / Title</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="Become a Certified MCS Network Engineer" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Description Copy</label>
                                <textarea rows="3" name="sections[{{ $sec->section_key }}][description]" placeholder="We're always looking for qualified..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all leading-relaxed">{{ old('sections.'.$sec->section_key.'.description', $sec->description) }}</textarea>
                            </div>

                            <!-- Engineer Checklist Bullets Manager -->
                            <div class="space-y-3 md:col-span-2 pt-2 border-t border-slate-200 dark:border-white/5" x-data="{
                                bullets: {{ json_encode($checklistBullets) }},
                                addBullet() { this.bullets.push(''); },
                                removeBullet(index) { this.bullets.splice(index, 1); }
                            }">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            <span>Checklist Bullets (<span x-text="bullets.length"></span>)</span>
                                        </label>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block pt-0.5">Key advantages displayed on the left column of the application page.</span>
                                    </div>
                                    <button type="button" @click="addBullet()" class="px-3.5 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-xs font-bold transition-all flex items-center gap-1 cursor-pointer shadow-2xs">
                                        <span>+ Add Bullet</span>
                                    </button>
                                </div>

                                <div class="space-y-2 pt-1">
                                    <template x-for="(bullet, index) in bullets" :key="index">
                                        <div class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 shadow-2xs">
                                            <span class="w-6 h-6 rounded-lg bg-emerald-100 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 text-xs font-mono font-bold flex items-center justify-center flex-shrink-0" x-text="index + 1"></span>
                                            <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + index + '][title]'" x-model="bullets[index]" placeholder="e.g. Flexible, self-employed working..." class="flex-1 px-3 py-1.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium">
                                            <button type="button" @click="removeBullet(index)" class="p-1 text-rose-500 hover:text-rose-700" title="Delete">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>

                        {{-- 14. APPLICATION FORM (Engineer Application - Right Column) --}}
                        @elseif($sec->section_key === 'application_form')
                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Category Tag (`tag`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][subtitle]" value="{{ old('sections.'.$sec->section_key.'.subtitle', $sec->subtitle) }}" placeholder="ENGINEER APPLICATION" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Form Card Title</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="Apply to Join MCS Network" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Submit Button Label (`buttonText`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][button_text]" value="{{ old('sections.'.$sec->section_key.'.button_text', $sec->button_text) }}" placeholder="Submit Application" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Helper Copy (`description`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][description]" value="{{ old('sections.'.$sec->section_key.'.description', $sec->description) }}" placeholder="Share your details below..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <!-- Standardized Form Notice (matching contact form) -->
                            <div class="md:col-span-2 p-3.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 flex items-start gap-3">
                                <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center flex-shrink-0 mt-0.5 border border-emerald-200/60 dark:border-emerald-500/30">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </div>
                                <div class="text-xs text-slate-600 dark:text-slate-400">
                                    <p class="font-semibold text-slate-800 dark:text-slate-200">Standardized Application Fields</p>
                                    <p class="text-[11px] mt-0.5 leading-relaxed">The application form fields (<span class="font-medium text-slate-700 dark:text-slate-300">Full name, Email address, Phone number, Postcode / Location</span>) are fixed to maintain full consistency with candidate screening and database onboarding pipelines.</p>
                                </div>
                            </div>

                        {{-- 15. TRAINING BENEFITS (Engineer Training) --}}
                        @elseif($sec->section_key === 'benefits' && $page->slug === 'engineer-training')
                            @php
                                $trainingBenefits = $sec->items ?? [
                                    ['id' => 'schedule', 'title' => 'Flexible Schedule', 'description' => 'Work the hours and days that suit you — you control your diary.', 'iconSrc' => '/assets/training/calendar.svg', 'iconAlt' => 'Flexible Schedule Calendar Icon'],
                                    ['id' => 'training', 'title' => 'Full Training Provided', 'description' => 'Hands-on habitation, gas, electrical and repair training — no prior experience needed.', 'iconSrc' => '/assets/training/medal.svg', 'iconAlt' => 'Full Training Provided Medal Icon'],
                                    ['id' => 'support', 'title' => 'Ongoing Support', 'description' => 'Business guidance, marketing, and a dedicated support team behind you.', 'iconSrc' => '/assets/training/support.svg', 'iconAlt' => 'Ongoing Support Headset Icon'],
                                ];
                            @endphp
                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Section Title</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="Why Join MCS Network?" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-4 md:col-span-2 pt-2 border-t border-slate-200 dark:border-white/5" x-data="{
                                benefits: {{ json_encode($trainingBenefits) }},
                                addBenefit() { this.benefits.push({ id: 'benefit-' + (this.benefits.length + 1), title: '', description: '', iconSrc: '/assets/training/support.svg', iconAlt: '' }); },
                                removeBenefit(idx) { this.benefits.splice(idx, 1); }
                            }">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path></svg>
                                            <span>Training Benefits Highlights (<span x-text="benefits.length"></span>)</span>
                                        </label>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block pt-0.5">3 feature highlights explaining why engineers join MCS Network.</span>
                                    </div>
                                    <button type="button" @click="addBenefit()" class="px-3.5 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-xs font-bold transition-all flex items-center gap-1 cursor-pointer shadow-2xs">
                                        <span>+ Add Benefit</span>
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <template x-for="(ben, idx) in benefits" :key="idx">
                                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 space-y-2">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[10px] font-mono font-bold text-emerald-600" x-text="'Benefit #' + (idx + 1)"></span>
                                                <button type="button" @click="removeBenefit(idx)" class="text-rose-500 text-xs">&times; Remove</button>
                                            </div>
                                            <input type="hidden" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][id]'" :value="ben.id">
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Title</label>
                                                <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][title]'" x-model="ben.title" placeholder="Flexible Schedule" class="w-full px-3.5 py-2.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs font-medium text-slate-900 dark:text-white">
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Description</label>
                                                <textarea rows="2" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][description]'" x-model="ben.description" placeholder="Work the hours..." class="w-full px-3.5 py-2.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs text-slate-900 dark:text-white"></textarea>
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Icon URL</label>
                                                <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][iconSrc]'" x-model="ben.iconSrc" placeholder="/assets/training/calendar.svg" class="w-full px-3.5 py-2.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs font-mono text-slate-900 dark:text-white">
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                        {{-- 16. TRAINING STEPS (Engineer Training) --}}
                        @elseif($sec->section_key === 'steps' && $page->slug === 'engineer-training')
                            @php
                                $trainingSteps = $sec->items ?? [
                                    ['stepNumber' => 1, 'title' => 'Apply Online', 'description' => 'Fill out a short application form with your background and location.'],
                                    ['stepNumber' => 2, 'title' => 'Training Assessment', 'description' => 'We\'ll assess your fit and arrange hands-on training on our full checklist system.'],
                                    ['stepNumber' => 3, 'title' => 'Start Taking Jobs', 'description' => 'Get set up with your engineer account, diary, and start accepting local bookings.'],
                                ];
                            @endphp
                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Section Title</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="How to Get Started" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-4 md:col-span-2 pt-2 border-t border-slate-200 dark:border-white/5" x-data="{
                                steps: {{ json_encode($trainingSteps) }},
                                addStep() { this.steps.push({ stepNumber: this.steps.length + 1, title: '', description: '' }); },
                                removeStep(idx) { this.steps.splice(idx, 1); }
                            }">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                            <span>Training Steps ('How to Get Started') (<span x-text="steps.length"></span>)</span>
                                        </label>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block pt-0.5">3 numbered onboarding steps.</span>
                                    </div>
                                    <button type="button" @click="addStep()" class="px-3.5 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-xs font-bold transition-all flex items-center gap-1 cursor-pointer shadow-2xs">
                                        <span>+ Add Step</span>
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <template x-for="(st, idx) in steps" :key="idx">
                                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 space-y-2">
                                            <div class="flex items-center justify-between">
                                                <span class="w-6 h-6 rounded-lg bg-emerald-500 text-obsidian-950 font-bold text-xs flex items-center justify-center font-mono" x-text="idx + 1"></span>
                                                <button type="button" @click="removeStep(idx)" class="text-rose-500 text-xs">&times; Remove</button>
                                            </div>
                                            <input type="hidden" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][stepNumber]'" :value="idx + 1">
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Step Title</label>
                                                <input type="text" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][title]'" x-model="st.title" placeholder="Apply Online" class="w-full px-3.5 py-2.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs font-medium text-slate-900 dark:text-white">
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Description</label>
                                                <textarea rows="3" :name="'sections[{{ $sec->section_key }}][items][' + idx + '][description]'" x-model="st.description" placeholder="Fill out a short application..." class="w-full px-3.5 py-2.5 rounded-lg bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 text-xs text-slate-900 dark:text-white"></textarea>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                        {{-- 17. BOTTOM CTA (Engineer Training) --}}
                        @elseif($sec->section_key === 'bottom_cta')
                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">CTA Banner Headline</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="Ready to start your mobile engineering business?" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Action Button Label (`buttonText`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][button_text]" value="{{ old('sections.'.$sec->section_key.'.button_text', $sec->button_text) }}" placeholder="Apply Now" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Action Button Link (`buttonHref`)</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][button_url]" value="{{ old('sections.'.$sec->section_key.'.button_url', $sec->button_url) }}" placeholder="/engineer-application" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 transition-all">
                            </div>

                        {{-- FALLBACK FOR ANY OTHER CUSTOM SECTION --}}
                        @else
                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Headline / Title</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][title]" value="{{ old('sections.'.$sec->section_key.'.title', $sec->title) }}" placeholder="Section title..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-medium focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Subtitle / Tagline</label>
                                <input type="text" name="sections[{{ $sec->section_key }}][subtitle]" value="{{ old('sections.'.$sec->section_key.'.subtitle', $sec->subtitle) }}" placeholder="Section subtitle..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all">
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Description Copy</label>
                                <textarea rows="3" name="sections[{{ $sec->section_key }}][description]" placeholder="Enter description..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all leading-relaxed">{{ old('sections.'.$sec->section_key.'.description', $sec->description) }}</textarea>
                            </div>
                        @endif
                    </div>
                </div>
                @endforeach

                <!-- Tab: SEO & Meta Details -->
                <div x-show="activeTab === 'seo'" class="space-y-5">
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">SEO Meta Title</label>
                        <input type="text" name="meta_title" value="{{ old('meta_title', $page->meta_title) }}" placeholder="e.g. MCS Network — Mobile Caravan & Motorhome Servicing" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all font-medium">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">SEO Meta Description</label>
                        <textarea rows="3" name="meta_description" placeholder="Brief summary for Google search engine listings..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 transition-all leading-relaxed">{{ old('meta_description', $page->meta_description) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Bottom Action Footer -->
            <div class="p-4 bg-slate-50 dark:bg-obsidian-900/90 border-t border-slate-200 dark:border-white/10 flex items-center justify-between">
                <span class="text-xs text-slate-500 dark:text-slate-400">All edits take effect instantly across all client APIs.</span>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/20 transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    <span>Save & Publish Live</span>
                </button>
            </div>
        </div>
        @endif
    </form>
</div>

<!-- AJAX Image Upload Script -->
<script>
async function uploadSectionImage(event, targetInputId) {
    const file = event.target.files[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('image', file);
    formData.append('_token', '{{ csrf_token() }}');

    try {
        const res = await fetch("{{ route('admin.content.upload') }}", {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json'
            }
        });
        const data = await res.json();
        if (data.success && data.url) {
            const inputElem = document.getElementById(targetInputId);
            if (inputElem) {
                inputElem.value = data.url;
                inputElem.dispatchEvent(new Event('input'));
            }
            if (window.toast) {
                window.toast.success('Image uploaded successfully and applied to section.', 'Upload Complete');
            } else {
                console.log('Image uploaded: ' + data.url);
            }
        } else {
            const msg = data.message || 'Unknown error occurred during upload';
            if (window.toast) {
                window.toast.error(msg, 'Upload Failed');
            } else {
                console.error(msg);
            }
        }
    } catch (err) {
        if (window.toast) {
            window.toast.error(err.message, 'Upload Error');
        } else {
            console.error(err);
        }
    }
}
</script>
@endsection
