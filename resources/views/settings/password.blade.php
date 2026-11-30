<x-app-layout>
    <x-slot name="header">Pengaturan Akun - Kata Sandi</x-slot>

    <div class="max-w-xl mx-auto bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs">
        @if(session('success'))
            <div class="mb-4 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl">
                {{ session('success') }}
            </div>
        @endif

        <div class="pb-4 border-b border-slate-200 dark:border-slate-800 mb-5">
            <h2 class="text-sm font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Perbarui Kata Sandi</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Pastikan akun Anda menggunakan kata sandi yang kuat untuk menjaga keamanan.</p>
        </div>

        <form method="POST" action="{{ route('settings.password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Kata Sandi Saat Ini</label>
                <input type="password" name="current_password" required class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                @error('current_password')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Kata Sandi Baru</label>
                <input type="password" name="password" required class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                @error('password')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Konfirmasi Kata Sandi Baru</label>
                <input type="password" name="password_confirmation" required class="w-full text-sm border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
            </div>

            <div class="flex items-center justify-end pt-4 border-t border-slate-200 dark:border-slate-800">
                <button type="submit" class="px-4 py-2.5 text-sm font-semibold text-white bg-[#001F5B] hover:bg-[#001744] dark:bg-[#FFC000] dark:text-[#001F5B] dark:hover:bg-[#e6ac00] rounded-lg transition-colors">
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </div>
</x-app-layout>