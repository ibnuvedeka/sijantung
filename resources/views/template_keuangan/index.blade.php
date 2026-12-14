<x-app-layout>
    <x-slot name="header">
        <h2 class="text-base sm:text-lg font-bold text-[#001F5B] dark:text-[#FFC000]">
            Template Keuangan
        </h2>
    </x-slot>

    <div class="space-y-5">
        <p class="text-sm text-slate-600 dark:text-slate-300">Pilih template dokumen SPJ yang sesuai dengan rekening belanja:</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">

            {{-- 1. SPJ Makan & Minum --}}
            <a href="{{ route('template.spj') }}" wire:navigate
               class="group block p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="flex items-start justify-between gap-2 mb-3.5">
                    <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-slate-800/80 border border-blue-100 dark:border-slate-700 flex items-center justify-center text-[#001F5B] dark:text-[#FFC000] group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">5.1.02.01.001.00052</span>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Makan &amp; Minum
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi utama, rincian konsumsi rapat/jamuan lengkap dengan perhitungan pajak (PB1/PPh 23/PPN), dan lampiran foto nota.
                </p>
            </a>

            {{-- 2. SPJ Narasumber --}}
            <a href="{{ route('template.spj_narasumber') }}" wire:navigate
               class="group block p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="flex items-start justify-between gap-2 mb-3.5">
                    <div class="w-10 h-10 rounded-lg bg-purple-50 dark:bg-slate-800/80 border border-purple-100 dark:border-slate-700 flex items-center justify-center text-purple-600 dark:text-purple-400 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">5.1.02.02.001.00003</span>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Narasumber
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi dan daftar nominatif tanda terima honorarium narasumber / pembahas lengkap dengan perhitungan PPh Pasal 21.
                </p>
            </a>

            {{-- 3. SPJ Moderator --}}
            <a href="{{ route('template.spj_moderator') }}" wire:navigate
               class="group block p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="flex items-start justify-between gap-2 mb-3.5">
                    <div class="w-10 h-10 rounded-lg bg-emerald-50 dark:bg-slate-800/80 border border-emerald-100 dark:border-slate-700 flex items-center justify-center text-emerald-600 dark:text-emerald-400 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/>
                        </svg>
                    </div>
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">5.1.02.02.001.00003</span>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Moderator
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi dan daftar tanda terima honorarium moderator / pembawa acara beserta rincian bruto, PPh 21, dan nilai bersih.
                </p>
            </a>

            {{-- 4. SPJ Fasilitasi HKI --}}
            <a href="{{ route('template.spj_hki') }}" wire:navigate
               class="group block p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="flex items-start justify-between gap-2 mb-3.5">
                    <div class="w-10 h-10 rounded-lg bg-amber-50 dark:bg-slate-800/80 border border-amber-100 dark:border-slate-700 flex items-center justify-center text-[#FFC000] group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                        </svg>
                    </div>
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">HKI / PNBP DJKI</span>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Fasilitasi HKI
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi, rincian biaya pendaftaran/fasilitasi Kekayaan Intelektual (Hak Cipta, Merek, Paten), dan lampiran bukti billing DJKI.
                </p>
            </a>

            {{-- 5. SPJ Pengadaan Barang / Cetak / Suvenir / PDL --}}
            <a href="{{ route('template.spj_barang') }}" wire:navigate
               class="group block p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="flex items-start justify-between gap-2 mb-3.5">
                    <div class="w-10 h-10 rounded-lg bg-sky-50 dark:bg-slate-800/80 border border-sky-100 dark:border-slate-700 flex items-center justify-center text-sky-600 dark:text-sky-400 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </div>
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">Cetak / Suvenir / PDL</span>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Pengadaan Barang &amp; Cetak
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi, ringkasan BAST, rincian bahan cetak / suvenir / PDL lengkap dengan perhitungan PPN 11% dan PPh Pasal 22.
                </p>
            </a>

            {{-- 6. SPJ Tenaga Ahli & Laboratorium --}}
            <a href="{{ route('template.spj_tenaga_ahli') }}" wire:navigate
               class="group block p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="flex items-start justify-between gap-2 mb-3.5">
                    <div class="w-10 h-10 rounded-lg bg-indigo-50 dark:bg-slate-800/80 border border-indigo-100 dark:border-slate-700 flex items-center justify-center text-indigo-600 dark:text-indigo-400 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                        </svg>
                    </div>
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">Tenaga Ahli / Lab</span>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Tenaga Ahli &amp; Lab
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi jasa tenaga ahli atau pengujian laboratorium berdasarkan SPK/Kontrak dengan skema PPh 21 (perorangan) atau PPh 23 + PPN (lembaga).
                </p>
            </a>

            {{-- 7. SPJ Tenaga Pendukung Non-ASN --}}
            <a href="{{ route('template.spj_tenaga_pendukung') }}" wire:navigate
               class="group block p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="flex items-start justify-between gap-2 mb-3.5">
                    <div class="w-10 h-10 rounded-lg bg-teal-50 dark:bg-slate-800/80 border border-teal-100 dark:border-slate-700 flex items-center justify-center text-teal-600 dark:text-teal-400 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">Adm / Kebersihan</span>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Tenaga Pendukung Non-ASN
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi dan daftar nominatif pembayaran upah/jasa tenaga administrasi dan tenaga kebersihan non-ASN per bulan atau hari.
                </p>
            </a>

            {{-- 8. SPJ EO & Publikasi Media --}}
            <a href="{{ route('template.spj_event_publikasi') }}" wire:navigate
               class="group block p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="flex items-start justify-between gap-2 mb-3.5">
                    <div class="w-10 h-10 rounded-lg bg-pink-50 dark:bg-slate-800/80 border border-pink-100 dark:border-slate-700 flex items-center justify-center text-pink-600 dark:text-pink-400 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">EO / Iklan Media</span>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Acara (EO) &amp; Publikasi
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi dan rincian paket jasa penyelenggaraan acara (EO) maupun iklan/reklame/pemotretan lengkap dengan PPN 11%, PPh 23, dan bukti tayang.
                </p>
            </a>

            {{-- 9. SPJ Honorarium PBJ --}}
            <a href="{{ route('template.spj_honor_pbj') }}" wire:navigate
               class="group block p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="flex items-start justify-between gap-2 mb-3.5">
                    <div class="w-10 h-10 rounded-lg bg-cyan-50 dark:bg-slate-800/80 border border-cyan-100 dark:border-slate-700 flex items-center justify-center text-cyan-600 dark:text-cyan-400 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                    </div>
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">5.1.02.02.001.00081</span>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Honorarium PBJ
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi dan daftar nominatif honorarium pejabat/pokja pengadaan barang dan jasa dengan potongan PPh 21 otomatis sesuai golongan.
                </p>
            </a>

            {{-- 10. SPJ Hadiah Perlombaan --}}
            <a href="{{ route('template.spj_hadiah_lomba') }}" wire:navigate
               class="group block p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                <div class="flex items-start justify-between gap-2 mb-3.5">
                    <div class="w-10 h-10 rounded-lg bg-orange-50 dark:bg-slate-800/80 border border-orange-100 dark:border-slate-700 flex items-center justify-center text-orange-600 dark:text-orange-400 group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                        </svg>
                    </div>
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">5.1.02.05.001.00001</span>
                </div>
                <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5">
                    SPJ Hadiah Perlombaan
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Kuitansi dan daftar nominatif hadiah uang pembinaan pemenang lomba inovasi dengan perhitungan PPh 21/23 sesuai status penerima.
                </p>
            </a>

        </div>
    </div>
</x-app-layout>
