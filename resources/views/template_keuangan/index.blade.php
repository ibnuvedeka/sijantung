<x-app-layout>
    <x-slot name="header">
        <h2 class="text-base sm:text-lg font-bold text-[#001F5B] dark:text-[#FFC000]">
            Template Keuangan
        </h2>
    </x-slot>

    <div class="space-y-5">
        <p class="text-sm text-slate-600 dark:text-slate-300">Pilih template SPJ yang ingin digunakan:</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">

            {{-- SPJ Makan & Minum --}}
            <a href="{{ route('template.spj') }}" wire:navigate
               class="group block p-6 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="w-11 h-11 rounded-lg bg-blue-50 dark:bg-slate-800/80 border border-blue-100 dark:border-slate-700 flex items-center justify-center mb-4 text-[#001F5B] dark:text-[#FFC000] group-hover:scale-105 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Makan &amp; Minum
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi utama, rincian belanja konsumsi rapat/kegiatan, dan lampiran foto nota atau dokumentasi pada 2 halaman A4.
                </p>
            </a>

            {{-- SPJ Narasumber --}}
            <a href="{{ route('template.spj_narasumber') }}" wire:navigate
               class="group block p-6 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="w-11 h-11 rounded-lg bg-purple-50 dark:bg-slate-800/80 border border-purple-100 dark:border-slate-700 flex items-center justify-center mb-4 text-purple-600 dark:text-purple-400 group-hover:scale-105 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Narasumber
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi dan daftar nominatif tanda terima honorarium narasumber / pembahas lengkap dengan perhitungan PPh Pasal 21.
                </p>
            </a>

            {{-- SPJ Moderator --}}
            <a href="{{ route('template.spj_moderator') }}" wire:navigate
               class="group block p-6 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="w-11 h-11 rounded-lg bg-emerald-50 dark:bg-slate-800/80 border border-emerald-100 dark:border-slate-700 flex items-center justify-center mb-4 text-emerald-600 dark:text-emerald-400 group-hover:scale-105 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/>
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Moderator
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi dan daftar tanda terima honorarium moderator / pembawa acara beserta rincian bruto, PPh 21, dan nilai bersih.
                </p>
            </a>

            {{-- SPJ Fasilitasi HKI --}}
            <a href="{{ route('template.spj_hki') }}" wire:navigate
               class="group block p-6 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="w-11 h-11 rounded-lg bg-amber-50 dark:bg-slate-800/80 border border-amber-100 dark:border-slate-700 flex items-center justify-center mb-4 text-[#FFC000] group-hover:scale-105 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Fasilitasi HKI
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi, rincian biaya pendaftaran/fasilitasi Kekayaan Intelektual (Hak Cipta, Merek, Paten), dan lampiran bukti billing DJKI.
                </p>
            </a>

        </div>
    </div>
</x-app-layout>
