<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk — {{ config('app.name', 'SI-JANTUNG') }}</title>
    <link rel="icon" href="{{ asset('images/favicon.png') }}" type="image/png">

    @vite(['resources/css/app.css'])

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
        .login-grid-pattern {
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 28px 28px;
        }
    </style>
</head>
<body class="font-sans antialiased bg-[#F8FAFC] dark:bg-[#090e1a] text-slate-900 dark:text-slate-100 min-h-screen overflow-x-hidden selection:bg-[#FFC000]/30 flex flex-col justify-center items-center px-4 py-10 sm:px-6 relative">

    {{-- Toggle Tema Light/Dark --}}
    <button type="button" id="themeToggle" aria-label="Beralih mode terang atau gelap" title="Beralih Mode Terang / Gelap"
            class="fixed top-4 right-4 sm:top-6 sm:right-6 z-20 inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-[#001F5B] dark:focus:ring-[#FFC000]">
        <svg id="sunIcon" class="hidden w-4 h-4 text-[#FFC000]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
        </svg>
        <svg id="moonIcon" class="w-4 h-4 text-[#001F5B]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
        </svg>
        <span id="themeLabel" class="hidden sm:inline">Gelap</span>
    </button>

    {{-- Asymmetric Split-Card --}}
    <main class="w-full max-w-md lg:max-w-4xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden flex flex-col lg:flex-row">

        {{-- Panel Kiri (Desktop): Identitas Resmi Bappelitbang --}}
        <section class="hidden lg:flex lg:w-[46%] flex-col justify-between relative bg-gradient-to-br from-[#001F5B] via-[#00194a] to-[#001236] text-white p-10 overflow-hidden">
            <div class="absolute inset-0 login-grid-pattern pointer-events-none" aria-hidden="true"></div>
            <div class="absolute inset-x-0 top-0 h-1 bg-[#FFC000]" aria-hidden="true"></div>

            <div class="relative z-10">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-semibold tracking-wider uppercase text-[#FFC000]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#FFC000]"></span>
                    PEMERINTAH KABUPATEN TAPIN
                </div>

                <div class="mt-6 flex items-center gap-3.5">
                    <div class="w-14 h-14 rounded-xl bg-white p-1.5 shadow-sm flex items-center justify-center shrink-0">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo Bappelitbang Kabupaten Tapin" width="44" height="44" class="w-11 h-11 object-contain">
                    </div>
                    <div>
                        <h2 class="text-2xl font-extrabold tracking-tight text-white leading-none">SI-JANTUNG</h2>
                        <p class="mt-1 text-xs font-medium text-[#FFC000]/95 tracking-wide">Bappelitbang Kabupaten Tapin</p>
                    </div>
                </div>

                <p class="mt-5 text-sm leading-relaxed text-slate-200/90">
                    Sistem Informasi Kartu Kendali Anggaran, SPJ Keuangan &amp; Generate Surat Otomatis 
                    Bappelitbang Kabupaten Tapin.
                </p>

                <div class="mt-7 pt-6 border-t border-white/15 space-y-3.5">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex items-center justify-center w-7 h-7 rounded-lg bg-white/10 text-[#FFC000] shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </span>
                        <span class="text-sm text-slate-100/95 leading-snug pt-0.5">Kartu Kendali RKA &amp; Realisasi SIPD</span>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex items-center justify-center w-7 h-7 rounded-lg bg-white/10 text-[#FFC000] shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                            </svg>
                        </span>
                        <span class="text-sm text-slate-100/95 leading-snug pt-0.5">10 Template SPJ Keuangan Siap Cetak A4</span>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex items-center justify-center w-7 h-7 rounded-lg bg-white/10 text-[#FFC000] shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <span class="text-sm text-slate-100/95 leading-snug pt-0.5">Agenda &amp; Generator Surat Dinas (.docx / PDF)</span>
                    </div>
                </div>
            </div>

            <div class="relative z-10 pt-8 mt-8 border-t border-white/10">
                <p class="text-xs text-slate-300/80">&copy; {{ date('Y') }} Bappelitbang Kabupaten Tapin</p>
            </div>
        </section>

        {{-- Panel Kanan: Form Masuk --}}
        <section class="w-full lg:w-[54%] p-6 sm:p-8 lg:p-10 flex flex-col justify-center relative">
            <div class="lg:hidden absolute inset-x-0 top-0 h-1 bg-[#FFC000]" aria-hidden="true"></div>

            {{-- Brand Header Ringkas (Mobile/Tablet) --}}
            <div class="lg:hidden flex items-center gap-3 pb-5 mb-6 border-b border-slate-200 dark:border-slate-800">
                <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 dark:border-slate-700 p-1 flex items-center justify-center shrink-0">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo SI-JANTUNG" width="36" height="36" class="w-9 h-9 object-contain">
                </div>
                <div class="leading-tight">
                    <span class="block text-base font-extrabold tracking-tight text-[#001F5B] dark:text-[#FFC000]">SI-JANTUNG</span>
                    <span class="block text-xs font-medium text-slate-500 dark:text-slate-400">Bappelitbang Kabupaten Tapin</span>
                </div>
            </div>

            <div class="mb-6">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Masuk ke Akun</h1>
                <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">Gunakan nama pengguna dan kata sandi terdaftar Anda.</p>
            </div>

            <x-auth-session-status class="mb-4" :status="session('status')" />

            <form id="loginForm" method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                {{-- Nama Pengguna --}}
                <div>
                    <label for="username" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                        Nama Pengguna
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 dark:text-slate-500">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </span>
                        <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                               placeholder="Masukkan nama pengguna"
                               class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#0b1222] py-2.5 pl-10 pr-4 text-sm text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-[#001F5B] focus:ring-1 focus:ring-[#001F5B] dark:focus:border-[#FFC000] dark:focus:ring-[#FFC000] transition-colors">
                    </div>
                    <x-input-error :messages="$errors->get('username')" class="mt-1.5 text-xs" />
                </div>

                {{-- Kata Sandi --}}
                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                        Kata Sandi
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 dark:text-slate-500">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </span>
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                               placeholder="Masukkan kata sandi"
                               class="block w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#0b1222] py-2.5 pl-10 pr-11 text-sm text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-[#001F5B] focus:ring-1 focus:ring-[#001F5B] dark:focus:border-[#FFC000] dark:focus:ring-[#FFC000] transition-colors">
                        <button type="button" id="togglePassword" aria-label="Tampilkan kata sandi" aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-700 dark:text-slate-500 dark:hover:text-slate-200 transition-colors focus:outline-none">
                            <svg id="eyeOpenIcon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg id="eyeClosedIcon" class="hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                    <p id="capsLockWarning" class="hidden mt-1.5 items-center gap-1.5 text-xs font-medium text-amber-600 dark:text-amber-400" role="status">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                        <span>Caps Lock sedang aktif</span>
                    </p>
                    <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs" />
                </div>

                {{-- Ingat Saya & Lupa Kata Sandi --}}
                <div class="flex items-center justify-between gap-3 pt-0.5">
                    <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input id="remember_me" type="checkbox" name="remember"
                               class="h-4 w-4 rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-[#0b1222] text-[#001F5B] dark:text-[#FFC000] focus:ring-[#001F5B] dark:focus:ring-[#FFC000] focus:ring-offset-0 cursor-pointer">
                        <span class="text-sm text-slate-600 dark:text-slate-400">Ingat saya</span>
                    </label>

                    <button type="button" id="openForgotModal"
                            class="text-sm font-medium text-[#001F5B] hover:text-[#001744] dark:text-[#FFC000] dark:hover:text-[#ffd043] transition-colors focus:outline-none focus:underline">
                        Lupa kata sandi?
                    </button>
                </div>

                {{-- Tombol Submit --}}
                <div class="pt-1">
                    <button type="submit" id="submitBtn"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-bold bg-[#001F5B] hover:bg-[#001744] text-white dark:bg-[#FFC000] dark:hover:bg-[#e6ac00] dark:text-[#001F5B] shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#001F5B] dark:focus:ring-[#FFC000] dark:focus:ring-offset-[#0f172a] disabled:opacity-75 disabled:cursor-not-allowed">
                        <svg id="submitSpinner" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span id="submitText">Masuk ke SI-JANTUNG</span>
                    </button>
                </div>

                {{-- Footer Form --}}
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 text-center">
                    <a href="/" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-[#001F5B] dark:text-slate-400 dark:hover:text-[#FFC000] transition-colors">
                        &larr; Kembali ke Halaman Utama
                    </a>
                </div>
            </form>
        </section>
    </main>

    {{-- Modal Lupa Kata Sandi --}}
    <div id="forgotPasswordModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="forgotModalTitle">
        <div id="forgotModalBackdrop" class="fixed inset-0 bg-slate-900/60 dark:bg-black/75"></div>

        <div class="relative z-10 w-full max-w-sm bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-2xl shadow-lg overflow-hidden">
            <div class="h-1 bg-[#FFC000]"></div>
            <div class="p-6 sm:p-7 text-center relative">
                <button type="button" data-close-forgot aria-label="Tutup modal"
                        class="absolute top-4 right-4 inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition-colors focus:outline-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>

                <div class="w-12 h-12 mx-auto rounded-xl bg-[#001F5B]/10 dark:bg-[#FFC000]/15 text-[#001F5B] dark:text-[#FFC000] flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>

                <h3 id="forgotModalTitle" class="text-lg font-bold text-slate-900 dark:text-slate-100">Lupa Kata Sandi?</h3>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Untuk mengatur ulang kata sandi akun Anda, silakan hubungi administrator
                    <span class="font-bold text-[#001F5B] dark:text-[#FFC000]">ADMIN IBNU</span>.
                </p>

                <button type="button" data-close-forgot
                        class="mt-6 w-full rounded-xl px-4 py-2.5 text-sm font-semibold bg-[#001F5B] hover:bg-[#001744] text-white dark:bg-[#FFC000] dark:hover:bg-[#e6ac00] dark:text-[#001F5B] transition-colors">
                    Mengerti, Tutup
                </button>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const $ = (id) => document.getElementById(id);
            const sun = $('sunIcon'), moon = $('moonIcon'), themeLbl = $('themeLabel');
            const syncThemeUI = () => {
                const dark = document.documentElement.classList.contains('dark');
                if (sun) sun.classList.toggle('hidden', !dark);
                if (moon) moon.classList.toggle('hidden', dark);
                if (themeLbl) themeLbl.textContent = dark ? 'Terang' : 'Gelap';
            };
            syncThemeUI();
            $('themeToggle')?.addEventListener('click', () => {
                const dark = document.documentElement.classList.toggle('dark');
                try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}
                syncThemeUI();
            });

            const pwd = $('password'), togglePwd = $('togglePassword'), caps = $('capsLockWarning');
            togglePwd?.addEventListener('click', () => {
                const show = pwd.type === 'password';
                pwd.type = show ? 'text' : 'password';
                $('eyeOpenIcon').classList.toggle('hidden', show);
                $('eyeClosedIcon').classList.toggle('hidden', !show);
                togglePwd.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                togglePwd.setAttribute('aria-pressed', String(show));
            });
            const checkCaps = (e) => { const on = !!(e.getModifierState && e.getModifierState('CapsLock')); caps?.classList.toggle('hidden', !on); caps?.classList.toggle('flex', on); };
            pwd?.addEventListener('keydown', checkCaps);
            pwd?.addEventListener('keyup', checkCaps);
            pwd?.addEventListener('blur', () => { caps?.classList.add('hidden'); caps?.classList.remove('flex'); });

            const modal = $('forgotPasswordModal'), openBtn = $('openForgotModal');
            const setModal = (open) => { modal?.classList.toggle('hidden', !open); if (!open) openBtn?.focus(); };
            openBtn?.addEventListener('click', () => setModal(true));
            $('forgotModalBackdrop')?.addEventListener('click', () => setModal(false));
            document.querySelectorAll('[data-close-forgot]').forEach((el) => el.addEventListener('click', () => setModal(false)));
            if (!window.__sijantungLoginEsc) {
                window.__sijantungLoginEsc = true;
                document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { const m = $('forgotPasswordModal'); if (m && !m.classList.contains('hidden')) { m.classList.add('hidden'); $('openForgotModal')?.focus(); } } });
            }

            $('loginForm')?.addEventListener('submit', () => {
                const btn = $('submitBtn'); if (!btn || btn.disabled) return;
                btn.disabled = true; $('submitSpinner')?.classList.remove('hidden'); $('submitText').textContent = 'Memverifikasi...';
            });
        })();
    </script>
</body>
</html>
