<x-app-layout>
    <x-slot name="header">Atur Menu: Peran {{ $role->name }}</x-slot>

    <div class="max-w-3xl mx-auto bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs">
        <div class="flex items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800 mb-5">
            <div>
                <h2 class="text-sm font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Hak Akses Menu: {{ $role->name }}</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Centang menu yang boleh diakses dan tampil pada bilah sisi peran ini.</p>
            </div>
            <a href="{{ route('roles.index') }}" wire:navigate class="px-3.5 py-2 text-sm font-semibold border border-slate-200 dark:border-slate-700 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors shrink-0">
                &larr; Kembali
            </a>
        </div>

        <form method="POST" action="{{ route('roles.menus.update', $role) }}">
            @csrf
            @method('PUT')

            <div class="border border-slate-200 dark:border-slate-800 rounded-xl p-4 bg-slate-50/50 dark:bg-slate-900/50 max-h-[28rem] overflow-y-auto space-y-4 mb-5">
                @forelse($rootMenus as $rootMenu)
                    <div class="pb-3 border-b border-slate-200 dark:border-slate-800 last:border-0 last:pb-0">
                        <label class="flex items-center gap-2.5 text-sm font-bold text-slate-900 dark:text-slate-100 cursor-pointer">
                            <input type="checkbox" name="menus[]" value="{{ $rootMenu->id }}" {{ in_array($rootMenu->id, $roleMenuIds) ? 'checked' : '' }} class="w-4 h-4 rounded border-slate-300 text-[#001F5B] dark:text-[#FFC000] focus:ring-0">
                            <span>{{ $rootMenu->name }}</span>
                            <span class="text-xs text-slate-400 font-normal font-mono">({{ $rootMenu->path ?: '#' }})</span>
                        </label>

                        @if($rootMenu->children->isNotEmpty())
                            <div class="ml-6 mt-2.5 space-y-2">
                                @foreach($rootMenu->children as $child)
                                    <div>
                                        <label class="flex items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                                            <input type="checkbox" name="menus[]" value="{{ $child->id }}" {{ in_array($child->id, $roleMenuIds) ? 'checked' : '' }} class="w-4 h-4 rounded border-slate-300 text-[#001F5B] dark:text-[#FFC000] focus:ring-0">
                                            <span>{{ $child->name }}</span>
                                            <span class="text-xs text-slate-400 font-normal font-mono">({{ $child->path ?: '#' }})</span>
                                        </label>

                                        @if($child->children && $child->children->isNotEmpty())
                                            <div class="ml-6 mt-2 space-y-1.5">
                                                @foreach($child->children as $subchild)
                                                    <label class="flex items-center gap-2.5 text-sm text-slate-600 dark:text-slate-400 cursor-pointer">
                                                        <input type="checkbox" name="menus[]" value="{{ $subchild->id }}" {{ in_array($subchild->id, $roleMenuIds) ? 'checked' : '' }} class="w-4 h-4 rounded border-slate-300 text-[#001F5B] dark:text-[#FFC000] focus:ring-0">
                                                        <span>{{ $subchild->name }}</span>
                                                        <span class="text-xs text-slate-400 font-mono">({{ $subchild->path ?: '#' }})</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-400 text-center py-4">Belum ada menu yang dibuat.</p>
                @endforelse
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ route('roles.index') }}" wire:navigate class="px-4 py-2.5 text-sm font-semibold border border-slate-200 dark:border-slate-700 rounded-lg text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2.5 text-sm font-semibold text-white bg-[#001F5B] hover:bg-[#001744] dark:bg-[#FFC000] dark:text-[#001F5B] dark:hover:bg-[#e6ac00] rounded-lg transition-colors">
                    Simpan Akses Menu
                </button>
            </div>
        </form>
    </div>
</x-app-layout>