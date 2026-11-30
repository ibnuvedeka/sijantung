<x-app-layout>
    <x-slot name="header">Manajemen Pengguna</x-slot>

    @if(session('success'))
        <div class="px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl shadow-xs">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="px-4 py-3 text-sm text-red-800 dark:text-red-300 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800 rounded-xl shadow-xs">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
            <div>
                <h2 class="text-sm font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Daftar Pengguna</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola akun pengguna dan peran hak akses mereka.</p>
            </div>
            <a href="{{ route('users.create') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-[#001F5B] hover:bg-[#001744] dark:bg-[#FFC000] dark:text-[#001F5B] dark:hover:bg-[#e6ac00] rounded-lg transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Pengguna</span>
            </a>
        </div>

        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="w-full text-sm text-left divide-y divide-slate-200 dark:divide-slate-800">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 uppercase font-semibold text-xs tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4">ID</th>
                        <th class="py-3.5 px-4">Nama</th>
                        <th class="py-3.5 px-4">Nama Pengguna</th>
                        <th class="py-3.5 px-4">Email</th>
                        <th class="py-3.5 px-4">Peran</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800 bg-white dark:bg-[#0f172a]">
                    @forelse($users as $user)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition-colors">
                            <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400">{{ $user->id }}</td>
                            <td class="py-3.5 px-4 font-medium text-slate-900 dark:text-slate-100">{{ $user->name }}</td>
                            <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300 font-mono">{{ $user->username }}</td>
                            <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300">{{ $user->email }}</td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse($user->roles as $role)
                                        <span class="inline-block px-2.5 py-1 text-xs font-semibold border border-[#FFC000]/40 bg-[#FFC000]/10 text-[#001F5B] dark:text-[#FFC000] rounded-md">
                                            {{ $role->name }}
                                        </span>
                                    @empty
                                        <span class="inline-block px-2.5 py-1 text-xs font-medium border border-slate-200 dark:border-slate-700 rounded-md bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400">
                                            {{ $user->role ?? 'user' }}
                                        </span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('users.edit', $user) }}" wire:navigate class="px-3.5 py-2 text-sm font-semibold border border-slate-200 dark:border-slate-700 rounded-lg text-[#001F5B] dark:text-[#FFC000] hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                                        Edit
                                    </a>
                                    @if(auth()->id() !== $user->id)
                                        <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3.5 py-2 text-sm font-semibold border border-red-200 dark:border-red-900/40 rounded-lg text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/20 transition-colors">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 px-4 text-center text-sm text-slate-400">Tidak ada data pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $users->links() }}
        </div>
    </div>
</x-app-layout>