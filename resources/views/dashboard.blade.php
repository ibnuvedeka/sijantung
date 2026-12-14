<x-app-layout>
    <x-slot name="header">Dashboard</x-slot>

    @if (session('success'))
        <div class="px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-800 rounded-2xl shadow-xs">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 border-l-4 border-l-[#001F5B] dark:border-l-[#FFC000] rounded-2xl p-6 shadow-xs flex items-center justify-between flex-wrap gap-4">
        <div>
            @if(auth()->check() && auth()->user()->role === 'developer')
                <div class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Halo, Developer!</div>
                <div class="text-sm text-slate-500 dark:text-slate-400 mt-1">Mode developer aktif. Hati-hati dengan tools di bawah.</div>
            @else
                <div class="text-base font-bold text-[#001F5B] dark:text-slate-100">Selamat datang, {{ auth()->user()->name ?? 'Pengguna' }}!</div>
                <div class="text-sm text-slate-500 dark:text-slate-400 mt-1">Ringkasan data aplikasi hari ini.</div>
            @endif
        </div>
        @if(auth()->check() && auth()->user()->role === 'developer')
            <button type="button" onclick="document.getElementById('dev-panel').classList.toggle('hidden')" class="px-5 py-2.5 text-sm font-semibold text-slate-950 bg-[#FFC000] rounded-xl hover:bg-[#e6ac00] transition-colors shadow-xs">
                Dev Tools
            </button>
        @endif
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        {{-- Total Surat --}}
        <div class="relative bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
            <div class="absolute top-5 right-5 w-2.5 h-2.5 rounded-full bg-blue-500"></div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </div>
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Surat</div>
            <div class="text-3xl font-extrabold text-[#001F5B] dark:text-slate-100 mt-1">{{ number_format($totalSurat) }}</div>
            <div class="text-xs text-slate-400 dark:text-slate-500 mt-1">
                {{ $suratPersen > 0 ? '+' : '' }}{{ $suratPersen }}% bulan ini
            </div>
        </div>

        {{-- Pengguna --}}
        <div class="relative bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
            <div class="absolute top-5 right-5 w-2.5 h-2.5 rounded-full bg-emerald-500"></div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </div>
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Pengguna</div>
            <div class="text-3xl font-extrabold text-[#001F5B] dark:text-slate-100 mt-1">{{ number_format($totalUsers) }}</div>
            <div class="text-xs text-slate-400 dark:text-slate-500 mt-1">
                {{ $usersPersen > 0 ? '+' : '' }}{{ $usersPersen }}% bulan ini
            </div>
        </div>

        {{-- Dokumen RKPD --}}
        <div class="relative bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
            <div class="absolute top-5 right-5 w-2.5 h-2.5 rounded-full bg-purple-500"></div>
            <div class="w-11 h-11 rounded-xl bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400 flex items-center justify-center mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Dokumen RKPD</div>
            <div class="text-3xl font-extrabold text-[#001F5B] dark:text-slate-100 mt-1">{{ number_format($totalRkpd) }}</div>
            <div class="text-xs text-slate-400 dark:text-slate-500 mt-1">file PDF tersedia</div>
        </div>

        {{-- Transaksi SPJ --}}
        <div class="relative bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
            <div class="absolute top-5 right-5 w-2.5 h-2.5 rounded-full bg-amber-500"></div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            </div>
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Transaksi SPJ</div>
            <div class="text-3xl font-extrabold text-[#001F5B] dark:text-slate-100 mt-1">{{ number_format($totalTransaksi) }}</div>
            <div class="text-xs text-slate-400 dark:text-slate-500 mt-1">
                {{ $trxPersen > 0 ? '+' : '' }}{{ $trxPersen }}% bulan ini
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-xs font-semibold text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Realisasi Anggaran Kartu Kendali</div>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Ringkasan serapan dari {{ number_format($totalRka) }} rekening RKA terdaftar
                    @if($countHampirHabis > 0)
                        <span class="inline-flex items-center ml-1.5 px-2 py-0.5 rounded-md text-xs font-semibold bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-[#FFC000]">
                            {{ $countHampirHabis }} rekening &ge; 85%
                        </span>
                    @endif
                </p>
            </div>
            <a href="{{ route('kartukendali.index') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2 text-xs sm:text-sm font-semibold text-white dark:text-[#001F5B] bg-[#001F5B] dark:bg-[#FFC000] hover:opacity-90 rounded-xl transition-opacity shadow-xs">
                <span>Buka Kartu Kendali</span>
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/80 dark:border-slate-800">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Pagu</div>
                <div class="text-xl sm:text-2xl font-extrabold text-[#001F5B] dark:text-slate-100 mt-1 break-words">
                    Rp {{ number_format($totalPagu, 0, ',', '.') }}
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Akumulasi seluruh RKA aktif</div>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/80 dark:border-slate-800">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Terserap</span>
                    <span class="text-xs font-bold px-2 py-0.5 rounded-md bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-[#FFC000]">
                        {{ number_format($persenSerapan, 1, ',', '.') }}%
                    </span>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-amber-600 dark:text-[#FFC000] mt-1 break-words">
                    Rp {{ number_format($totalTerserap, 0, ',', '.') }}
                </div>
                <div class="w-full h-2 bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden mt-2.5">
                    <div class="h-full bg-[#001F5B] dark:bg-[#FFC000] rounded-full transition-all" style="width: {{ min(100, max(0, $persenSerapan)) }}%"></div>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/80 dark:border-slate-800">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Sisa Saldo</div>
                <div class="text-xl sm:text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 break-words">
                    Rp {{ number_format($totalSisa, 0, ',', '.') }}
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Anggaran tersedia siap realisasi</div>
            </div>
        </div>

        <div class="space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Top 5 Rekening Serapan Tertinggi / Hampir Habis (&ge; 85%)
                </div>
                <a href="{{ route('kartukendali.index') }}" wire:navigate class="text-xs font-semibold text-[#001F5B] dark:text-[#FFC000] hover:underline">
                    Lihat semua rekening &rarr;
                </a>
            </div>

            @if($topSerapanRkas->isEmpty())
                <div class="p-4 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-sm text-slate-500 dark:text-slate-400 text-center">
                    Belum ada realisasi anggaran yang tercatat pada Kartu Kendali.
                </div>
            @else
                <div class="divide-y divide-slate-200/80 dark:divide-slate-800 border border-slate-200/80 dark:border-slate-800 rounded-xl overflow-hidden">
                    @foreach($topSerapanRkas as $item)
                        <a href="{{ route('kartukendali.index') }}" wire:navigate class="block px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-900/70 transition-colors">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <code class="text-xs font-mono px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[#001F5B] dark:text-[#FFC000]">{{ $item['kode'] }}</code>
                                        <span class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $item['nama'] }}</span>
                                        @if($item['is_habis'])
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">Habis</span>
                                        @elseif($item['is_hampir_habis'])
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-[#FFC000] border border-amber-200 dark:border-amber-800">Hampir Habis</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">{{ $item['sub_kegiatan'] ?: '-' }}</p>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-sm font-bold {{ $item['is_habis'] ? 'text-rose-600 dark:text-rose-400' : ($item['is_hampir_habis'] ? 'text-amber-600 dark:text-[#FFC000]' : 'text-[#001F5B] dark:text-slate-100') }}">
                                        {{ number_format($item['persen'], 1, ',', '.') }}%
                                    </div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">
                                        Sisa Rp {{ number_format($item['sisa'], 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2 flex items-center gap-3">
                                <div class="flex-1 h-1.5 bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full {{ $item['is_habis'] ? 'bg-rose-500' : ($item['is_hampir_habis'] ? 'bg-amber-500 dark:bg-[#FFC000]' : 'bg-[#001F5B] dark:bg-[#FFC000]') }}"
                                         style="width: {{ min(100, max(0, $item['persen'])) }}%"></div>
                                </div>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                    Rp {{ number_format($item['terserap'], 0, ',', '.') }} / Rp {{ number_format($item['pagu'], 0, ',', '.') }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs">
        <div class="text-xs font-semibold text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider mb-4">Akses Cepat</div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('surat.create') }}" wire:navigate class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-slate-950 bg-[#FFC000] hover:bg-[#e6ac00] rounded-xl transition-colors shadow-xs">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Surat</span>
            </a>
            <a href="{{ route('kartukendali.index') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                <svg class="w-4 h-4 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                <span>Kartu Kendali Anggaran</span>
            </a>
            <a href="{{ route('rkpd.preview') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                <svg class="w-4 h-4 shrink-0 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span>Dokumen RKPD</span>
            </a>
            <a href="{{ route('template_keuangan.index') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                <svg class="w-4 h-4 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Template &amp; Monitoring SPJ</span>
            </a>
        </div>
    </div>

    @if(auth()->check() && auth()->user()->role === 'developer')
    <div id="dev-panel" class="hidden bg-white dark:bg-[#0f172a] border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs space-y-4">
        <div class="text-xs font-semibold text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Developer Tools</div>
        <div class="font-mono text-sm text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-xl p-3.5 grid grid-cols-2 sm:grid-cols-4 gap-3">
            <span>PHP: {{ phpversion() }}</span>
            <span>Laravel: {{ app()->version() }}</span>
            <span>Env: {{ app()->environment() }}</span>
            <span>Host: {{ request()->getHost() }}</span>
        </div>
        <div class="flex flex-wrap gap-3">
            <form action="{{ route('developer.clear-cache') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2.5 text-sm font-semibold border border-red-200 dark:border-red-900/40 text-red-600 dark:text-red-400 rounded-xl hover:bg-red-50 dark:hover:bg-red-950/20 transition-colors">Clear Cache</button>
            </form>
            <form action="{{ route('developer.generate-dummy') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2.5 text-sm font-semibold border border-slate-200/80 dark:border-slate-800 text-slate-700 dark:text-slate-200 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">Generate Users</button>
            </form>
        </div>
        <div>
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Impersonate</div>
            @php $dummyUsers = \App\Models\User::where('id', '!=', auth()->id())->latest()->limit(5)->get(); @endphp
            <div class="divide-y divide-slate-200/80 dark:divide-slate-800 border border-slate-200/80 dark:border-slate-800 rounded-xl">
                @forelse($dummyUsers as $u)
                <div class="flex items-center justify-between px-4 py-3 text-sm">
                    <span class="text-slate-700 dark:text-slate-300">{{ $u->name }} <span class="text-slate-400">({{ $u->role }})</span></span>
                    <form action="{{ route('developer.impersonate', $u->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3.5 py-1.5 text-sm font-medium border border-slate-200/80 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">Login</button>
                    </form>
                </div>
                @empty
                <div class="p-4 text-sm text-slate-400 text-center">Belum ada user lain.</div>
                @endforelse
            </div>
        </div>
    </div>
    @endif
</x-app-layout>