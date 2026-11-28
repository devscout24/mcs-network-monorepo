<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Control Center') | MCS Network Super Admin</title>
    
    <!-- Fonts: Manrope (primary frontend design font), Inter, JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800|inter:400,500,600,700|jetbrains-mono:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Tailwind CSS CDN with custom config -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        obsidian: {
                            950: '#070a10',
                            900: '#0b0f17',
                            850: '#0d131f',
                            800: '#111827',
                            700: '#1e293b',
                        },
                        emerald: {
                            400: '#34d399',
                            500: '#10b981',
                            600: '#059669',
                            700: '#15803d',
                            800: '#166524',
                        }
                    },
                    fontFamily: {
                        sans: ['Manrope', 'Inter', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        }
    </script>
    

    <!-- Alpine.js CDN -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <!-- Immediate Theme Initialization (Prevents flash of incorrect theme) -->
    <script>
        (function() {
            try {
                const savedTheme = localStorage.getItem('admin_theme');
                if (savedTheme === 'light') {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.classList.add('light');
                } else {
                    document.documentElement.classList.add('dark');
                    document.documentElement.classList.remove('light');
                }
            } catch (e) {}
        })();
    </script>

    <style>
        [x-cloak] { display: none !important; }

        /* Global typography & transitions */
        body {
            font-family: 'Manrope', 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        /* ------------------------------------------------------------- */
        /* DARK MODE (Default Obsidian Theme)                            */
        /* ------------------------------------------------------------- */
        html.dark body {
            background-color: #0b0f17;
            color: #f8fafc;
        }
        html.dark .glass-panel {
            background: rgba(17, 24, 39, 0.7);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        html.dark .glass-panel-hover:hover {
            background: rgba(24, 34, 53, 0.8);
            border-color: rgba(16, 185, 129, 0.3);
            box-shadow: 0 10px 30px -10px rgba(16, 185, 129, 0.15);
        }
        html.dark ::-webkit-scrollbar { width: 6px; height: 6px; }
        html.dark ::-webkit-scrollbar-track { background: rgba(15, 23, 42, 0.6); }
        html.dark ::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.2); border-radius: 9999px; }
        html.dark ::-webkit-scrollbar-thumb:hover { background: rgba(148, 163, 184, 0.4); }

        /* ------------------------------------------------------------- */
        /* LIGHT MODE (Figma & Frontend Design System Aligned)           */
        /* ------------------------------------------------------------- */
        html:not(.dark) {
            color-scheme: light;
        }
        html:not(.dark) body {
            background-color: #f6f8f8 !important; /* Frontend shell canvas */
            color: #111113 !important;           /* Frontend primary text */
        }

        /* Sidebar & Header Surfaces (Matching Frontend engineer-sidebar.tsx) */
        html:not(.dark) aside {
            background-color: #f6f8f8 !important;
            border-color: #e2e8f0 !important;
            box-shadow: none !important;
        }
        html:not(.dark) aside nav a {
            color: #44444a !important;
            font-weight: 500 !important;
        }
        html:not(.dark) aside nav a:hover {
            background-color: rgba(255, 255, 255, 0.85) !important;
            color: #111113 !important;
        }
        /* Active Sidebar Link (Frontend active card state) */
        html:not(.dark) aside nav a.bg-emerald-500\/15,
        html:not(.dark) aside nav a[class*="bg-emerald-500"] {
            background-color: #ffffff !important;
            color: #111113 !important;
            font-weight: 700 !important;
            border: 1px solid #e2e8f0 !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05) !important;
        }
        html:not(.dark) aside nav a.bg-emerald-500\/15 svg,
        html:not(.dark) aside nav a[class*="bg-emerald-500"] svg {
            color: #16a34a !important;
        }
        html:not(.dark) aside .bg-obsidian-950 {
            background-color: #f6f8f8 !important;
            border-top-color: #e2e8f0 !important;
        }
        /* User avatar badge in sidebar footer (Frontend deep navy) */
        html:not(.dark) aside .w-8.h-8 {
            background-color: #0b1f3a !important;
            color: #ffffff !important;
            border-color: transparent !important;
        }

        /* Topbar Header */
        html:not(.dark) header {
            background-color: rgba(246, 248, 248, 0.95) !important;
            border-color: #e2e8f0 !important;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.03) !important;
            backdrop-filter: blur(12px) !important;
        }

        /* ------------------------------------------------------------- */
        /* CARDS, PANELS & GEOMETRIC SHAPES IN LIGHT MODE                */
        /* ------------------------------------------------------------- */
        html:not(.dark) .glass-panel {
            background-color: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            box-shadow: 0 1px 3px 0 rgba(15, 23, 42, 0.08), 0 1px 2px -1px rgba(15, 23, 42, 0.05) !important;
        }

        /* Interactive card hover elevation */
        html:not(.dark) .glass-panel:hover,
        html:not(.dark) .glass-panel-hover:hover {
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.09), 0 8px 10px -6px rgba(15, 23, 42, 0.04) !important;
        }
        html:not(.dark) .glass-panel[class*="hover:border-emerald"]:hover,
        html:not(.dark) [class*="hover:border-emerald"]:hover {
            border-color: #10b981 !important;
        }

        /* Nested panels / forms inside a parent card */
        html:not(.dark) .glass-panel .glass-panel {
            background-color: #f8fafc !important;
            border: 1px solid #e2e8f0 !important;
            box-shadow: none !important;
        }

        /* Obsidian & Slate-800 Background Overrides in Light Mode */
        html:not(.dark) .bg-obsidian-950 {
            background-color: #ffffff !important;
        }
        html:not(.dark) .bg-obsidian-900 {
            background-color: #ffffff !important;
            border-color: #e2e8f0 !important;
        }
        html:not(.dark) .bg-obsidian-850 {
            background-color: #ffffff !important;
        }
        html:not(.dark) .bg-obsidian-800 {
            background-color: #f8fafc !important;
            border-color: #e2e8f0 !important;
        }
        html:not(.dark) .bg-obsidian-700 {
            background-color: #e2e8f0 !important;
        }
        html:not(.dark) .bg-obsidian-900\/80,
        html:not(.dark) .bg-obsidian-900\/90 {
            background-color: #ffffff !important;
            border-color: #e2e8f0 !important;
        }
        html:not(.dark) .bg-obsidian-900\/60,
        html:not(.dark) .bg-obsidian-900\/40,
        html:not(.dark) .bg-obsidian-950\/60 {
            background-color: #f8fafc !important;
            border: 1px solid #e2e8f0 !important;
        }
        html:not(.dark) .bg-obsidian-900\/60 .text-slate-200,
        html:not(.dark) .bg-obsidian-900\/60 .text-slate-300,
        html:not(.dark) .bg-obsidian-900\/40 .text-slate-200,
        html:not(.dark) .bg-obsidian-900\/40 .text-slate-300 {
            color: #111113 !important;
            font-weight: 600 !important;
        }
        html:not(.dark) .bg-obsidian-900\/60 .text-slate-400,
        html:not(.dark) .bg-obsidian-900\/40 .text-slate-400 {
            color: #6b7280 !important;
            font-weight: 700 !important;
        }
        html:not(.dark) .bg-obsidian-900\/60 .text-cyan-300,
        html:not(.dark) .bg-obsidian-900\/60 span[class*="bg-white"] {
            background-color: #eaf3ff !important;
            color: #2563eb !important;
            border: 1px solid #bfdbfe !important;
            font-weight: 600 !important;
        }

        /* Generic Slate Badges in Light Mode (removes black rectangular blobs) */
        html:not(.dark) span.bg-slate-800 {
            background-color: #f1f5f9 !important;
            color: #334155 !important;
            border: 1px solid #e2e8f0 !important;
            font-weight: 600 !important;
        }
        html:not(.dark) button.bg-slate-800 {
            background-color: #f1f5f9 !important;
            color: #475569 !important;
            border: 1px solid #cbd5e1 !important;
            font-weight: 600 !important;
        }
        html:not(.dark) button.bg-slate-800:hover {
            background-color: #e2e8f0 !important;
            color: #0f172a !important;
        }
        html:not(.dark) div.bg-slate-800 {
            background-color: #f1f5f9 !important;
            border-color: #e2e8f0 !important;
        }
        html:not(.dark) .bg-slate-700 {
            background-color: #f1f5f9 !important;
            color: #64748b !important;
            border-color: #e2e8f0 !important;
        }

        /* Text Hierarchy (Frontend Tokens) */
        html:not(.dark) .text-white {
            color: #111113 !important;
        }
        html:not(.dark) .text-slate-100 {
            color: #111113 !important;
        }
        html:not(.dark) .text-slate-200 {
            color: #1e293b !important;
        }
        html:not(.dark) .text-slate-300 {
            color: #334155 !important;
        }
        html:not(.dark) .text-slate-400 {
            color: #6b7280 !important;
        }
        html:not(.dark) .text-slate-500 {
            color: #9ca3af !important;
        }

        /* Brand Emerald / Green (Frontend Primary) */
        html:not(.dark) .text-emerald-400,
        html:not(.dark) .text-emerald-300 {
            color: #16a34a !important;
        }
        html:not(.dark) .bg-emerald-500\/10,
        html:not(.dark) .bg-emerald-500\/15,
        html:not(.dark) .bg-emerald-500\/20 {
            background-color: #eaf8ee !important;
            color: #16a34a !important;
            border-color: #bbf7d0 !important;
        }

        /* Cyan / Blue (Frontend Metrics & Info Badges) */
        html:not(.dark) .text-cyan-400,
        html:not(.dark) .text-cyan-300,
        html:not(.dark) .text-blue-400 {
            color: #2563eb !important;
        }
        html:not(.dark) .bg-cyan-500\/10,
        html:not(.dark) .bg-cyan-500\/15,
        html:not(.dark) .bg-cyan-500\/20,
        html:not(.dark) .bg-blue-500\/10,
        html:not(.dark) .bg-blue-500\/20 {
            background-color: #eaf3ff !important;
            color: #2563eb !important;
            border-color: #bfdbfe !important;
        }

        /* Amber / Warning Badges (Frontend #fffbeb / #b45309) */
        html:not(.dark) .text-amber-400,
        html:not(.dark) .text-amber-300 {
            color: #b45309 !important;
        }
        html:not(.dark) .bg-amber-500\/10,
        html:not(.dark) .bg-amber-500\/15,
        html:not(.dark) .bg-amber-500\/20 {
            background-color: #fffbeb !important;
            color: #b45309 !important;
            border-color: #fde68a !important;
        }

        /* Rose / Danger Badges (Frontend red-50 / text-red-700) */
        html:not(.dark) .text-rose-400,
        html:not(.dark) .text-rose-300 {
            color: #dc2626 !important;
        }
        html:not(.dark) .bg-rose-500\/10,
        html:not(.dark) .bg-rose-500\/15,
        html:not(.dark) .bg-rose-500\/20 {
            background-color: #fef2f2 !important;
            color: #dc2626 !important;
            border-color: #fecaca !important;
        }

        /* Purple / Engineer Badges */
        html:not(.dark) .text-purple-400,
        html:not(.dark) .text-purple-300 {
            color: #7c3aed !important;
        }
        html:not(.dark) .bg-purple-500\/10,
        html:not(.dark) .bg-purple-500\/15,
        html:not(.dark) .bg-purple-500\/20 {
            background-color: #faf5ff !important;
            color: #7c3aed !important;
            border-color: #e9d5ff !important;
        }

        /* Primary Action Buttons (Emerald & Cyan CTAs) */
        html:not(.dark) button.bg-emerald-500,
        html:not(.dark) a.bg-emerald-500,
        html:not(.dark) button.bg-cyan-500,
        html:not(.dark) a.bg-cyan-500 {
            background-color: #16a34a !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            box-shadow: 0 1px 3px rgba(22, 163, 74, 0.25) !important;
        }
        html:not(.dark) button.bg-emerald-500:hover,
        html:not(.dark) a.bg-emerald-500:hover,
        html:not(.dark) button.bg-cyan-500:hover,
        html:not(.dark) a.bg-cyan-500:hover {
            background-color: #15803d !important;
        }

        /* Secondary / Outline Controls */
        html:not(.dark) .border-white\/5 {
            border-color: #e2e8f0 !important;
        }
        html:not(.dark) .border-white\/10 {
            border-color: #cbd5e1 !important;
        }
        html:not(.dark) .border-white\/20,
        html:not(.dark) .border-white\/30 {
            border-color: #94a3b8 !important;
        }
        html:not(.dark) .bg-white\/\[0\.02\],
        html:not(.dark) .bg-white\/\[0\.03\],
        html:not(.dark) .bg-white\/\[0\.04\],
        html:not(.dark) .bg-white\/\[0\.05\],
        html:not(.dark) .bg-white\/\[0\.06\] {
            background-color: #f8fafc !important;
            border-color: #e2e8f0 !important;
            color: #334155 !important;
        }
        html:not(.dark) .bg-white\/\[0\.08\],
        html:not(.dark) .bg-white\/\[0\.1\] {
            background-color: #f1f5f9 !important;
            border-color: #e2e8f0 !important;
            color: #111113 !important;
        }
        html:not(.dark) .hover\:bg-white\/\[0\.02\]:hover,
        html:not(.dark) .hover\:bg-white\/\[0\.03\]:hover,
        html:not(.dark) .hover\:bg-white\/\[0\.04\]:hover,
        html:not(.dark) .hover\:bg-white\/\[0\.08\]:hover,
        html:not(.dark) .hover\:bg-white\/\[0\.1\]:hover {
            background-color: #f1f5f9 !important;
            color: #111113 !important;
            border-color: #cbd5e1 !important;
        }

        /* Form Inputs & Selects */
        html:not(.dark) input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
        html:not(.dark) select,
        html:not(.dark) textarea {
            background-color: #ffffff !important;
            color: #111113 !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 0.75rem !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
        }
        html:not(.dark) input::placeholder,
        html:not(.dark) textarea::placeholder {
            color: #9ca3af !important;
        }
        html:not(.dark) input:focus,
        html:not(.dark) select:focus,
        html:not(.dark) textarea:focus {
            border-color: #16a34a !important;
            outline: 2px solid rgba(22, 163, 74, 0.2) !important;
        }

        /* Table Styling */
        html:not(.dark) table thead tr {
            background-color: #f8fafc !important;
            border-bottom: 1px solid #e2e8f0 !important;
        }
        html:not(.dark) table thead th {
            color: #475569 !important;
            font-weight: 700 !important;
        }
        html:not(.dark) table tbody tr {
            border-bottom: 1px solid #e2e8f0 !important;
        }
        html:not(.dark) table tbody tr:hover {
            background-color: #f8fafc !important;
        }

        /* Modal Overlay & Card in Light Mode */
        html:not(.dark) .bg-obsidian-950\/80 {
            background-color: rgba(17, 17, 19, 0.5) !important;
            backdrop-filter: blur(4px) !important;
        }
        html:not(.dark) #item-modal-container .bg-obsidian-900,
        html:not(.dark) [id*="Modal"] .glass-panel,
        html:not(.dark) [id*="modal"] .glass-panel,
        html:not(.dark) .modal-panel {
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25) !important;
        }

        /* Scrollbars in Light Mode */
        html:not(.dark) ::-webkit-scrollbar { width: 6px; height: 6px; }
        html:not(.dark) ::-webkit-scrollbar-track { background: #f6f8f8; }
        html:not(.dark) ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        html:not(.dark) ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
    @stack('styles')
</head>
<body x-data="{ sidebarOpen: false }" class="min-h-screen flex bg-obsidian-900 text-slate-100">

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-black/60 backdrop-blur-xs lg:hidden"></div>

    <!-- Sidebar Navigation -->
    <aside class="w-64 shrink-0 bg-obsidian-850 border-r border-white/5 flex flex-col justify-between h-screen fixed inset-y-0 left-0 z-50 transform transition-transform duration-200 lg:sticky lg:top-0 lg:translate-x-0 select-none" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
        <div class="flex flex-col flex-1 overflow-y-auto">
            <!-- Brand Header -->
            <div class="p-5 border-b border-white/5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400 font-bold shadow-lg shadow-emerald-500/10">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <div>
                        <div class="font-bold text-sm text-white tracking-wider">MCS NETWORK</div>
                        <div class="text-[10px] font-semibold tracking-wider text-emerald-400 uppercase flex items-center gap-1.5 mt-0.5">
                            <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Super Admin
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="p-3 space-y-6 flex-1 text-xs">
                <!-- Section 1 -->
                <div class="space-y-1">
                    <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Core Operations</div>
                    
                    <a href="{{ route('admin.overview') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.overview') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.overview') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                            <span>Overview</span>
                        </div>
                    </a>

                    <a href="{{ route('admin.bookings') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.bookings*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.bookings*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            <span>Bookings</span>
                        </div>
                        <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 font-semibold">Live</span>
                    </a>

                    <a href="{{ route('admin.jobs') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.jobs*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.jobs*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                            <span>Jobs Lifecycle</span>
                        </div>
                    </a>

                    <a href="{{ route('admin.engineers') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.engineers*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.engineers*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                            <span>Engineers Roster</span>
                        </div>
                    </a>

                    <a href="{{ route('admin.applications') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.applications*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.applications*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                            <span>Applications</span>
                        </div>
                    </a>
                </div>

                <!-- Section 2 -->
                <div class="space-y-1">
                    <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Finance & Services</div>

                    <a href="{{ route('admin.services') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.services*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.services*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            <span>Services & Checklists</span>
                        </div>
                    </a>

                    <a href="{{ route('admin.reviews') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.reviews*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.reviews*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                            <span>Customer Reviews</span>
                        </div>
                    </a>

                    <a href="{{ route('admin.payouts') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.payouts*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.payouts*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                            <span>Payout Approvals</span>
                        </div>
                    </a>

                    <a href="{{ route('admin.inquiries') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.inquiries*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.inquiries*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            <span>Inquiries</span>
                        </div>
                    </a>
                </div>

                <!-- Section 3 -->
                <div class="space-y-1">
                    <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Content & System</div>

                    <a href="{{ route('admin.content.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.content*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.content*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"></path></svg>
                            <span>Page Content</span>
                        </div>
                        <span class="text-[9px] px-1.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 font-bold uppercase tracking-wider">CMS</span>
                    </a>


                    <a href="{{ route('admin.news') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.news*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.news*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
                            <span>News CMS</span>
                        </div>
                    </a>

                    <a href="{{ route('admin.subscribers') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.subscribers*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.subscribers*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 18.364a9 9 0 010-12.728m12.728 0a9 9 0 010 12.728m-9.9-2.829a5 5 0 010-7.07m7.072 0a5 5 0 010 7.07M13 12a1 1 0 11-2 0 1 1 0 012 0z"></path></svg>
                            <span>Subscribers</span>
                        </div>
                    </a>

                    <a href="{{ route('admin.users.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.users*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('admin.users*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                            <span>Admin Users</span>
                        </div>
                    </a>

                    <div>
                        <a href="{{ route('admin.settings') }}" class="flex items-center justify-between px-3 py-2 rounded-xl font-medium transition-all {{ request()->routeIs('admin.settings*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:text-white hover:bg-white/3' }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.settings*') ? 'text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>
                                <span>Settings</span>
                            </div>
                        </a>
                        @if(request()->routeIs('admin.settings*'))
                            <div class="pl-7 pr-2 py-1.5 space-y-1 text-xs">
                                <a href="{{ route('admin.settings', ['tab' => 'general']) }}" class="block px-2.5 py-1 rounded-lg transition-colors {{ (request('tab') === 'general' || !request('tab')) ? 'text-emerald-400 font-semibold bg-emerald-500/10' : 'text-slate-400 hover:text-white' }}">General &amp; Economics</a>
                                <a href="{{ route('admin.settings', ['tab' => 'mail']) }}" class="block px-2.5 py-1 rounded-lg transition-colors {{ request('tab') === 'mail' ? 'text-emerald-400 font-semibold bg-emerald-500/10' : 'text-slate-400 hover:text-white' }}">Mail &amp; SMTP Relay</a>
                                <a href="{{ route('admin.settings', ['tab' => 'stripe']) }}" class="block px-2.5 py-1 rounded-lg transition-colors {{ request('tab') === 'stripe' ? 'text-emerald-400 font-semibold bg-emerald-500/10' : 'text-slate-400 hover:text-white' }}">Stripe Payment Gateway</a>
                                <a href="{{ route('admin.settings', ['tab' => 'security']) }}" class="block px-2.5 py-1 rounded-lg transition-colors {{ request('tab') === 'security' ? 'text-rose-400 font-semibold bg-rose-500/10' : 'text-slate-400 hover:text-white' }}">Admin Password</a>
                            </div>
                        @endif
                    </div>
                </div>
            </nav>
        </div>

        <!-- User Profile & Logout Footer -->
        <div class="p-4 border-t border-white/5 bg-obsidian-950">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-emerald-500/20 border border-emerald-500/30 flex items-center justify-center font-bold text-xs text-emerald-300 shrink-0">
                        {{ substr(auth()->user()->name ?? 'A', 0, 1) }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-white truncate">{{ auth()->user()->name ?? 'Super Admin' }}</div>
                        <div class="text-[10px] text-slate-400 truncate">{{ auth()->user()->email ?? 'admin@mcsnetwork.co.uk' }}</div>
                    </div>
                </div>

                <div class="flex items-center gap-1">
                    <!-- Sidebar Theme Switcher -->
                    <button type="button" 
                            onclick="toggleAdminTheme()" 
                            title="Toggle Light / Dark mode" 
                            class="p-1.5 text-slate-400 hover:text-amber-400 hover:bg-white/5 rounded-lg transition-colors cursor-pointer">
                        <svg class="theme-icon-sun w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                        <svg class="theme-icon-moon w-4 h-4 text-indigo-500 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
                        </svg>
                    </button>

                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <button type="submit" title="Sign out" class="p-1.5 text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-lg transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Topbar -->
        <header class="min-h-20 py-3 border-b border-white/5 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3 bg-obsidian-900/80 backdrop-blur-md sticky top-0 z-20">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="sidebarOpen = !sidebarOpen" class="lg:hidden p-2 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 hover:text-white transition-colors cursor-pointer" aria-label="Toggle navigation">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl font-bold text-white tracking-tight truncate">@yield('page_title', 'Dashboard')</h1>
                    <p class="text-xs text-slate-400 mt-0.5 truncate">@yield('page_subtitle', 'Executive telemetry and platform controls')</p>
                </div>
            </div>
        </header>

        <!-- Flash Messages -->
        @if(session('success'))
            <div class="mx-4 sm:mx-6 lg:mx-8 mt-4 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="mx-4 sm:mx-6 lg:mx-8 mt-4 p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Main Body -->
        <main class="p-4 sm:p-6 lg:p-8 flex-1 overflow-y-auto">
            @yield('content')
        </main>
    </div>

    <!-- ============================================================== -->
    <!-- SHADCN-STYLE ALERT DIALOG & TOAST NOTIFICATION SYSTEM         -->
    <!-- ============================================================== -->
    <!-- 1. ShadCN Confirm Dialog Modal -->
    <div x-data="shadcnModalComponent()" 
         x-on:shadcn-confirm-open.window="openModal($event.detail)"
         x-cloak>
        <template x-teleport="body">
            <div x-show="isOpen" 
                 class="fixed inset-0 z-9999 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0">
                
                <div x-show="isOpen"
                     @click.away="handleCancel()"
                     @keydown.escape.window="handleCancel()"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                     x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                     class="w-full max-w-md rounded-2xl bg-white dark:bg-obsidian-900 border border-slate-200/90 dark:border-white/10 p-6 shadow-2xl relative text-left">
                     
                     <div class="flex items-start justify-between mb-4">
                         <div class="w-11 h-11 rounded-xl flex items-center justify-center border shadow-xs"
                              :class="{
                                  'bg-rose-50 text-rose-600 border-rose-200 dark:bg-rose-500/15 dark:text-rose-400 dark:border-rose-500/30': variant === 'destructive',
                                  'bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-400 dark:border-emerald-500/30': variant === 'success',
                                  'bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-500/15 dark:text-blue-400 dark:border-blue-500/30': variant === 'info'
                              }">
                              <template x-if="variant === 'destructive'">
                                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                              </template>
                              <template x-if="variant === 'success'">
                                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                              </template>
                              <template x-if="variant === 'info'">
                                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                              </template>
                         </div>
                         <button type="button" @click="handleCancel()" class="text-slate-400 hover:text-slate-600 dark:hover:text-white p-1 rounded-lg text-lg leading-none cursor-pointer">&times;</button>
                     </div>

                     <h3 class="text-base font-bold text-slate-900 dark:text-white tracking-tight" x-text="title"></h3>
                     <p class="mt-2 text-xs text-slate-500 dark:text-slate-400 leading-relaxed" x-text="message"></p>

                     <div class="mt-6 flex items-center justify-end gap-2.5">
                         <button type="button" @click="handleCancel()" 
                                 class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 border border-slate-200 dark:border-white/10 transition-colors cursor-pointer"
                                 x-text="cancelText"></button>
                         <button type="button" @click="handleConfirm()" 
                                 class="px-4 py-2 rounded-xl text-xs font-bold text-white transition-all shadow-sm cursor-pointer"
                                 :class="{
                                     'bg-rose-600 hover:bg-rose-500 shadow-rose-600/20': variant === 'destructive',
                                     'bg-emerald-600 hover:bg-emerald-500 shadow-emerald-600/20': variant === 'success',
                                     'bg-blue-600 hover:bg-blue-500 shadow-blue-600/20': variant === 'info'
                                 }"
                                 x-text="confirmText"></button>
                     </div>
                </div>
            </div>
        </template>
    </div>

    <!-- 2. ShadCN Toast Container -->
    <div x-data="shadcnToastComponent()" 
         x-on:shadcn-toast-push.window="addToast($event.detail)"
         x-cloak
         class="fixed top-5 right-5 z-10000 flex flex-col gap-2.5 max-w-sm w-full pointer-events-none">
        <template x-for="t in toasts" :key="t.id">
            <div class="pointer-events-auto w-full p-4 rounded-2xl border shadow-xl bg-white dark:bg-obsidian-900/95 backdrop-blur-md flex items-start gap-3.5 transform transition-all duration-200"
                 :class="{
                     'border-emerald-200 dark:border-emerald-500/30 text-emerald-950 dark:text-emerald-100 shadow-emerald-500/5': t.type === 'success',
                     'border-rose-200 dark:border-rose-500/30 text-rose-950 dark:text-rose-100 shadow-rose-500/5': t.type === 'error',
                     'border-blue-200 dark:border-blue-500/30 text-blue-950 dark:text-blue-100 shadow-blue-500/5': t.type === 'info'
                 }">
                 <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 border shadow-2xs"
                      :class="{
                          'bg-emerald-50 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border-emerald-200/60 dark:border-emerald-500/30': t.type === 'success',
                          'bg-rose-50 dark:bg-rose-500/20 text-rose-600 dark:text-rose-400 border-rose-200/60 dark:border-rose-500/30': t.type === 'error',
                          'bg-blue-50 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400 border-blue-200/60 dark:border-blue-500/30': t.type === 'info'
                      }">
                     <template x-if="t.type === 'success'">
                         <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                     </template>
                     <template x-if="t.type === 'error'">
                         <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                     </template>
                     <template x-if="t.type === 'info'">
                         <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                     </template>
                 </div>
                 <div class="flex-1 min-w-0 pt-0.5">
                     <div class="text-xs font-bold leading-tight" x-text="t.title"></div>
                     <div class="text-[11px] opacity-80 mt-1 leading-relaxed wrap-break-word" x-text="t.message"></div>
                 </div>
                 <button type="button" @click="removeToast(t.id)" class="text-slate-400 hover:text-slate-600 dark:hover:text-white text-sm cursor-pointer p-0.5">&times;</button>
            </div>
        </template>
    </div>

    <!-- Theme & ShadCN Modal Controller Script -->
    <script>
    function toggleAdminTheme() {
        const isDark = document.documentElement.classList.contains('dark');
        if (isDark) {
            document.documentElement.classList.remove('dark');
            document.documentElement.classList.add('light');
            try { localStorage.setItem('admin_theme', 'light'); } catch(e) {}
            syncThemeVisuals('light');
        } else {
            document.documentElement.classList.add('dark');
            document.documentElement.classList.remove('light');
            try { localStorage.setItem('admin_theme', 'dark'); } catch(e) {}
            syncThemeVisuals('dark');
        }
    }

    function syncThemeVisuals(theme) {
        const sunIcons = document.querySelectorAll('.theme-icon-sun');
        const moonIcons = document.querySelectorAll('.theme-icon-moon');
        const labels = document.querySelectorAll('.theme-toggle-label');

        if (theme === 'light') {
            sunIcons.forEach(el => el.classList.add('hidden'));
            moonIcons.forEach(el => el.classList.remove('hidden'));
            labels.forEach(el => el.innerText = 'Dark Mode');
        } else {
            sunIcons.forEach(el => el.classList.remove('hidden'));
            moonIcons.forEach(el => el.classList.add('hidden'));
            labels.forEach(el => el.innerText = 'Light Mode');
        }
    }

    function shadcnModalComponent() {
        return {
            isOpen: false,
            title: 'Confirm Action',
            message: 'Are you sure you want to proceed?',
            confirmText: 'Confirm',
            cancelText: 'Cancel',
            variant: 'destructive',
            resolveCallback: null,
            openModal(detail) {
                this.title = detail.title || 'Confirm Action';
                this.message = detail.message || 'Are you sure you want to proceed?';
                this.confirmText = detail.confirmText || 'Confirm';
                this.cancelText = detail.cancelText || 'Cancel';
                this.variant = detail.variant || 'destructive';
                this.resolveCallback = detail.resolve;
                this.isOpen = true;
            },
            handleConfirm() {
                this.isOpen = false;
                if (this.resolveCallback) this.resolveCallback(true);
            },
            handleCancel() {
                this.isOpen = false;
                if (this.resolveCallback) this.resolveCallback(false);
            }
        };
    }

    function shadcnToastComponent() {
        return {
            toasts: [],
            addToast(detail) {
                const id = Date.now() + Math.random().toString(36).substr(2, 4);
                this.toasts.push({
                    id,
                    type: detail.type || 'info',
                    title: detail.title || (detail.type === 'success' ? 'Success' : detail.type === 'error' ? 'Error' : 'Notice'),
                    message: detail.message || ''
                });
                setTimeout(() => this.removeToast(id), 5000);
            },
            removeToast(id) {
                this.toasts = this.toasts.filter(t => t.id !== id);
            }
        };
    }

    window.shadcnConfirm = function(opts) {
        return new Promise((resolve) => {
            window.dispatchEvent(new CustomEvent('shadcn-confirm-open', {
                detail: Object.assign({}, opts, { resolve })
            }));
        });
    };

    window.toast = {
        success(message, title = 'Success') {
            window.dispatchEvent(new CustomEvent('shadcn-toast-push', { detail: { type: 'success', title, message } }));
        },
        error(message, title = 'Error') {
            window.dispatchEvent(new CustomEvent('shadcn-toast-push', { detail: { type: 'error', title, message } }));
        },
        info(message, title = 'Notice') {
            window.dispatchEvent(new CustomEvent('shadcn-toast-push', { detail: { type: 'info', title, message } }));
        }
    };

    // Universal Unobtrusive Handler for data-confirm triggers & automatic upgrade of inline confirm()
    document.addEventListener('click', async function(e) {
        const trigger = e.target.closest('[data-confirm]');
        if (!trigger) return;

        e.preventDefault();
        e.stopPropagation();

        const message = trigger.getAttribute('data-confirm');
        const title = trigger.getAttribute('data-confirm-title') || 
            (message.toLowerCase().includes('delete') ? 'Delete Confirmation' : 
             message.toLowerCase().includes('approve') ? 'Approve Action' : 
             message.toLowerCase().includes('reject') ? 'Reject Action' : 'Confirm Action');
        const variant = trigger.getAttribute('data-confirm-variant') || 
            (message.toLowerCase().includes('delete') || message.toLowerCase().includes('reject') || message.toLowerCase().includes('cancel') ? 'destructive' : 'success');
        const confirmText = trigger.getAttribute('data-confirm-button') || (variant === 'destructive' ? 'Yes, proceed' : 'Confirm');

        const confirmed = await window.shadcnConfirm({
            title,
            message,
            confirmText,
            cancelText: 'Cancel',
            variant
        });

        if (confirmed) {
            const form = trigger.closest('form');
            if (form) {
                // Temporarily bypass confirm and submit
                trigger.removeAttribute('data-confirm');
                if (trigger.type === 'submit') {
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit(trigger);
                    } else {
                        form.submit();
                    }
                } else {
                    form.submit();
                }
            } else if (trigger.tagName === 'A' && trigger.href) {
                window.location.href = trigger.href;
            }
        }
    }, true);

    document.addEventListener('DOMContentLoaded', function() {
        const currentTheme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
        syncThemeVisuals(currentTheme);

        // Automatically upgrade any button or form with onclick/onsubmit containing confirm(
        document.querySelectorAll('[onclick*="confirm("], form[onsubmit*="confirm("]').forEach(el => {
            const attrName = el.hasAttribute('onclick') ? 'onclick' : 'onsubmit';
            const rawCode = el.getAttribute(attrName) || '';
            const match = rawCode.match(/confirm\s*\(\s*(['"])(.*?)\1\s*\)/s);
            if (match && match[2]) {
                el.removeAttribute(attrName);
                const target = el.tagName === 'FORM' ? (el.querySelector('button[type="submit"]') || el) : el;
                target.setAttribute('data-confirm', match[2]);
            }
        });
    });
    </script>

    @stack('scripts')
</body>
</html>
