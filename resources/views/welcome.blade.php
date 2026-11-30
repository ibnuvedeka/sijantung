<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'SI-JANTUNG') }} — Portal</title>
    <meta name="description" content="SI-JANTUNG — Platform cerdas untuk mengelola Surat Undangan, Surat Keluar, SPJ, dan Kwitansi Belanja Bappelitbang Kabupaten Tapin secara otomatis, cepat, dan efisien.">
    <link rel="icon" href="{{ asset('images/favicon.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700,800,900&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <script>
        window.applySijantungTheme = function() {
            try {
                var t = localStorage.getItem('theme');
                if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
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
            --livewire-progress-bar-color: #FFC000 !important;
        }
        #nprogress .bar { background: #FFC000 !important; }
        #nprogress .peg { box-shadow: 0 0 10px #FFC000, 0 0 5px #FFC000 !important; }
        #nprogress .spinner-icon { border-top-color: #FFC000 !important; border-left-color: #FFC000 !important; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#F8FAFC] dark:bg-[#090e1a] text-slate-800 dark:text-slate-100 font-[Inter] text-base antialiased"
      x-data="{
          isDark: document.documentElement.classList.contains('dark'),
          toggleTheme() {
              this.isDark = !this.isDark;
              if (this.isDark) {
                  document.documentElement.classList.add('dark');
                  localStorage.setItem('theme', 'dark');
              } else {
                  document.documentElement.classList.remove('dark');
                  localStorage.setItem('theme', 'light');
              }
          },
          searchQuery: '',
          modules: [
              { name: 'Data Surat', tag: 'Data Surat', url: '{{ auth()->check() ? route("surat.index") : route("login") }}' },
              { name: 'Kartu Kendali SPJ', tag: 'Kartu Kendali SPJ', url: '{{ auth()->check() ? route("kartukendali.index") : route("login") }}' },
              { name: 'Pemotong PDF RKPD', tag: 'Pemotong PDF RKPD', url: '{{ auth()->check() ? route("rkpd.preview") : route("login") }}' },
              { name: 'Template Keuangan', tag: 'Template Keuangan', url: '{{ auth()->check() ? route("template_keuangan.index") : route("login") }}' },
          ],
          get filteredModules() {
              if (!this.searchQuery) return this.modules;
              return this.modules.filter(m => m.name.toLowerCase().includes(this.searchQuery.toLowerCase()));
          }
      }">

    {{-- ============================================================ --}}
    {{-- NAVBAR                                                        --}}
    {{-- ============================================================ --}}
    <nav class="sticky top-0 z-50 bg-white/80 dark:bg-[#0f172a]/80 backdrop-blur-xl border-b border-slate-200/80 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            {{-- Left: Brand --}}
            <a href="/" wire:navigate class="flex items-center gap-2.5 shrink-0">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-7 h-7 object-contain">
                <div class="leading-tight">
                    <span class="font-extrabold text-sm tracking-wide text-[#001F5B] dark:text-[#FFC000]">SI-JANTUNG</span>
                    <span class="hidden sm:block text-[10px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Bappelitbang Tapin</span>
                </div>
            </a>

            {{-- Center: Section anchors --}}
            <div class="hidden md:flex items-center gap-6">
                <a href="#fitur" class="text-sm font-medium text-slate-600 dark:text-slate-300 hover:text-[#001F5B] dark:hover:text-[#FFC000] transition-colors">Fitur Utama</a>
                <a href="#statistik" class="text-sm font-medium text-slate-600 dark:text-slate-300 hover:text-[#001F5B] dark:hover:text-[#FFC000] transition-colors">Statistik</a>
                <a href="#layanan" class="text-sm font-medium text-slate-600 dark:text-slate-300 hover:text-[#001F5B] dark:hover:text-[#FFC000] transition-colors">Layanan</a>
            </div>

            {{-- Right: Theme + Auth --}}
            <div class="flex items-center gap-3 shrink-0">
                {{-- Theme Toggle Pill --}}
                <button type="button" @click="toggleTheme()" class="p-2 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-[#FFC000] hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors" title="Beralih Mode Gelap/Terang">
                    <svg x-show="isDark" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <svg x-show="!isDark" class="w-5 h-5 text-[#001F5B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                </button>

                @auth
                    <a href="{{ route('dashboard') }}" wire:navigate class="hidden sm:inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-slate-950 bg-[#FFC000] hover:bg-[#e6ac00] rounded-xl transition-colors shadow-xs">
                        Dashboard
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    </a>
                @else
                    <a href="{{ route('login') }}" wire:navigate class="text-sm font-medium text-slate-600 dark:text-slate-300 hover:text-[#001F5B] dark:hover:text-[#FFC000] transition-colors">Masuk</a>
                    <a href="{{ route('login') }}" wire:navigate class="hidden sm:inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-slate-950 bg-[#FFC000] hover:bg-[#e6ac00] rounded-xl transition-colors shadow-xs">
                        Masuk ke Portal
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <main>
        {{-- ============================================================ --}}
        {{-- HERO SECTION (3-column asymmetric)                            --}}
        {{-- ============================================================ --}}
        <section id="fitur" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">

                {{-- Left: Visual showcase card --}}
                <div class="hidden lg:block lg:col-span-3">
                    <div class="bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
                        <div class="aspect-[4/3] rounded-xl bg-gradient-to-br from-blue-50 to-amber-50 dark:from-slate-800 dark:to-slate-900 flex items-center justify-center">
                            <img src="{{ asset('images/logo.png') }}" alt="Preview" class="w-16 h-16 object-contain opacity-60">
                        </div>
                        <div class="mt-4">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold bg-[#001F5B]/10 dark:bg-[#FFC000]/10 text-[#001F5B] dark:text-[#FFC000] rounded-lg">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#FFC000]"></span>
                                SI-JANTUNG v{{ Illuminate\Foundation\Application::VERSION }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Center: Hero content --}}
                <div class="lg:col-span-6 text-center">
                    <div class="inline-flex items-center gap-2 px-4 py-1.5 mb-6 text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200/60 dark:border-emerald-800 rounded-full">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Monitoring & Administrasi Keuangan Daerah
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#001F5B] dark:text-slate-50 tracking-tight leading-tight">
                        SI-JANTUNG<br>
                        <span class="text-[#FFC000]">BAPPELITBANG TAPIN</span>
                    </h1>

                    <p class="mt-5 text-base sm:text-lg text-slate-500 dark:text-slate-400 max-w-xl mx-auto leading-relaxed">
                        Platform digital terintegrasi untuk manajemen surat menyurat, monitoring SIPD RKA, dan pengendalian kartu kendali SPJ di lingkungan Bappelitbang Kabupaten Tapin.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                        <a href="#layanan" class="inline-flex items-center gap-2 px-6 py-3 text-sm font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors shadow-xs">
                            Jelajahi Layanan
                        </a>
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" wire:navigate class="inline-flex items-center gap-2 px-6 py-3 text-sm font-semibold text-slate-950 bg-[#FFC000] hover:bg-[#e6ac00] rounded-xl transition-colors shadow-xs">
                            Masuk ke Portal
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                        </a>
                    </div>
                </div>

                {{-- Right: Institutional card --}}
                <div class="hidden lg:block lg:col-span-3">
                    <div class="bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs text-center">
                        <img src="{{ asset('images/logotapin.png') }}" alt="Logo Kabupaten Tapin" class="w-20 h-20 mx-auto object-contain mb-4">
                        <div class="text-sm font-bold text-[#001F5B] dark:text-[#FFC000]">Pemerintah Kab. Tapin</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">Badan Perencanaan Pembangunan, Penelitian dan Pengembangan</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- 4-CARD KPI SUMMARY GRID                                       --}}
        {{-- ============================================================ --}}
        <section id="statistik" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                {{-- Total Arsip Surat --}}
                <div class="relative bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
                    <div class="absolute top-5 right-5 w-2.5 h-2.5 rounded-full bg-blue-500"></div>
                    <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    </div>
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Arsip Surat</div>
                    <div class="text-3xl font-extrabold text-[#001F5B] dark:text-slate-100 mt-1">{{ number_format($totalSurat) }}</div>
                    <div class="text-xs text-slate-400 dark:text-slate-500 mt-1">Arsip surat masuk & keluar</div>
                </div>

                {{-- Pengguna Aktif --}}
                <div class="relative bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
                    <div class="absolute top-5 right-5 w-2.5 h-2.5 rounded-full bg-emerald-500"></div>
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </div>
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Pengguna Aktif</div>
                    <div class="text-3xl font-extrabold text-[#001F5B] dark:text-slate-100 mt-1">{{ number_format($totalUsers) }}</div>
                    <div class="text-xs text-slate-400 dark:text-slate-500 mt-1">Pengguna terdaftar</div>
                </div>

                {{-- Dokumen RKPD --}}
                <div class="relative bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
                    <div class="absolute top-5 right-5 w-2.5 h-2.5 rounded-full bg-purple-500"></div>
                    <div class="w-11 h-11 rounded-xl bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                    </div>
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Dokumen RKPD</div>
                    <div class="text-3xl font-extrabold text-[#001F5B] dark:text-slate-100 mt-1">{{ number_format($totalRkpd) }}</div>
                    <div class="text-xs text-slate-400 dark:text-slate-500 mt-1">File PDF tersedia</div>
                </div>

                {{-- Transaksi Kartu Kendali --}}
                <div class="relative bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
                    <div class="absolute top-5 right-5 w-2.5 h-2.5 rounded-full bg-amber-500"></div>
                    <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    </div>
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Transaksi Kartu Kendali</div>
                    <div class="text-3xl font-extrabold text-[#001F5B] dark:text-slate-100 mt-1">{{ number_format($totalTransaksi) }}</div>
                    <div class="text-xs text-slate-400 dark:text-slate-500 mt-1">Total realisasi SPJ</div>
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- 2-COLUMN DIRECTORY & QUICK LINKS                              --}}
        {{-- ============================================================ --}}
        <section id="layanan" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Left: Search & Tags --}}
                <div class="bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs">
                    <div class="text-sm font-bold text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider mb-4">Cari Layanan & Arsip</div>
                    <div class="relative mb-4">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="text" x-model="searchQuery" placeholder="Ketik nama modul atau layanan..." class="block w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                    <div class="flex flex-wrap gap-2 mb-5">
                        <button type="button" @click="searchQuery = searchQuery === 'Data Surat' ? '' : 'Data Surat'" class="px-3.5 py-1.5 text-xs font-medium bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200/60 dark:border-blue-800 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors">Data Surat</button>
                        <button type="button" @click="searchQuery = searchQuery === 'Kartu Kendali' ? '' : 'Kartu Kendali'" class="px-3.5 py-1.5 text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800 rounded-lg hover:bg-emerald-100 dark:hover:bg-emerald-900/50 transition-colors">Kartu Kendali SPJ</button>
                        <button type="button" @click="searchQuery = searchQuery === 'RKPD' ? '' : 'RKPD'" class="px-3.5 py-1.5 text-xs font-medium bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 border border-purple-200/60 dark:border-purple-800 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors">Pemotong PDF RKPD</button>
                        <button type="button" @click="searchQuery = searchQuery === 'Template Keuangan' ? '' : 'Template Keuangan'" class="px-3.5 py-1.5 text-xs font-medium bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200/60 dark:border-amber-800 rounded-lg hover:bg-amber-100 dark:hover:bg-amber-900/50 transition-colors">Template Keuangan</button>
                    </div>
                    <div class="space-y-2">
                        <template x-for="mod in filteredModules" :key="mod.name">
                            <a :href="mod.url" wire:navigate class="flex items-center justify-between px-4 py-3 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/50 dark:border-slate-700/50 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors group">
                                <span class="text-sm font-medium text-slate-700 dark:text-slate-200 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors" x-text="mod.name"></span>
                                <svg class="w-4 h-4 text-slate-400 group-hover:text-[#FFC000] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </template>
                    </div>
                </div>

                {{-- Right: Quick access cards --}}
                <div class="space-y-4">
                    <a href="{{ auth()->check() ? route('surat.index') : route('login') }}" wire:navigate class="flex items-center gap-4 p-5 bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors group">
                        <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold text-sm text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors">Manajemen Surat</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Arsip surat masuk, keluar, dan undangan</div>
                        </div>
                        <span class="text-slate-400 group-hover:text-[#FFC000] transition-colors text-lg">→</span>
                    </a>

                    <a href="{{ auth()->check() ? route('kartukendali.index') : route('login') }}" wire:navigate class="flex items-center gap-4 p-5 bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors group">
                        <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold text-sm text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors">Kartu Kendali SPJ</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Monitoring SIPD RKA & realisasi belanja</div>
                        </div>
                        <span class="text-slate-400 group-hover:text-[#FFC000] transition-colors text-lg">→</span>
                    </a>

                    <a href="{{ auth()->check() ? route('rkpd.preview') : route('login') }}" wire:navigate class="flex items-center gap-4 p-5 bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors group">
                        <div class="w-11 h-11 rounded-xl bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold text-sm text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors">Smart Preview RKPD</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Preview & potong dokumen RKPD</div>
                        </div>
                        <span class="text-slate-400 group-hover:text-[#FFC000] transition-colors text-lg">→</span>
                    </a>
                </div>
            </div>
        </section>
    </main>

    {{-- ============================================================ --}}
    {{-- FOOTER                                                        --}}
    {{-- ============================================================ --}}
    <footer class="border-t border-slate-200/80 dark:border-slate-800 bg-white/50 dark:bg-[#0f172a]/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 text-center">
            <p class="text-sm text-slate-500 dark:text-slate-400">
                © {{ date('Y') }} Pemerintah Kabupaten Tapin — Badan Perencanaan Pembangunan, Penelitian dan Pengembangan
            </p>
        </div>
    </footer>

    @livewireScripts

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
