<x-app-layout>
    @php
        $canMutateSpj = auth()->check() && auth()->user()->canAny(['kelola kartu kendali', 'input transaksi kartu kendali']);
        $docs = ($spjDocuments ?? collect())->values();
        $startTab = $initialTab ?? (request()->query('tab') === 'riwayat' ? 'riwayat' : 'templates');
        $labels = $templateLabels ?? \App\Models\SpjDocument::TEMPLATE_LABELS;
        $routes = $templateRoutes ?? collect(\App\Models\SpjDocument::TEMPLATE_ROUTES)->map(fn ($r) => route($r))->all();

        $templateCards = [
            [
                'key' => 'spj',
                'title' => 'SPJ Makan & Minum',
                'badge' => '5.1.02.01.001.00052',
                'desc' => 'Kuitansi utama, rincian konsumsi rapat/jamuan lengkap dengan perhitungan pajak (PB1/PPh 23/PPN), dan lampiran foto nota.',
                'route' => route('template.spj'),
                'iconBg' => 'bg-blue-50 dark:bg-slate-800/80 border-blue-100 dark:border-slate-700 text-[#001F5B] dark:text-[#FFC000]',
                'iconPath' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            ],
            [
                'key' => 'spj_narasumber',
                'title' => 'SPJ Narasumber',
                'badge' => '5.1.02.02.001.00003',
                'desc' => 'Kuitansi dan daftar nominatif tanda terima honorarium narasumber / pembahas lengkap dengan perhitungan PPh Pasal 21.',
                'route' => route('template.spj_narasumber'),
                'iconBg' => 'bg-purple-50 dark:bg-slate-800/80 border-purple-100 dark:border-slate-700 text-purple-600 dark:text-purple-400',
                'iconPath' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
            ],
            [
                'key' => 'spj_moderator',
                'title' => 'SPJ Moderator',
                'badge' => '5.1.02.02.001.00003',
                'desc' => 'Kuitansi dan daftar tanda terima honorarium moderator / pembawa acara beserta rincian bruto, PPh 21, dan nilai bersih.',
                'route' => route('template.spj_moderator'),
                'iconBg' => 'bg-emerald-50 dark:bg-slate-800/80 border-emerald-100 dark:border-slate-700 text-emerald-600 dark:text-emerald-400',
                'iconPath' => 'M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z',
            ],
            [
                'key' => 'spj_hki',
                'title' => 'SPJ Fasilitasi HKI',
                'badge' => 'HKI / PNBP DJKI',
                'desc' => 'Kuitansi, rincian biaya pendaftaran/fasilitasi Kekayaan Intelektual (Hak Cipta, Merek, Paten), pajak opsional, dan lampiran bukti billing DJKI.',
                'route' => route('template.spj_hki'),
                'iconBg' => 'bg-amber-50 dark:bg-slate-800/80 border-amber-100 dark:border-slate-700 text-[#FFC000]',
                'iconPath' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z',
            ],
            [
                'key' => 'spj_barang',
                'title' => 'SPJ Pengadaan Barang & Cetak',
                'badge' => 'Cetak / Suvenir / PDL',
                'desc' => 'Kuitansi, ringkasan BAST, rincian bahan cetak / suvenir / PDL lengkap dengan perhitungan PPN 11% dan PPh Pasal 22.',
                'route' => route('template.spj_barang'),
                'iconBg' => 'bg-sky-50 dark:bg-slate-800/80 border-sky-100 dark:border-slate-700 text-sky-600 dark:text-sky-400',
                'iconPath' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
            ],
            [
                'key' => 'spj_tenaga_ahli',
                'title' => 'SPJ Tenaga Ahli & Lab',
                'badge' => 'Tenaga Ahli / Lab',
                'desc' => 'Kuitansi jasa tenaga ahli atau pengujian laboratorium berdasarkan SPK/Kontrak dengan skema PPh 21 (perorangan) atau PPh 23 + PPN (lembaga).',
                'route' => route('template.spj_tenaga_ahli'),
                'iconBg' => 'bg-indigo-50 dark:bg-slate-800/80 border-indigo-100 dark:border-slate-700 text-indigo-600 dark:text-indigo-400',
                'iconPath' => 'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z',
            ],
            [
                'key' => 'spj_tenaga_pendukung',
                'title' => 'SPJ Tenaga Pendukung Non-ASN',
                'badge' => 'Adm / Kebersihan',
                'desc' => 'Kuitansi dan daftar nominatif pembayaran upah/jasa tenaga administrasi dan tenaga kebersihan non-ASN per bulan atau hari.',
                'route' => route('template.spj_tenaga_pendukung'),
                'iconBg' => 'bg-teal-50 dark:bg-slate-800/80 border-teal-100 dark:border-slate-700 text-teal-600 dark:text-teal-400',
                'iconPath' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
            ],
            [
                'key' => 'spj_event_publikasi',
                'title' => 'SPJ Acara (EO) & Publikasi',
                'badge' => 'EO / Iklan Media',
                'desc' => 'Kuitansi dan rincian paket jasa penyelenggaraan acara (EO) maupun iklan/reklame/pemotretan lengkap dengan PPN 11%, PPh 23, dan bukti tayang.',
                'route' => route('template.spj_event_publikasi'),
                'iconBg' => 'bg-pink-50 dark:bg-slate-800/80 border-pink-100 dark:border-slate-700 text-pink-600 dark:text-pink-400',
                'iconPath' => 'M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z',
            ],
            [
                'key' => 'spj_honor_pbj',
                'title' => 'SPJ Honorarium PBJ',
                'badge' => '5.1.02.02.001.00081',
                'desc' => 'Kuitansi dan daftar nominatif honorarium pejabat/pokja pengadaan barang dan jasa dengan potongan PPh 21 otomatis sesuai golongan.',
                'route' => route('template.spj_honor_pbj'),
                'iconBg' => 'bg-cyan-50 dark:bg-slate-800/80 border-cyan-100 dark:border-slate-700 text-cyan-600 dark:text-cyan-400',
                'iconPath' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
            ],
            [
                'key' => 'spj_hadiah_lomba',
                'title' => 'SPJ Hadiah Perlombaan',
                'badge' => '5.1.02.05.001.00001',
                'desc' => 'Kuitansi dan daftar nominatif hadiah uang pembinaan pemenang lomba inovasi dengan perhitungan PPh 21/23 sesuai status penerima.',
                'route' => route('template.spj_hadiah_lomba'),
                'iconBg' => 'bg-orange-50 dark:bg-slate-800/80 border-orange-100 dark:border-slate-700 text-orange-600 dark:text-orange-400',
                'iconPath' => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
            ],
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base sm:text-lg font-bold text-[#001F5B] dark:text-[#FFC000]">
                Template Keuangan &amp; Monitoring Hasil SPJ
            </h2>
            <a href="{{ route('kartukendali.index') }}" wire:navigate
               class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">
                Kartu Kendali &rarr;
            </a>
        </div>
    </x-slot>

    <div x-data="templateKeuanganApp()" class="space-y-6">

        {{-- Toast Notification --}}
        <div x-show="toast.show" x-cloak
             class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border text-sm font-medium shadow-xs"
             :class="toast.type === 'error'
                ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300'
                : 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300'">
            <span x-text="toast.message"></span>
            <button type="button" @click="toast.show = false" class="opacity-70 hover:opacity-100 text-lg font-bold leading-none">&times;</button>
        </div>

        {{-- 2 Main Tabs --}}
        <div class="flex flex-wrap items-center gap-1.5 p-1.5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs w-fit">
            <button type="button" @click="switchTab('templates')"
                    class="px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors"
                    :class="activeTab === 'templates'
                        ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'">
                Buat SPJ Baru (10 Template)
            </button>
            <button type="button" @click="switchTab('riwayat')"
                    class="px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors flex items-center gap-2"
                    :class="activeTab === 'riwayat'
                        ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'">
                <span>Data &amp; Monitoring Hasil SPJ</span>
                <template x-if="globalCounts.revisi > 0">
                    <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-rose-600 text-white"
                          x-text="globalCounts.revisi + ' Revisi'"></span>
                </template>
                <span class="px-2 py-0.5 rounded-md text-xs font-bold"
                      :class="activeTab === 'riwayat'
                        ? 'bg-white/20 text-white dark:bg-[#001F5B]/20 dark:text-[#001F5B]'
                        : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'"
                      x-text="documents.length"></span>
            </button>
        </div>

        {{-- ===================================================================== --}}
        {{-- TAB 1: BUAT SPJ BARU (10 TEMPLATE)                                    --}}
        {{-- ===================================================================== --}}
        <div x-show="activeTab === 'templates'" class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-4 shadow-xs">
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    Pilih template dokumen SPJ yang sesuai dengan kode rekening belanja RKA:
                </p>
                <div class="w-full sm:w-80 relative">
                    <input type="text" x-model="templateSearch" placeholder="Cari nama template atau kode rekening..."
                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                </div>
            </div>

            <template x-if="filteredTemplateCards.length === 0">
                <div class="p-10 text-center rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 text-sm text-slate-500 dark:text-slate-400">
                    Tidak ditemukan template SPJ yang sesuai kata kunci pencarian.
                </div>
            </template>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <template x-for="card in filteredTemplateCards" :key="card.key">
                    <a :href="card.route" wire:navigate
                       class="group block p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-all">
                        <div class="flex items-start justify-between gap-2 mb-3.5">
                            <div class="w-10 h-10 rounded-lg border flex items-center justify-center group-hover:scale-105 transition-transform"
                                 :class="card.iconBg">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="card.iconPath"/>
                                </svg>
                            </div>
                            <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300" x-text="card.badge"></span>
                        </div>
                        <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] transition-colors mb-1.5"
                            x-text="card.title"></h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed" x-text="card.desc"></p>
                    </a>
                </template>
            </div>
        </div>

        {{-- ===================================================================== --}}
        {{-- TAB 2: DATA & MONITORING HASIL SPJ                                    --}}
        {{-- ===================================================================== --}}
        <div x-show="activeTab === 'riwayat'" x-cloak class="space-y-5">

            {{-- 4 KPI Mini --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Dokumen SPJ</p>
                    <p class="text-2xl font-extrabold text-[#001F5B] dark:text-slate-100 mt-1" x-text="kpi.total"></p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1"
                       x-text="kpi.draft + ' Draft · ' + kpi.menunggu + ' Menunggu Periksa'"></p>
                </div>

                <div class="p-4 rounded-xl bg-white dark:bg-[#0f172a] border border-rose-200/80 dark:border-rose-900/50 shadow-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Perlu Revisi</p>
                    <p class="text-2xl font-extrabold text-rose-600 dark:text-rose-400 mt-1" x-text="kpi.revisi"></p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Menunggu perbaikan pembuat SPJ</p>
                </div>

                <div class="p-4 rounded-xl bg-white dark:bg-[#0f172a] border border-emerald-200/80 dark:border-emerald-900/50 shadow-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Valid / Selesai</p>
                    <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1" x-text="kpi.valid"></p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Telah diperiksa &amp; disetujui</p>
                </div>

                <div class="p-4 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Nilai Bruto &amp; Pajak</p>
                    <p class="text-xl font-extrabold text-[#001F5B] dark:text-[#FFC000] mt-1 break-words" x-text="formatRupiah(kpi.totalBruto)"></p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Pajak: <span class="font-semibold text-amber-600 dark:text-[#FFC000]" x-text="formatRupiah(kpi.totalPajak)"></span>
                    </p>
                </div>
            </div>

            {{-- Filter Bar --}}
            <div class="p-4 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                    <div class="lg:col-span-4">
                        <select x-model="filterTemplate"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">-- Semua Jenis Template SPJ --</option>
                            @foreach($labels as $tplKey => $tplName)
                                <option value="{{ $tplKey }}">{{ $tplName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-3">
                        <select x-model="filterStatus"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">-- Semua Status --</option>
                            <option value="draft">Draft</option>
                            <option value="menunggu_periksa">Menunggu Periksa</option>
                            <option value="revisi">Perlu Revisi</option>
                            <option value="valid">Valid / Selesai</option>
                        </select>
                    </div>
                    <div class="lg:col-span-4">
                        <input type="text" x-model="filterSearch" placeholder="Cari nomor SPJ, penerima, uraian, kode rekening..."
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                    <div class="lg:col-span-1 flex justify-end">
                        <button type="button" @click="filterTemplate = ''; filterStatus = ''; filterSearch = ''"
                                x-show="filterTemplate || filterStatus || filterSearch"
                                class="text-xs font-semibold text-[#001F5B] dark:text-[#FFC000] hover:underline whitespace-nowrap">
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            {{-- Table Data Hasil SPJ --}}
            <div class="rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm min-w-[1060px]">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="py-3.5 px-3 w-10 text-center">No</th>
                                <th class="py-3.5 px-3 w-44">Tanggal &amp; Nomor SPJ</th>
                                <th class="py-3.5 px-3 w-52">Template &amp; Rekening</th>
                                <th class="py-3.5 px-3">Penerima &amp; Uraian</th>
                                <th class="py-3.5 px-3 text-right w-44">Nilai Keuangan</th>
                                <th class="py-3.5 px-3 text-center w-36">Audit Kartu Kendali</th>
                                <th class="py-3.5 px-3 w-44">Status &amp; Catatan</th>
                                <th class="py-3.5 px-3 text-right w-52">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            <template x-if="filteredDocuments.length === 0">
                                <tr>
                                    <td colspan="8" class="py-12 px-4 text-center text-sm text-slate-400 dark:text-slate-500 italic">
                                        Belum ada data hasil SPJ yang tersimpan atau sesuai filter. Simpan draft/cetak dari salah satu 10 Template SPJ untuk memunculkan arsip di sini.
                                    </td>
                                </tr>
                            </template>

                            <template x-for="(doc, idx) in filteredDocuments" :key="doc.id">
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 align-top">
                                    <td class="py-3.5 px-3 text-center text-xs font-semibold text-slate-500 dark:text-slate-400" x-text="idx + 1"></td>

                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        <div class="font-semibold text-slate-800 dark:text-slate-100" x-text="doc.nomor_spj || '(Tanpa Nomor)'"></div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5" x-text="doc.tanggal_spj || '-'"></div>
                                        <template x-if="doc.creator?.name">
                                            <div class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5" x-text="'Oleh: ' + doc.creator.name"></div>
                                        </template>
                                    </td>

                                    <td class="py-3.5 px-3">
                                        <span class="inline-block px-2 py-0.5 rounded-md text-xs font-semibold bg-blue-50 dark:bg-[#FFC000]/15 text-[#001F5B] dark:text-[#FFC000]"
                                              x-text="templateLabels[doc.template_spj] || doc.template_spj"></span>
                                        <div class="mt-1">
                                            <code class="text-[11px] font-mono px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300"
                                                  x-text="doc.kode_rekening || '-'"></code>
                                        </div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 line-clamp-2" x-text="doc.sub_kegiatan || '-'"></p>
                                    </td>

                                    <td class="py-3.5 px-3 max-w-xs">
                                        <div class="font-semibold text-slate-800 dark:text-slate-100" x-text="doc.nama_penerima || '-'"></div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-2" x-text="doc.perihal || '-'"></p>
                                    </td>

                                    <td class="py-3.5 px-3 text-right whitespace-nowrap text-xs space-y-0.5">
                                        <div class="font-bold text-slate-800 dark:text-slate-100">
                                            <span class="text-[11px] font-normal text-slate-400 mr-1">Bruto</span>
                                            <span x-text="formatRupiah(doc.total_bruto)"></span>
                                        </div>
                                        <div class="text-amber-600 dark:text-[#FFC000]">
                                            <span class="text-[11px] text-slate-400 mr-1">Pajak</span>
                                            <span x-text="formatRupiah(doc.total_pajak)"></span>
                                        </div>
                                        <div class="font-semibold text-emerald-600 dark:text-emerald-400">
                                            <span class="text-[11px] font-normal text-slate-400 mr-1">Bersih</span>
                                            <span x-text="formatRupiah(doc.total_bersih)"></span>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                        <template x-if="!doc.transaksi">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                                                Mandiri (Non-KK)
                                            </span>
                                        </template>
                                        <template x-if="doc.transaksi && getKkDiff(doc) === 0">
                                            <div class="space-y-0.5">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                    &check; Cocok KK
                                                </span>
                                                <div class="text-[11px] text-slate-400" x-text="formatRupiah(doc.transaksi.jumlah)"></div>
                                            </div>
                                        </template>
                                        <template x-if="doc.transaksi && getKkDiff(doc) !== 0">
                                            <div class="space-y-0.5">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-300 dark:border-rose-800"
                                                      x-text="'Selisih ' + formatSignedRupiah(getKkDiff(doc))"></span>
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400"
                                                     x-text="'KK: ' + formatRupiah(doc.transaksi.jumlah)"></div>
                                            </div>
                                        </template>
                                    </td>

                                    <td class="py-3.5 px-3">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold border"
                                              :class="getStatusMeta(doc.status).badgeClass"
                                              x-text="getStatusMeta(doc.status).label"></span>
                                        <template x-if="doc.catatan_revisi">
                                            <p class="text-xs text-rose-600 dark:text-rose-400 italic mt-1 line-clamp-2" x-text="doc.catatan_revisi"></p>
                                        </template>
                                        <template x-if="doc.verifier?.name">
                                            <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1" x-text="'Pemeriksa: ' + doc.verifier.name"></p>
                                        </template>
                                    </td>

                                    <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                        <div class="inline-flex flex-wrap justify-end items-center gap-1.5">
                                            <button type="button" @click="openAuditModal(doc)"
                                                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90 transition-opacity">
                                                Periksa / Audit
                                            </button>
                                            <a :href="getEditUrl(doc)" wire:navigate
                                               class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 hover:opacity-80">
                                                Edit / Cetak
                                            </a>
                                            @if($canMutateSpj)
                                                <button type="button" @click="duplicateDoc(doc)"
                                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 hover:opacity-80">
                                                    Duplikasi
                                                </button>
                                                <button type="button" @click="deleteDoc(doc)"
                                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 hover:opacity-80">
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ===================================================================== --}}
        {{-- MODAL DETAIL AUDIT & VERIFIKASI SPJ                                   --}}
        {{-- ===================================================================== --}}
        <div x-show="auditModalOpen && auditDoc" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="auditModalOpen = false"
                 class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-5">
                <div class="flex items-start justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3.5">
                    <div>
                        <h3 class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Periksa &amp; Audit Dokumen SPJ</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"
                           x-text="auditDoc ? ((templateLabels[auditDoc.template_spj] || auditDoc.template_spj) + ' · ' + (auditDoc.nomor_spj || '(Tanpa Nomor)')) : ''"></p>
                    </div>
                    <button type="button" @click="auditModalOpen = false" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
                </div>

                <template x-if="auditDoc">
                    <div class="space-y-4">
                        {{-- Metadata Ringkas --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 text-sm">
                            <div>
                                <span class="block text-xs text-slate-500 dark:text-slate-400">Tanggal SPJ</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="auditDoc.tanggal_spj || '-'"></span>
                            </div>
                            <div>
                                <span class="block text-xs text-slate-500 dark:text-slate-400">Kode Rekening</span>
                                <code class="text-xs font-mono text-[#001F5B] dark:text-[#FFC000]" x-text="auditDoc.kode_rekening || '-'"></code>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="block text-xs text-slate-500 dark:text-slate-400">Sub Kegiatan</span>
                                <span class="font-medium text-slate-800 dark:text-slate-100" x-text="auditDoc.sub_kegiatan || '-'"></span>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="block text-xs text-slate-500 dark:text-slate-400">Penerima / Penyedia</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="auditDoc.nama_penerima || '-'"></span>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="block text-xs text-slate-500 dark:text-slate-400">Perihal / Uraian</span>
                                <span class="text-slate-700 dark:text-slate-300" x-text="auditDoc.perihal || '-'"></span>
                            </div>
                        </div>

                        {{-- Ringkasan Nominal --}}
                        <div class="grid grid-cols-3 gap-3">
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800">
                                <p class="text-xs text-slate-500 dark:text-slate-400">Total Bruto</p>
                                <p class="text-base font-bold text-[#001F5B] dark:text-slate-100 mt-1" x-text="formatRupiah(auditDoc.total_bruto)"></p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800">
                                <p class="text-xs text-slate-500 dark:text-slate-400">Total Pajak</p>
                                <p class="text-base font-bold text-amber-600 dark:text-[#FFC000] mt-1" x-text="formatRupiah(auditDoc.total_pajak)"></p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800">
                                <p class="text-xs text-slate-500 dark:text-slate-400">Total Bersih</p>
                                <p class="text-base font-bold text-emerald-600 dark:text-emerald-400 mt-1" x-text="formatRupiah(auditDoc.total_bersih)"></p>
                            </div>
                        </div>

                        {{-- Perbandingan Kartu Kendali --}}
                        <div class="p-4 rounded-xl border text-sm"
                             :class="!auditDoc.transaksi
                                ? 'bg-slate-50 dark:bg-slate-900/50 border-slate-200 dark:border-slate-800'
                                : (getKkDiff(auditDoc) === 0
                                    ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800'
                                    : 'bg-rose-50/70 dark:bg-rose-950/30 border-rose-300 dark:border-rose-800')">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Audit Kesesuaian Kartu Kendali</span>
                                <template x-if="!auditDoc.transaksi">
                                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Belum terhubung ke transaksi Kartu Kendali</span>
                                </template>
                                <template x-if="auditDoc.transaksi && getKkDiff(auditDoc) === 0">
                                    <span class="text-xs font-bold text-emerald-700 dark:text-emerald-300">&check; Nominal Bruto Cocok dengan Kartu Kendali</span>
                                </template>
                                <template x-if="auditDoc.transaksi && getKkDiff(auditDoc) !== 0">
                                    <span class="text-xs font-bold text-rose-700 dark:text-rose-300"
                                          x-text="'Selisih ' + formatSignedRupiah(getKkDiff(auditDoc))"></span>
                                </template>
                            </div>
                            <template x-if="auditDoc.transaksi">
                                <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-slate-600 dark:text-slate-300">
                                    <div>Nominal Transaksi KK: <strong x-text="formatRupiah(auditDoc.transaksi.jumlah)"></strong></div>
                                    <div>Tanggal Transaksi KK: <strong x-text="auditDoc.transaksi.tanggal"></strong></div>
                                    <div class="sm:col-span-2">Uraian KK: <span x-text="auditDoc.transaksi.uraian"></span></div>
                                </div>
                            </template>
                        </div>

                        {{-- Form Verifikasi Status --}}
                        <form @submit.prevent="submitAuditStatus()" class="space-y-4 pt-2 border-t border-slate-200 dark:border-slate-800">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Keputusan Status Pemeriksaan</label>
                                <select x-model="auditForm.status" {{ $canMutateSpj ? '' : 'disabled' }}
                                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    <option value="draft">Draft</option>
                                    <option value="menunggu_periksa">Menunggu Periksa</option>
                                    <option value="revisi">Perlu Revisi</option>
                                    <option value="valid">Valid / Disetujui</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Catatan Pemeriksaan / Revisi
                                    <span x-show="auditForm.status === 'revisi'" class="text-rose-500 text-xs font-normal">(Disarankan isi alasan revisi agar jelas saat dibuka di editor)</span>
                                </label>
                                <textarea x-model="auditForm.catatan_revisi" rows="3" {{ $canMutateSpj ? '' : 'disabled' }}
                                          placeholder="Contoh: Tarif PPh 23 belum sesuai NPWP penyedia, atau total bruto berbeda dengan Kartu Kendali..."
                                          class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]"></textarea>
                            </div>

                            <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                                <a :href="getEditUrl(auditDoc)" wire:navigate
                                   class="px-3.5 py-2 rounded-lg text-sm font-semibold border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 hover:opacity-80">
                                    Buka di Editor Template &rarr;
                                </a>
                                <div class="flex items-center gap-2.5">
                                    <button type="button" @click="auditModalOpen = false"
                                            class="px-4 py-2 rounded-lg text-sm font-semibold border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                                        Tutup
                                    </button>
                                    @if($canMutateSpj)
                                        <button type="submit" :disabled="auditSaving"
                                                class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90 disabled:opacity-50">
                                            <span x-text="auditSaving ? 'Menyimpan...' : 'Simpan Hasil Audit'"></span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </form>
                    </div>
                </template>
            </div>
        </div>
    </div>

<script>
    window.templateKeuanganApp = function () {
        const statusUrlTemplate = @json(route('spj_documents.updateStatus', ['spjDocument' => '__ID__']));
        const duplicateUrlTemplate = @json(route('spj_documents.duplicate', ['spjDocument' => '__ID__']));
        const deleteUrlTemplate = @json(route('spj_documents.destroy', ['spjDocument' => '__ID__']));

        return {
            csrfToken: '{{ csrf_token() }}',
            activeTab: @json($startTab),
            templateSearch: '',
            templateCards: @json($templateCards),
            templateLabels: @json($labels),
            templateRoutes: @json($routes),
            documents: @json($docs),

            filterTemplate: '',
            filterStatus: '',
            filterSearch: '',

            auditModalOpen: false,
            auditDoc: null,
            auditSaving: false,
            auditForm: {
                status: 'valid',
                catatan_revisi: '',
            },

            toast: { show: false, type: 'success', message: '' },

            notify(message, type = 'success') {
                this.toast = { show: true, type, message };
                setTimeout(() => { this.toast.show = false; }, 5000);
            },

            switchTab(tab) {
                this.activeTab = tab;
                try {
                    const url = new URL(window.location.href);
                    if (tab === 'riwayat') url.searchParams.set('tab', 'riwayat');
                    else url.searchParams.delete('tab');
                    window.history.replaceState({}, '', url.toString());
                } catch (e) {}
            },

            get filteredTemplateCards() {
                const kw = (this.templateSearch || '').trim().toLowerCase();
                if (!kw) return this.templateCards;
                return this.templateCards.filter(c =>
                    `${c.title} ${c.badge} ${c.desc}`.toLowerCase().includes(kw)
                );
            },

            get globalCounts() {
                return {
                    revisi: this.documents.filter(d => d.status === 'revisi').length,
                };
            },

            get filteredDocuments() {
                const kw = (this.filterSearch || '').trim().toLowerCase();
                return this.documents.filter(d => {
                    if (this.filterTemplate && d.template_spj !== this.filterTemplate) return false;
                    if (this.filterStatus && d.status !== this.filterStatus) return false;
                    if (kw) {
                        const hay = [
                            d.nomor_spj,
                            d.nama_penerima,
                            d.perihal,
                            d.kode_rekening,
                            d.sub_kegiatan,
                            this.templateLabels[d.template_spj] || d.template_spj,
                        ].join(' ').toLowerCase();
                        if (!hay.includes(kw)) return false;
                    }
                    return true;
                });
            },

            get kpi() {
                const list = this.filteredDocuments;
                return {
                    total: list.length,
                    draft: list.filter(d => d.status === 'draft').length,
                    menunggu: list.filter(d => d.status === 'menunggu_periksa').length,
                    revisi: list.filter(d => d.status === 'revisi').length,
                    valid: list.filter(d => d.status === 'valid').length,
                    totalBruto: list.reduce((s, d) => s + (Number(d.total_bruto) || 0), 0),
                    totalPajak: list.reduce((s, d) => s + (Number(d.total_pajak) || 0), 0),
                };
            },

            getKkDiff(doc) {
                if (!doc || !doc.transaksi) return 0;
                return Math.round((Number(doc.total_bruto) || 0) - (Number(doc.transaksi.jumlah) || 0));
            },

            getStatusMeta(status) {
                if (status === 'valid') {
                    return {
                        label: 'Valid / Selesai',
                        badgeClass: 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                    };
                }
                if (status === 'revisi') {
                    return {
                        label: 'Perlu Revisi',
                        badgeClass: 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-300 dark:border-rose-800',
                    };
                }
                if (status === 'menunggu_periksa') {
                    return {
                        label: 'Menunggu Periksa',
                        badgeClass: 'bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-[#FFC000] border-amber-200 dark:border-amber-800',
                    };
                }
                return {
                    label: 'Draft',
                    badgeClass: 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                };
            },

            getEditUrl(doc) {
                const base = this.templateRoutes[doc.template_spj] || this.templateRoutes.spj;
                return `${base}?spj_id=${doc.id}`;
            },

            formatRupiah(n) {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0,
                }).format(Number(n) || 0);
            },

            formatSignedRupiah(n) {
                const num = Number(n) || 0;
                const prefix = num > 0 ? '+' : (num < 0 ? '-' : '');
                return prefix + this.formatRupiah(Math.abs(num));
            },

            openAuditModal(doc) {
                this.auditDoc = doc;
                this.auditForm = {
                    status: doc.status || 'draft',
                    catatan_revisi: doc.catatan_revisi || '',
                };
                this.auditModalOpen = true;
            },

            async submitAuditStatus() {
                if (!this.auditDoc) return;
                this.auditSaving = true;
                try {
                    const url = statusUrlTemplate.replace('__ID__', String(this.auditDoc.id));
                    const res = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify(this.auditForm),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok && json.success && json.data) {
                        const idx = this.documents.findIndex(d => Number(d.id) === Number(json.data.id));
                        if (idx !== -1) this.documents.splice(idx, 1, json.data);
                        this.auditDoc = json.data;
                        this.auditModalOpen = false;
                        this.notify(json.message || 'Status pemeriksaan SPJ diperbarui.');
                    } else {
                        this.notify(json.message || 'Gagal memperbarui status SPJ.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                } finally {
                    this.auditSaving = false;
                }
            },

            async duplicateDoc(doc) {
                if (!confirm(`Duplikasi dokumen SPJ "${doc.nomor_spj || '(Tanpa Nomor)'}" menjadi draft baru?`)) return;
                try {
                    const url = duplicateUrlTemplate.replace('__ID__', String(doc.id));
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok && json.success && json.data) {
                        this.documents.unshift(json.data);
                        if (json.edit_url && confirm('Dokumen SPJ berhasil diduplikasi! Buka draft salinan baru di editor sekarang?')) {
                            window.location.href = json.edit_url;
                            return;
                        }
                        this.notify(json.message || 'Dokumen SPJ berhasil diduplikasi.');
                    } else {
                        this.notify(json.message || 'Gagal menduplikasi dokumen SPJ.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                }
            },

            async deleteDoc(doc) {
                if (!confirm(`Hapus arsip dokumen SPJ "${doc.nomor_spj || '(Tanpa Nomor)'}"? Transaksi Kartu Kendali asalnya tidak akan terhapus.`)) return;
                try {
                    const url = deleteUrlTemplate.replace('__ID__', String(doc.id));
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok && json.success) {
                        this.documents = this.documents.filter(d => Number(d.id) !== Number(doc.id));
                        this.notify(json.message || 'Arsip dokumen SPJ berhasil dihapus.');
                    } else {
                        this.notify(json.message || 'Gagal menghapus dokumen SPJ.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                }
            },
        };
    };
</script>
</x-app-layout>
