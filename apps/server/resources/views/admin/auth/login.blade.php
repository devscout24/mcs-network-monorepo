<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Login | MCS Network</title>
    
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800|inter:400,500,600,700|jetbrains-mono:400,500,600,700&display=swap" rel="stylesheet" />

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
        body { 
            background-color: #070a10; 
            font-family: 'Manrope', 'Inter', sans-serif; 
            -webkit-font-smoothing: antialiased;
            transition: background-color 0.2s ease, color 0.2s ease; 
        }
        .glass-panel {
            background: rgba(17, 24, 39, 0.7);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        /* ------------------------------------------------------------- */
        /* LIGHT MODE (Figma & Frontend Design System Aligned)           */
        /* ------------------------------------------------------------- */
        html:not(.dark) body {
            background-color: #f6f8f8 !important; /* Frontend shell canvas */
            color: #111113 !important;           /* Frontend primary text */
        }
        html:not(.dark) .glass-panel {
            background: #ffffff !important;
            border: 1px solid #edf1f3 !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.03) !important;
        }
        html:not(.dark) .text-white {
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
        html:not(.dark) .text-emerald-400 {
            color: #16a34a !important;
        }
        html:not(.dark) .bg-emerald-500\/10,
        html:not(.dark) .bg-emerald-500\/15 {
            background-color: #eaf8ee !important;
            border-color: #bbf7d0 !important;
            color: #16a34a !important;
        }
        html:not(.dark) .bg-obsidian-950,
        html:not(.dark) .bg-obsidian-900,
        html:not(.dark) .bg-obsidian-850 {
            background-color: #ffffff !important;
        }
        html:not(.dark) input {
            background-color: #ffffff !important;
            color: #111113 !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 0.75rem !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02) !important;
        }
        html:not(.dark) input:focus {
            border-color: #16a34a !important;
            outline: 2px solid rgba(22, 163, 74, 0.2) !important;
        }
        html:not(.dark) button[type="submit"] {
            background-color: #16a34a !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            box-shadow: 0 4px 14px rgba(22, 163, 74, 0.25) !important;
        }
        html:not(.dark) button[type="submit"]:hover {
            background-color: #15803d !important;
        }
        html:not(.dark) button[onclick="toggleAdminTheme()"] {
            background-color: #ffffff !important;
            border-color: #edf1f3 !important;
            color: #334155 !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
        }
        html:not(.dark) .border-white\/5,
        html:not(.dark) .border-white\/10 {
            border-color: #edf1f3 !important;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-hidden select-none">

    <!-- Top-Right Theme Toggle Button -->
    <div class="absolute top-6 right-6 z-20">
        <button type="button" 
                onclick="toggleAdminTheme()" 
                title="Toggle Light / Dark mode" 
                class="px-3.5 py-1.5 rounded-xl border border-white/10 dark:border-white/10 bg-white/[0.04] dark:bg-white/[0.04] hover:bg-white/[0.08] text-slate-300 hover:text-white text-xs font-semibold transition-all flex items-center gap-2 cursor-pointer shadow-sm">
            <svg class="theme-icon-sun w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
            </svg>
            <svg class="theme-icon-moon w-4 h-4 text-indigo-500 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
            </svg>
            <span class="theme-toggle-label text-[11px] font-medium">Light Mode</span>
        </button>
    </div>

    <!-- Ambient Lighting -->
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10">


        <div class="glass-panel rounded-3xl p-8 shadow-2xl relative">
            <div class="text-center mb-8">
                <div class="w-14 h-14 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center mx-auto mb-4 text-emerald-400 shadow-lg shadow-emerald-500/10">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Super Admin Portal</h1>
                <p class="text-xs text-slate-400 mt-1.5">Secure authentication for platform administrators</p>
            </div>

            @if(session('error'))
                <div class="mb-4 p-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs font-semibold">
                    {{ session('error') }}
                </div>
            @endif

            @if(session('info'))
                <div class="mb-4 p-3 rounded-xl bg-blue-500/15 border border-blue-500/30 text-blue-300 text-xs font-semibold">
                    {{ session('info') }}
                </div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Operator Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', 'admin@mcsnetwork.co.uk') }}" required
                           class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition-all">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Access Password</label>
                    <input type="password" id="password" name="password" value="Password123!" required
                           class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition-all">
                </div>

                <div class="flex items-center justify-between text-xs text-slate-400">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded accent-emerald-500">
                        Remember session
                    </label>
                </div>

                <button type="submit" class="w-full mt-2 py-3 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 active:scale-[0.99] text-slate-950 font-bold text-sm flex items-center justify-center gap-2 shadow-lg shadow-emerald-500/20 transition-all cursor-pointer">
                    Enter Control Center
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </button>
            </form>

            <div class="mt-6 pt-6 border-t border-white/5 text-center">
                <button type="button" onclick="autofillCredentials()" class="text-xs text-emerald-400 hover:text-emerald-300 flex items-center justify-center gap-1.5 mx-auto font-medium transition-colors cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    Autofill Seeded Admin Credentials
                </button>
            </div>
        </div>

        <div class="text-center text-[11px] text-slate-400 mt-6">
            MCS Network Operations • Secure Admin Platform
        </div>
    </div>

    <script>
        function autofillCredentials() {
            document.getElementById('email').value = 'admin@mcsnetwork.co.uk';
            document.getElementById('password').value = 'Password123!';
        }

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

        document.addEventListener('DOMContentLoaded', function() {
            const currentTheme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
            syncThemeVisuals(currentTheme);
        });
    </script>
</body>
</html>
