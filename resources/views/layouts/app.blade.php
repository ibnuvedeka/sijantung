<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'SIJANTUNG') }}</title>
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
            --sidebar-bg: #ffffff;
            --livewire-progress-bar-color: #FFC000 !important;
        }
        .dark {
            --accent-primary: #FFC000;
            --sidebar-bg: #0f172a;
        }
        #nprogress .bar { background: #FFC000 !important; }
        #nprogress .peg { box-shadow: 0 0 10px #FFC000, 0 0 5px #FFC000 !important; }
        #nprogress .spinner-icon { border-top-color: #FFC000 !important; border-left-color: #FFC000 !important; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#F8FAFC] dark:bg-[#090e1a] text-slate-800 dark:text-slate-100 font-sans text-base antialiased" 
      x-data="{ 
          mobileOpen: false, 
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
          }
      }">
    @php
        $sidebarMenus = collect();
        if (auth()->check()) {
            $userRoleIds = auth()->user()->roles->pluck('id')->sort()->values();
            if ($userRoleIds->isNotEmpty()) {
                $menuCacheVer = \Illuminate\Support\Facades\Cache::get('sijantung_menu_cache_ver', 1);
                $menuCacheKey = 'sijantung_sidebar_menus_v' . $menuCacheVer . '_' . $userRoleIds->implode('_');
                $loadMenuTree = function () use ($userRoleIds): array {
                    $serializeMenu = function ($item) use (&$serializeMenu): array {
                        return [
                            'id' => $item->id,
                            'name' => $item->name,
                            'path' => $item->path,
                            'icon_name' => $item->icon_name,
                            'order' => (int) $item->order,
                            'children' => $item->relationLoaded('children')
                                ? $item->children->map($serializeMenu)->values()->all()
                                : [],
                        ];
                    };

                    return \App\Models\Menu::whereNull('parent_id')
                        ->whereHas('roles', function ($q) use ($userRoleIds) {
                            $q->whereIn('roles.id', $userRoleIds);
                        })
                        ->with(['children' => function ($q) use ($userRoleIds) {
                            $q->whereHas('roles', function ($qr) use ($userRoleIds) {
                                $qr->whereIn('roles.id', $userRoleIds);
                            })->with(['children' => function ($qc) use ($userRoleIds) {
                                $qc->whereHas('roles', function ($qcr) use ($userRoleIds) {
                                    $qcr->whereIn('roles.id', $userRoleIds);
                                })->orderBy('order');
                            }])->orderBy('order');
                        }])
                        ->orderBy('order')
                        ->get()
                        ->map($serializeMenu)
                        ->values()
                        ->all();
                };

                $cachedMenuTree = \Illuminate\Support\Facades\Cache::remember($menuCacheKey, 3600, $loadMenuTree);
                if (!is_array($cachedMenuTree)) {
                    $cachedMenuTree = $loadMenuTree();
                    \Illuminate\Support\Facades\Cache::put($menuCacheKey, $cachedMenuTree, 3600);
                }

                $hydrateMenu = function (array $item) use (&$hydrateMenu): object {
                    return (object) [
                        'id' => $item['id'] ?? null,
                        'name' => $item['name'] ?? '',
                        'path' => $item['path'] ?? '#',
                        'icon_name' => $item['icon_name'] ?? null,
                        'order' => (int) ($item['order'] ?? 0),
                        'children' => collect($item['children'] ?? [])->map($hydrateMenu),
                    ];
                };
                $sidebarMenus = collect($cachedMenuTree)->map($hydrateMenu);
            }
        }
    @endphp

    <div class="flex h-screen overflow-hidden">
        {{-- Desktop Sidebar --}}
        <aside class="hidden md:flex flex-col w-64 border-r border-slate-200 dark:border-slate-800 bg-white dark:bg-[#0f172a] shrink-0" style="background-color: var(--sidebar-bg);">
            <div class="h-16 border-b border-slate-200 dark:border-slate-800 px-4 flex items-center justify-between shrink-0">
                <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-6 h-6 object-contain">
                    <span class="font-extrabold text-sm tracking-wide text-[#001F5B] dark:text-[#FFC000]">SI-JANTUNG</span>
                </a>
                <span class="w-2.5 h-2.5 rounded-full bg-[#FFC000]"></span>
            </div>

            <nav class="flex-1 overflow-y-auto p-3.5 space-y-1">
                <div class="px-3 py-1.5 text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Navigasi</div>
                @php $prevMenuOrder = null; @endphp
                @forelse($sidebarMenus as $menu)
                    @if($prevMenuOrder !== null && $prevMenuOrder < 7 && (int) $menu->order >= 7)
                        <div class="my-2 border-t border-slate-200/70 dark:border-slate-800/80"></div>
                    @endif
                    @include('layouts.sidebar-menu-item', ['menu' => $menu, 'depth' => 0])
                    @php $prevMenuOrder = (int) $menu->order; @endphp
                @empty
                    <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard') ? 'bg-slate-100 dark:bg-slate-800 text-[#001F5B] dark:text-[#FFC000] font-semibold border-l-2 border-[#FFC000]' : 'text-slate-600 dark:text-slate-300 hover:text-[#001F5B] dark:hover:text-[#FFC000] hover:bg-slate-50 dark:hover:bg-slate-800/50' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Dashboard</span>
                    </a>
                @endforelse
            </nav>

            <div class="p-3.5 border-t border-slate-200 dark:border-slate-800 shrink-0 bg-white/50 dark:bg-[#0f172a]/50">
                <div class="flex items-center gap-3 px-2 py-1.5">
                    <div class="w-8 h-8 rounded-lg bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] font-bold flex items-center justify-center text-xs shrink-0">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                    <div class="truncate">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate leading-tight">{{ Auth::user()->name }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 truncate leading-tight mt-0.5">{{ Auth::user()->roles->pluck('name')->first() ?? (Auth::user()->role ?? 'User') }}</div>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Main Area --}}
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            {{-- Topbar --}}
            <header class="h-16 bg-white dark:bg-[#0f172a] border-b border-slate-200 dark:border-slate-800 px-6 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="mobileOpen = true" class="md:hidden p-1.5 rounded-lg text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    @isset($header)
                        <h1 class="text-base sm:text-lg font-bold text-[#001F5B] dark:text-[#FFC000] tracking-wide truncate">{{ $header }}</h1>
                    @else
                        <span class="text-base sm:text-lg font-bold text-[#001F5B] dark:text-[#FFC000]">{{ config('app.name', 'SIJANTUNG') }}</span>
                    @endisset
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    {{-- Light/Dark Toggle --}}
                    <button type="button" @click="toggleTheme()" class="p-2 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-[#FFC000] hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors" title="Beralih Mode Gelap/Terang">
                        <svg x-show="isDark" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        <svg x-show="!isDark" class="w-5 h-5 text-[#001F5B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                    </button>

                    {{-- User Dropdown --}}
                    <div x-data="{ open: false }" class="relative">
                        <button type="button" @click="open = !open" class="flex items-center gap-2.5 py-1.5 px-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-800 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                            <span class="w-8 h-8 rounded-lg bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] font-bold flex items-center justify-center text-xs shrink-0">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </span>
                            <div class="hidden sm:block text-left leading-tight">
                                <div class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate max-w-[140px]">{{ Auth::user()->name }}</div>
                                <div class="text-xs font-normal text-slate-500 dark:text-slate-400 truncate max-w-[140px]">{{ Auth::user()->roles->pluck('name')->first() ?? (Auth::user()->role ?? 'User') }}</div>
                            </div>
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 mt-1.5 w-52 bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs py-1.5 z-50">
                            <a href="{{ route('settings.profile') }}" wire:navigate class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                                Profil Saya
                            </a>
                            <a href="{{ route('settings.password') }}" wire:navigate class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                                Ubah Kata Sandi
                            </a>
                            <a href="{{ route('settings.theme') }}" wire:navigate class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                                Tema Aplikasi
                            </a>
                            <div class="my-1.5 border-t border-slate-200/80 dark:border-slate-800"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/20">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Main Content Canvas --}}
            <main class="flex-1 overflow-y-auto p-6 bg-[#F8FAFC] dark:bg-[#090e1a]">
                <div class="max-w-7xl mx-auto space-y-6 print:max-w-none print:space-y-0">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    {{-- Mobile Sidebar Drawer --}}
    <div x-show="mobileOpen" x-cloak class="fixed inset-0 z-50 flex md:hidden">
        <div x-show="mobileOpen" @click="mobileOpen = false" class="fixed inset-0 bg-black/40"></div>
        <div class="relative w-64 flex flex-col h-full border-r border-slate-200 dark:border-slate-800 bg-white dark:bg-[#0f172a] z-10" style="background-color: var(--sidebar-bg);">
            <div class="h-16 border-b border-slate-200 dark:border-slate-800 px-4 flex items-center justify-between shrink-0">
                <a href="{{ route('dashboard') }}" wire:navigate @click="mobileOpen = false" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-6 h-6 object-contain">
                    <span class="font-extrabold text-sm tracking-wide text-[#001F5B] dark:text-[#FFC000]">SI-JANTUNG</span>
                </a>
                <button type="button" @click="mobileOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <nav class="flex-1 overflow-y-auto p-3.5 space-y-1">
                <div class="px-3 py-1.5 text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Navigasi</div>
                @php $prevMobileOrder = null; @endphp
                @forelse($sidebarMenus as $menu)
                    @if($prevMobileOrder !== null && $prevMobileOrder < 7 && (int) $menu->order >= 7)
                        <div class="my-2 border-t border-slate-200/70 dark:border-slate-800/80"></div>
                    @endif
                    <div @click="mobileOpen = false">
                        @include('layouts.sidebar-menu-item', ['menu' => $menu, 'depth' => 0])
                    </div>
                    @php $prevMobileOrder = (int) $menu->order; @endphp
                @empty
                    <a href="{{ route('dashboard') }}" wire:navigate @click="mobileOpen = false" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg text-slate-600 dark:text-slate-300 hover:text-[#001F5B] dark:hover:text-[#FFC000] hover:bg-slate-50 dark:hover:bg-slate-800">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Dashboard</span>
                    </a>
                @endforelse
            </nav>
            <div class="p-3.5 border-t border-slate-200 dark:border-slate-800 shrink-0 bg-white/50 dark:bg-[#0f172a]/50">
                <div class="flex items-center gap-3 px-2 py-1.5">
                    <div class="w-8 h-8 rounded-lg bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] font-bold flex items-center justify-center text-xs shrink-0">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                    <div class="truncate">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate leading-tight">{{ Auth::user()->name }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 truncate leading-tight mt-0.5">{{ Auth::user()->roles->pluck('name')->first() ?? (Auth::user()->role ?? 'User') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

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
