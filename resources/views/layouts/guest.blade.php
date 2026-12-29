<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'SI-JANTUNG') }}</title>
    <link rel="icon" href="{{ asset('images/favicon.png') }}" type="image/png">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <script>
        window.applySijantungTheme = function() {
            try {
                var theme = localStorage.getItem('theme');
                if (theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
                var custom = JSON.parse(localStorage.getItem('sijantung_custom_theme') || '{}');
                if (custom.accent) document.documentElement.style.setProperty('--accent-primary', custom.accent);
                if (custom.sidebar) document.documentElement.style.setProperty('--sidebar-bg', custom.sidebar);
            } catch(e) {}
        };
        window.applySijantungTheme();
    </script>

    <style>
        :root {
            --accent-primary: #001F5B;
            --livewire-progress-bar-color: #FFC000 !important;
        }
        .dark {
            --accent-primary: #FFC000;
        }
        #nprogress .bar { background: #FFC000 !important; }
        #nprogress .peg { box-shadow: 0 0 10px #FFC000, 0 0 5px #FFC000 !important; }
        #nprogress .spinner-icon { border-top-color: #FFC000 !important; border-left-color: #FFC000 !important; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="font-sans antialiased bg-[#F8FAFC] dark:bg-[#090e1a] text-slate-900 dark:text-slate-100 min-h-screen overflow-x-hidden selection:bg-[#FFC000]/30 flex flex-col justify-center items-center px-4 py-10 relative">

    {{-- Theme Toggle --}}
    <button type="button" id="guestThemeToggle" aria-label="Ganti tema tampilan" title="Ganti Mode Terang / Gelap"
            class="fixed top-4 right-4 z-20 inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 text-[#001F5B] dark:text-[#FFC000] hover:bg-slate-100 dark:hover:bg-slate-800 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-[#001F5B] dark:focus:ring-[#FFC000]">
        <svg id="guestSunIcon" class="hidden w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
        <svg id="guestMoonIcon" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
    </button>

    <div class="w-full max-w-md flex flex-col items-center">
        <a href="/" class="flex items-center gap-3 mb-6 group">
            <div class="w-12 h-12 rounded-xl bg-white border border-slate-200 dark:border-slate-700 p-1.5 shadow-sm flex items-center justify-center shrink-0">
                <img src="{{ asset('images/logo.png') }}" alt="Logo SI-JANTUNG" width="40" height="40" class="w-9 h-9 object-contain">
            </div>
            <div class="leading-tight">
                <span class="block text-lg font-extrabold tracking-tight text-[#001F5B] dark:text-[#FFC000]">SI-JANTUNG</span>
                <span class="block text-xs font-medium text-slate-500 dark:text-slate-400">Bappelitbang Kabupaten Tapin</span>
            </div>
        </a>

        <div class="w-full bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="h-1 bg-[#FFC000]"></div>
            <div class="px-6 py-7 sm:px-8">
                {{ $slot }}
            </div>
        </div>

        <p class="mt-6 text-xs text-slate-500 dark:text-slate-400 text-center">
            &copy; {{ date('Y') }} Bappelitbang Kabupaten Tapin
        </p>
    </div>

    @livewireScripts

    <script>
        (function() {
            var btn = document.getElementById('guestThemeToggle');
            var sun = document.getElementById('guestSunIcon');
            var moon = document.getElementById('guestMoonIcon');
            function syncIcon() {
                var dark = document.documentElement.classList.contains('dark');
                if (sun) sun.classList.toggle('hidden', !dark);
                if (moon) moon.classList.toggle('hidden', dark);
            }
            syncIcon();
            if (btn) {
                btn.addEventListener('click', function() {
                    var dark = document.documentElement.classList.toggle('dark');
                    try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch(e) {}
                    syncIcon();
                });
            }
        })();
    </script>

    <script data-navigate-once>
        if (!window.__sijantungThemeListenerAdded) {
            window.__sijantungThemeListenerAdded = true;
            document.addEventListener('alpine:navigating', (e) => {
                if (e.detail && typeof e.detail.onSwap === 'function') {
                    e.detail.onSwap(() => {
                        if (typeof window.applySijantungTheme === 'function') window.applySijantungTheme();
                    });
                }
            });
            document.addEventListener('livewire:navigated', () => {
                if (typeof window.applySijantungTheme === 'function') window.applySijantungTheme();
            });
        }
    </script>
</body>
</html>
