@extends('admin.layouts.app')

@section('title', 'Page Content Management (CMS)')
@section('header', 'Frontend Page Content')

@section('content')
<div class="space-y-6" x-data="{ 
    addModalOpen: false, 
    activeFilter: 'all',
    searchQuery: ''
}">
    <!-- 1. Top Action & Navigation Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-1">
                <a href="{{ route('admin.overview') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors font-medium">Dashboard</a>
                <span>/</span>
                <span class="text-slate-700 dark:text-slate-200 font-semibold">Page Content CMS</span>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-2.5">
                <span>Frontend Pages &amp; Copy Manager</span>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30 font-mono font-semibold">Live API Synced</span>
            </h1>
            <p class="text-xs text-slate-600 dark:text-slate-400 mt-1 max-w-2xl">
                Manage core landing sections, simplified header &amp; footer layouts, and publish dynamic legal policies with zero JSON code.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Add Dynamic Page option hidden per user specification while retaining underlying functionality --}}
            {{--
            <button type="button" @click="addModalOpen = true" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-obsidian-950 font-bold text-xs shadow-lg shadow-emerald-500/20 transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>Add Dynamic Page</span>
            </button>
            --}}

        </div>
    </div>

    <!-- 2. KPI Metrics Strip -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <!-- Metric 1: Total Pages -->
        <div class="glass-panel rounded-2xl p-4 bg-white dark:bg-obsidian-900/60 border border-slate-200/80 dark:border-white/10 shadow-xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center flex-shrink-0 border border-emerald-200/60 dark:border-emerald-500/30">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
            </div>
            <div>
                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Pages</div>
                <div class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $pages->count() }} Managed</div>
            </div>
        </div>

        <!-- Metric 2: Core System Pages -->
        <div class="glass-panel rounded-2xl p-4 bg-white dark:bg-obsidian-900/60 border border-slate-200/80 dark:border-white/10 shadow-xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400 flex items-center justify-center flex-shrink-0 border border-blue-200/60 dark:border-blue-500/30">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
            <div>
                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Core System</div>
                <div class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $pages->where('is_dynamic', false)->count() }} Pages</div>
            </div>
        </div>

        <!-- Metric 3: Dynamic Legal Pages -->
        <div class="glass-panel rounded-2xl p-4 bg-white dark:bg-obsidian-900/60 border border-slate-200/80 dark:border-white/10 shadow-xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-500/15 text-purple-600 dark:text-purple-300 flex items-center justify-center flex-shrink-0 border border-purple-200/60 dark:border-purple-500/30">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
            </div>
            <div>
                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Dynamic Pages</div>
                <div class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $pages->where('is_dynamic', true)->count() }} Policies</div>
            </div>
        </div>

        <!-- Metric 4: Footer Synced -->
        <div class="glass-panel rounded-2xl p-4 bg-white dark:bg-obsidian-900/60 border border-slate-200/80 dark:border-white/10 shadow-xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center flex-shrink-0 border border-amber-200/60 dark:border-amber-500/30">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
            </div>
            <div>
                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Footer Synced</div>
                <div class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $pages->where('show_in_footer', true)->count() }} Links</div>
            </div>
        </div>
    </div>

    <!-- 4. Control Bar: Segmented Filter Controls & Search -->
    <div class="glass-panel rounded-2xl p-4 bg-white dark:bg-obsidian-900/60 border border-slate-200/80 dark:border-white/10 shadow-xs flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <!-- Segmented Tab Pills -->
        <div class="p-1 bg-slate-100 dark:bg-white/[0.06] rounded-xl inline-flex items-center gap-1 border border-slate-200/60 dark:border-white/5">
            <!-- All Pages Tab -->
            <button type="button" @click="activeFilter = 'all'" 
                    :class="activeFilter === 'all' 
                        ? 'bg-white dark:bg-obsidian-850 text-slate-900 dark:text-white font-bold shadow-xs border border-slate-200/80 dark:border-white/10' 
                        : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium border border-transparent'" 
                    class="px-4 py-2 rounded-lg text-xs transition-all cursor-pointer flex items-center gap-2">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                <span>All Pages</span>
                <span class="text-[10px] px-2 py-0.2 rounded-full bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-300 font-mono">{{ $pages->count() }}</span>
            </button>

            <!-- Core System Pages Tab -->
            <button type="button" @click="activeFilter = 'system'" 
                    :class="activeFilter === 'system' 
                        ? 'bg-white dark:bg-obsidian-850 text-blue-700 dark:text-blue-300 font-bold shadow-xs border border-slate-200/80 dark:border-white/10' 
                        : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium border border-transparent'" 
                    class="px-4 py-2 rounded-lg text-xs transition-all cursor-pointer flex items-center gap-2">
                <svg class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span>Core System</span>
                <span class="text-[10px] px-2 py-0.2 rounded-full bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300 font-mono">{{ $pages->where('is_dynamic', false)->count() }}</span>
            </button>

            <!-- Dynamic Pages Tab -->
            <button type="button" @click="activeFilter = 'dynamic'" 
                    :class="activeFilter === 'dynamic' 
                        ? 'bg-white dark:bg-obsidian-850 text-purple-700 dark:text-purple-300 font-bold shadow-xs border border-slate-200/80 dark:border-white/10' 
                        : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-medium border border-transparent'" 
                    class="px-4 py-2 rounded-lg text-xs transition-all cursor-pointer flex items-center gap-2">
                <svg class="w-3.5 h-3.5 text-purple-600 dark:text-purple-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                <span>Dynamic Policies</span>
                <span class="text-[10px] px-2 py-0.2 rounded-full bg-purple-50 dark:bg-purple-500/15 text-purple-700 dark:text-purple-300 font-mono">{{ $pages->where('is_dynamic', true)->count() }}</span>
            </button>
        </div>

        <!-- Quick Live Search Filter -->
        <div class="relative w-full sm:w-72">
            <input type="text" x-model="searchQuery" placeholder="Filter pages by title or slug..." class="w-full px-3.5 py-2 pl-9 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white placeholder-slate-400 text-xs focus:border-emerald-500 focus:outline-none transition-all">
            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            <button x-show="searchQuery" @click="searchQuery = ''" class="absolute right-2.5 top-2 text-slate-400 hover:text-slate-600 text-xs cursor-pointer">&times;</button>
        </div>
    </div>

    <!-- 5. Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($pages as $page)
        @php
            $isDynamic = $page->is_dynamic;
            $slugText = $page->slug === 'home' ? '/' : '/' . $page->slug;
            
            // Assign custom icon & background for each page
            $emblemColor = 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-white/[0.05] dark:text-slate-300 dark:border-white/10';
            if ($page->slug === 'home') {
                $emblemColor = 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-400 dark:border-emerald-500/30';
            } elseif ($page->slug === 'about') {
                $emblemColor = 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-500/15 dark:text-blue-400 dark:border-blue-500/30';
            } elseif ($page->slug === 'services') {
                $emblemColor = 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/15 dark:text-amber-400 dark:border-amber-500/30';
            } elseif ($page->slug === 'contact') {
                $emblemColor = 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-400 dark:border-indigo-500/30';
            } elseif ($page->slug === 'engineer-application') {
                $emblemColor = 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-500/15 dark:text-teal-400 dark:border-teal-500/30';
            } elseif ($page->slug === 'global') {
                $emblemColor = 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-500/15 dark:text-purple-300 dark:border-purple-500/30';
            } elseif ($isDynamic) {
                $emblemColor = 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-500/15 dark:text-purple-300 dark:border-purple-500/30';
            }

            // Balanced human-friendly page descriptions
            $descriptionFallback = match($page->slug) {
                'home' => 'Mobile servicing hero (launching across Scotland, expanding UK-wide), why choose cards, interactive booking flow, and verified guarantees.',
                'about' => 'Company mission, independent certified engineer network standards, and Scotland launch to UK-wide coverage commitments.',
                'services' => 'Comprehensive catalogue of leisure vehicle habitation checks, gas safety tests, and repair bookings.',
                'contact' => 'Customer assistance helpline, direct urgent booking dispatch, and support inquiry inbox.',
                'engineer-application' => 'Engineer onboarding standards, required certifications, public liability thresholds, and earnings.',
                'global' => 'Streamlined header logo, UK services directory, copyright statement, and dynamic footer links.',
                'terms-and-services' => 'Customer service terms, cancellation policies, engineer service guarantees, and liability terms.',
                'privacy-policy' => 'Customer data handling, GDPR compliance, booking security encryption, and cookie management.',
                default => $page->meta_description ?? ($isDynamic ? Str::limit(strip_tags($page->content ?? ''), 95) : 'Custom managed page content and SEO configuration.')
            };
        @endphp

        <div x-show="(activeFilter === 'all' || (activeFilter === 'dynamic' && {{ $isDynamic ? 'true' : 'false' }}) || (activeFilter === 'system' && {{ !$isDynamic ? 'true' : 'false' }})) && (!searchQuery || '{{ strtolower($page->name . ' ' . $page->slug) }}'.includes(searchQuery.toLowerCase()))" 
             class="glass-panel rounded-2xl p-5 bg-white dark:bg-obsidian-900/60 border border-slate-200/80 dark:border-white/10 hover:border-emerald-500/40 dark:hover:border-emerald-500/40 transition-all duration-200 flex flex-col justify-between group shadow-xs hover:shadow-lg relative">
            <div>
                <!-- Top Header Row: Emblem + Route Slug + Status Badges -->
                <div class="flex items-center justify-between mb-3.5">
                    <div class="flex items-center gap-2">
                        <!-- Icon Emblem -->
                        <div class="w-8 h-8 rounded-xl {{ $emblemColor }} border flex items-center justify-center font-bold text-xs flex-shrink-0 shadow-2xs">
                            @if($page->slug === 'home')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                            @elseif($page->slug === 'about')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            @elseif($page->slug === 'services')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            @elseif($page->slug === 'contact')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            @elseif($page->slug === 'engineer-application')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                            @elseif($page->slug === 'global')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                            @elseif($isDynamic)
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            @endif
                        </div>

                        <!-- Route Slug Pill -->
                        <span class="font-mono text-xs px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-white/[0.05] border border-slate-200/80 dark:border-white/10 text-slate-800 dark:text-emerald-400 font-bold">
                            {{ $slugText }}
                        </span>
                    </div>

                    <!-- Right Badges -->
                    <div class="flex items-center gap-1.5">
                        @if($isDynamic)
                            <span class="text-[10px] px-2.5 py-0.5 rounded-full font-bold bg-purple-50 dark:bg-purple-500/20 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-500/30">
                                Dynamic
                            </span>
                            @if($page->show_in_footer)
                            <span class="text-[10px] px-2.5 py-0.5 rounded-full font-bold bg-sky-50 dark:bg-sky-500/20 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-500/30 flex items-center gap-1">
                                <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                                <span>Footer</span>
                            </span>
                            @endif
                        @else
                            <span class="text-[10px] px-2.5 py-0.5 rounded-full font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-white/10">
                                System
                            </span>
                        @endif

                        <span class="text-[10px] px-2.5 py-0.5 rounded-full font-bold {{ $page->is_active ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30' : 'bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-500/30' }}">
                            {{ $page->is_active ? 'Active' : 'Draft' }}
                        </span>
                    </div>
                </div>

                <!-- Page Name Title -->
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors mb-1.5 leading-snug">
                    {{ $page->name }}
                </h3>

                <!-- Page Description -->
                <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-2 mb-4 leading-relaxed">
                    {{ $descriptionFallback }}
                </p>

                <!-- Configuration Overview Sub-panel -->
                <div class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950/60 border border-slate-200/70 dark:border-white/5 mb-4 shadow-2xs">
                    @if($isDynamic)
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-500 dark:text-slate-400 font-medium flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                <span>Markdown Content</span>
                            </span>
                            <span class="font-mono text-slate-700 dark:text-slate-300 font-bold">
                                {{ strlen($page->content ?? '') }} chars
                            </span>
                        </div>
                    @elseif($page->slug === 'global')
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-500 dark:text-slate-400 font-medium flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                                <span>Header Logo & Footer Layout</span>
                            </span>
                            <span class="font-mono text-emerald-700 dark:text-emerald-400 font-bold">
                                Dynamic Sync
                            </span>
                        </div>
                    @elseif($page->slug === 'services')
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-500 dark:text-slate-400 font-medium flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                <span>Live Services Catalog</span>
                            </span>
                            <a href="{{ route('admin.services') }}" class="font-mono text-amber-600 dark:text-amber-400 hover:underline font-bold flex items-center gap-1">
                                <span>{{ \App\Models\Service::count() }} Services</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    @else
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-500 dark:text-slate-400 font-medium flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                <span>Configured Sections</span>
                            </span>
                            <span class="font-mono text-slate-800 dark:text-slate-200 font-bold">
                                {{ $page->sections_count }} {{ Str::plural('section', $page->sections_count) }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Bottom Actions -->
            <div class="pt-3.5 border-t border-slate-100 dark:border-white/5 flex items-center justify-between gap-3">
                <span class="text-[10px] text-slate-500 dark:text-slate-400 flex items-center gap-1 font-medium">
                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>{{ $page->updated_at->diffForHumans() }}</span>
                </span>

                <div class="flex items-center gap-2">
                    @php
                        $frontendBase = rtrim(config('services.frontend_url', env('FRONTEND_URL', 'https://mcsnetwork.co.uk')), '/');
                        $publicPageUrl = $page->slug === 'home' ? $frontendBase : ($page->slug === 'services' ? "{$frontendBase}/services" : "{$frontendBase}/{$page->slug}");
                    @endphp
                    <!-- View Live Page -->
                    <a href="{{ $publicPageUrl }}" target="_blank" rel="noopener noreferrer" title="View on Live Website" class="p-2 rounded-xl bg-slate-100 dark:bg-white/[0.04] hover:bg-slate-200 dark:hover:bg-white/[0.08] text-slate-600 dark:text-slate-400 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                    </a>
                    
                    @if($page->slug === 'services')
                    <!-- Direct Route to Services Catalog -->
                    <a href="{{ route('admin.services') }}" title="Manage Service Items, Pricing & Checklists" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-obsidian-950 font-bold text-xs transition-all shadow-md shadow-amber-500/15">
                        <span>Manage Services</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                    </a>
                    <!-- Secondary Link to Page Copy & SEO -->
                    <a href="{{ route('admin.content.edit', $page->slug) }}" title="Edit Services Page Hero Headline & SEO" class="p-2 rounded-xl bg-slate-100 dark:bg-white/[0.04] hover:bg-slate-200 dark:hover:bg-white/[0.08] text-slate-600 dark:text-slate-400 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    </a>
                    @else
                    <!-- Edit Content Button -->
                    <a href="{{ route('admin.content.edit', $page->slug) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition-all shadow-md shadow-emerald-600/20">
                        <span>Edit</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                    </a>
                    @endif

                    <!-- Delete Dynamic Page (Only for dynamic pages) -->
                    @if($isDynamic)
                    <form action="{{ route('admin.content.destroy', $page->slug) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" 
                                data-confirm="Are you sure you want to delete the dynamic page '{{ $page->name }}'? This action cannot be undone."
                                data-confirm-title="Delete Dynamic Page"
                                data-confirm-variant="destructive"
                                data-confirm-button="Delete Page"
                                title="Delete Dynamic Page" 
                                class="p-2 rounded-xl bg-rose-50 dark:bg-rose-500/10 hover:bg-rose-100 dark:hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 transition-colors cursor-pointer shadow-2xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- 6. Interactive Modal: Add Dynamic Page -->
    <div x-show="addModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs" 
         @keydown.escape.window="addModalOpen = false">
        
        <div @click.away="addModalOpen = false" 
             class="relative w-full max-w-2xl bg-white dark:bg-obsidian-900 border border-slate-200 dark:border-white/10 rounded-3xl p-6 md:p-8 shadow-2xl space-y-6 max-h-[92vh] overflow-y-auto">
            
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-white/10 pb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-purple-50 dark:bg-purple-500/20 text-purple-700 dark:text-purple-300 flex items-center justify-center border border-purple-200 dark:border-purple-500/30">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                            <span>Create New Dynamic Page</span>
                            <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-purple-50 dark:bg-purple-500/20 text-purple-700 dark:text-purple-300 font-semibold border border-purple-200 dark:border-purple-500/30">Zero-Code</span>
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Publish custom policy, legal, or informational pages with instant API sync.</p>
                    </div>
                </div>
                <button type="button" @click="addModalOpen = false" class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-white/[0.05] hover:bg-slate-200 dark:hover:bg-white/[0.1] text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors flex items-center justify-center cursor-pointer text-lg font-bold">&times;</button>
            </div>

            <form action="{{ route('admin.content.store') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Page Title -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-slate-800 dark:text-slate-200">Page Title *</label>
                    <input type="text" name="name" required placeholder="e.g. Terms & Services, Privacy Policy, Cookie Policy" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-semibold focus:border-emerald-500 focus:outline-none transition-all">
                </div>

                <!-- URL Slug -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center justify-between">
                        <span>URL Slug (Optional)</span>
                        <span class="text-[11px] text-slate-400 font-normal">Leave empty to auto-slugify title</span>
                    </label>
                    <div class="flex items-center">
                        <span class="px-3.5 py-2.5 rounded-l-xl bg-slate-100 dark:bg-white/[0.05] border border-r-0 border-slate-200 dark:border-white/10 text-xs text-slate-500 font-mono font-bold">/</span>
                        <input type="text" name="slug" placeholder="e.g. terms-and-services" class="w-full px-4 py-2.5 rounded-r-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 focus:outline-none transition-all">
                    </div>
                </div>

                <!-- Body Content -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center justify-between">
                        <span>Page Body Content (Markdown / Text)</span>
                        <span class="text-[11px] text-slate-400 font-normal">Supports # headings, bold, bullet points</span>
                    </label>
                    <textarea rows="7" name="content" placeholder="Enter page terms, legal statements, or policy content here..." class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs font-mono focus:border-emerald-500 focus:outline-none transition-all leading-relaxed"></textarea>
                </div>

                <!-- SEO Meta Title & Description -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-slate-800 dark:text-slate-200">SEO Meta Title</label>
                        <input type="text" name="meta_title" placeholder="Page Title — MCS Network" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 focus:outline-none transition-all">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-slate-800 dark:text-slate-200">SEO Meta Description</label>
                        <input type="text" name="meta_description" placeholder="Brief summary for Google search..." class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-obsidian-950 border border-slate-200 dark:border-white/10 text-slate-900 dark:text-white text-xs focus:border-emerald-500 focus:outline-none transition-all">
                    </div>
                </div>

                <!-- Options Checkboxes Card -->
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-white/[0.02] border border-slate-200 dark:border-white/5 space-y-3">
                    <label class="flex items-start gap-3 cursor-pointer text-xs text-slate-800 dark:text-slate-200">
                        <input type="checkbox" name="show_in_footer" value="1" checked class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <div>
                            <span class="font-bold">Show in Website Footer Navigation</span>
                            <span class="text-slate-500 dark:text-slate-400 block text-[11px] mt-0.5">Automatically adds this page into the website footer under Dynamic Legal Pages.</span>
                        </div>
                    </label>
                </div>

                <!-- Modal Actions -->
                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200 dark:border-white/10">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-white/[0.05] hover:bg-slate-200 dark:hover:bg-white/[0.1] text-slate-700 dark:text-slate-300 text-xs font-semibold transition-all cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/20 transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        <span>Create & Publish Page</span>
                    </button>
                </div>
            </form>
        </div>
    </div>


</div>
@endsection
