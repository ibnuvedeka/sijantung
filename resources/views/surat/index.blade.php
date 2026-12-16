<x-app-layout>
    <x-slot name="header">Arsip &amp; Agenda Surat</x-slot>

    @if(session('success'))
        <div class="px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl shadow-xs">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs space-y-5">
        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('surat.create') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-[#001F5B] hover:bg-[#001744] dark:bg-[#FFC000] dark:text-[#001F5B] dark:hover:bg-[#e6ac00] rounded-lg transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Surat</span>
            </a>
            <form action="{{ route('surat.index') }}" method="GET" class="flex items-center gap-2.5">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari surat..."
                    class="w-60 sm:w-64 text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                <button type="submit" class="px-4 py-2.5 text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">Cari</button>
            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="w-full text-sm text-left min-w-[640px] divide-y divide-slate-200 dark:divide-slate-800">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="py-3.5 px-4 whitespace-nowrap">#</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Nomor Surat</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Perihal</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Tanggal</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Pengirim</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Status</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800 bg-white dark:bg-[#0f172a]">
                    @forelse($surats as $item)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition-colors">
                            <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400">{{ ($surats->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="py-3.5 px-4 font-medium text-slate-900 dark:text-slate-100 whitespace-nowrap">{{ $item->nomor_surat }}</td>
                            <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300 max-w-xs truncate">{{ $item->perihal }}</td>
                            <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ \Carbon\Carbon::parse($item->tanggal_surat)->format('d/m/Y') }}</td>
                            <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $item->pengirim }}</td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-block text-xs font-semibold px-2.5 py-1 rounded-md {{ $item->status == 'Masuk' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-blue-50 dark:bg-blue-950/40 text-[#001F5B] dark:text-blue-300 border border-blue-200 dark:border-blue-800' }}">
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    @if($item->file_pdf)
                                        <a href="{{ asset($item->file_pdf) }}" target="_blank" title="Lihat PDF" class="p-1.5 rounded-lg text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        </a>
                                    @endif
                                    <a href="{{ route('surat.edit', $item->id) }}" wire:navigate title="Edit" class="p-1.5 rounded-lg text-[#001F5B] dark:text-[#FFC000] hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                    <form action="{{ route('surat.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Yakin hapus data ini?')" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Hapus" class="p-1.5 rounded-lg text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 px-4 text-center text-sm text-slate-400 dark:text-slate-500">
                                Belum ada data surat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($surats->hasPages())
            <div class="pt-2">
                {{ $surats->links() }}
            </div>
        @endif
    </div>
</x-app-layout>