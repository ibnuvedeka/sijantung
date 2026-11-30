<x-app-layout>
    <x-slot name="header">Edit Pengguna</x-slot>

    <div class="max-w-2xl mx-auto bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs">
        <div class="flex items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800 mb-5">
            <h2 class="text-sm font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Form Edit Pengguna: {{ $user->name }}</h2>
            <a href="{{ route('users.index') }}" wire:navigate class="px-3.5 py-2 text-sm font-semibold border border-slate-200 dark:border-slate-700 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                &larr; Kembali
            </a>
        </div>

        <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                @error('name')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Pengguna (Username)</label>
                <input type="text" name="username" value="{{ old('username', $user->username) }}" required class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                @error('username')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                @error('email')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Pilih Peran (Role)</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 border border-slate-200 dark:border-slate-800 rounded-xl p-4 bg-slate-50/50 dark:bg-slate-900/50">
                    @foreach($roles as $role)
                        <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="roles[]" value="{{ $role->name }}" {{ in_array($role->name, old('roles', $userRoles)) ? 'checked' : '' }} class="w-4 h-4 rounded border-slate-300 text-[#001F5B] dark:text-[#FFC000] focus:ring-0">
                            <span>{{ $role->name }}</span>
                        </label>
                    @endforeach
                </div>
                @error('roles')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div class="p-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50/50 dark:bg-slate-900/50">
                <p class="text-sm text-slate-500 dark:text-slate-400 mb-3">Kosongkan kolom kata sandi jika tidak ingin mengubahnya.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Kata Sandi Baru</label>
                        <input type="password" name="password" class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        @error('password')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Konfirmasi Sandi Baru</label>
                        <input type="password" name="password_confirmation" class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ route('users.index') }}" wire:navigate class="px-4 py-2.5 text-sm font-semibold border border-slate-200 dark:border-slate-700 rounded-lg text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2.5 text-sm font-semibold text-white bg-[#001F5B] hover:bg-[#001744] dark:bg-[#FFC000] dark:text-[#001F5B] dark:hover:bg-[#e6ac00] rounded-lg transition-colors">
                    Perbarui Pengguna
                </button>
            </div>
        </form>
    </div>
</x-app-layout>