<x-app-layout>
    <x-slot name="header">Atur Hak Akses: Peran {{ $role->name }}</x-slot>

    <div class="max-w-3xl mx-auto bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs">
        <div class="flex items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800 mb-5">
            <div>
                <h2 class="text-sm font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Hak Akses: {{ $role->name }}</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Centang hak akses yang dimiliki oleh peran ini.</p>
            </div>
            <a href="{{ route('roles.index') }}" wire:navigate class="px-3.5 py-2 text-sm font-semibold border border-slate-200 dark:border-slate-700 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors shrink-0">
                &larr; Kembali
            </a>
        </div>

        <form method="POST" action="{{ route('roles.permissions.update', $role) }}">
            @csrf
            @method('PUT')

            <div class="border border-slate-200 dark:border-slate-800 rounded-xl p-4 bg-slate-50/50 dark:bg-slate-900/50 max-h-[28rem] overflow-y-auto mb-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @forelse($permissions as $permission)
                        <label class="flex items-start gap-3 p-3 border border-slate-200 dark:border-slate-800 rounded-lg bg-white dark:bg-[#0f172a] text-sm cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" {{ in_array($permission->id, $rolePermissionIds) ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded border-slate-300 text-[#001F5B] dark:text-[#FFC000] focus:ring-0">
                            <div>
                                <div class="font-medium text-slate-900 dark:text-slate-100">{{ $permission->name }}</div>
                                <div class="text-xs text-slate-400 mt-0.5">Guard: {{ $permission->guard_name }}</div>
                            </div>
                        </label>
                    @empty
                        <p class="col-span-2 text-sm text-slate-400 text-center py-4">Belum ada hak akses yang dibuat.</p>
                    @endforelse
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ route('roles.index') }}" wire:navigate class="px-4 py-2.5 text-sm font-semibold border border-slate-200 dark:border-slate-700 rounded-lg text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2.5 text-sm font-semibold text-white bg-[#001F5B] hover:bg-[#001744] dark:bg-[#FFC000] dark:text-[#001F5B] dark:hover:bg-[#e6ac00] rounded-lg transition-colors">
                    Simpan Hak Akses
                </button>
            </div>
        </form>
    </div>
</x-app-layout>