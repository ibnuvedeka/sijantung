<x-app-layout>
    <x-slot name="header">Dashboard</x-slot>

    @if (session('success'))
        <div class="px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl shadow-xs">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 border-l-4 border-l-[#001F5B] dark:border-l-[#FFC000] rounded-xl p-5 shadow-xs flex items-center justify-between flex-wrap gap-4">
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
            <button type="button" onclick="document.getElementById('dev-panel').classList.toggle('hidden')" class="px-4 py-2 text-sm font-semibold text-[#001F5B] bg-[#FFC000] rounded-lg hover:bg-[#e6ac00] transition-colors">
                Dev Tools
            </button>
        @endif
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-5">
        <div class="bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Surat</div>
            <div class="text-3xl font-bold text-[#001F5B] dark:text-[#FFC000] my-1.5">{{ number_format($totalSurat) }}</div>
            <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                {{ $suratPersen > 0 ? '+' : '' }}{{ $suratPersen }}% bulan ini
            </div>
        </div>

        <div class="bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Pengguna</div>
            <div class="text-3xl font-bold text-[#001F5B] dark:text-[#FFC000] my-1.5">{{ number_format($totalUsers) }}</div>
            <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                {{ $usersPersen > 0 ? '+' : '' }}{{ $usersPersen }}% bulan ini
            </div>
        </div>

        <div class="bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Dokumen RKPD</div>
            <div class="text-3xl font-bold text-[#001F5B] dark:text-[#FFC000] my-1.5">{{ number_format($totalRkpd) }}</div>
            <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">file PDF tersedia</div>
        </div>

        <div class="bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Transaksi SPJ</div>
            <div class="text-3xl font-bold text-[#001F5B] dark:text-[#FFC000] my-1.5">{{ number_format($totalTransaksi) }}</div>
            <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                {{ $trxPersen > 0 ? '+' : '' }}{{ $trxPersen }}% bulan ini
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-xs">
        <div class="text-xs font-semibold text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider mb-3">Akses Cepat</div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('surat.create') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-white bg-[#001F5B] hover:bg-[#001744] dark:bg-[#FFC000] dark:text-[#001F5B] dark:hover:bg-[#e6ac00] rounded-lg transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Surat</span>
            </a>
            <a href="{{ route('kartukendali.index') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-700 dark:text-slate-200 bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                <span>Kartu Kendali</span>
            </a>
            <a href="{{ route('rkpd.preview') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-700 dark:text-slate-200 bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span>Potong RKPD</span>
            </a>
            <a href="{{ route('template_keuangan.index') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-700 dark:text-slate-200 bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Template Keuangan</span>
            </a>
        </div>
    </div>

    @if(auth()->check() && auth()->user()->role === 'developer')
    <div id="dev-panel" class="hidden bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs space-y-4">
        <div class="text-xs font-semibold text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Developer Tools</div>
        <div class="font-mono text-sm text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-3.5 grid grid-cols-2 sm:grid-cols-4 gap-3">
            <span>PHP: {{ phpversion() }}</span>
            <span>Laravel: {{ app()->version() }}</span>
            <span>Env: {{ app()->environment() }}</span>
            <span>Host: {{ request()->getHost() }}</span>
        </div>
        <div class="flex flex-wrap gap-3">
            <form action="{{ route('developer.clear-cache') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2.5 text-sm font-semibold border border-red-200 dark:border-red-900/40 text-red-600 dark:text-red-400 rounded-lg hover:bg-red-50 dark:hover:bg-red-950/20 transition-colors">Clear Cache</button>
            </form>
            <form action="{{ route('developer.generate-dummy') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2.5 text-sm font-semibold border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">Generate Users</button>
            </form>
        </div>
        <div>
            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Impersonate</div>
            @php $dummyUsers = \App\Models\User::where('id', '!=', auth()->id())->latest()->limit(5)->get(); @endphp
            <div class="divide-y divide-slate-200 dark:divide-slate-800 border border-slate-200 dark:border-slate-800 rounded-lg">
                @forelse($dummyUsers as $u)
                <div class="flex items-center justify-between px-4 py-3 text-sm">
                    <span class="text-slate-700 dark:text-slate-300">{{ $u->name }} <span class="text-slate-400">({{ $u->role }})</span></span>
                    <form action="{{ route('developer.impersonate', $u->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3.5 py-1.5 text-sm font-medium border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">Login</button>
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