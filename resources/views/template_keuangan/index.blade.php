<x-app-layout>
    @php
        $canMutateSpj = auth()->check() && auth()->user()->canAny(['kelola kartu kendali', 'input transaksi kartu kendali']);
        $docs = ($spjDocuments ?? collect())->values();
        $rekananList = ($rekananSpjs ?? collect())->values();
        $pejabatList = ($pejabatSpjs ?? collect())->values();
        $rekananCategories = \App\Models\RekananSpj::KATEGORI_LIST;
        $rekananGolongans = \App\Models\RekananSpj::GOLONGAN_LIST;
        $pejabatPeranLabels = \App\Models\PejabatSpj::PERAN_LABELS;
        $startTab = $initialTab ?? (in_array(request()->query('tab'), ['templates', 'riwayat', 'pajak'], true) ? request()->query('tab') : 'templates');
        $labels = $templateLabels ?? \App\Models\SpjDocument::TEMPLATE_LABELS;
        $checklistMap = $checklistTemplates ?? \App\Models\SpjDocument::checklistTemplates();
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
                Template &amp; Monitoring SPJ
            </h2>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-master-spj-modal'))"
                        class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold bg-[#001F5B] hover:bg-[#001744] text-white dark:bg-[#FFC000] dark:hover:bg-[#e6ad00] dark:text-[#001F5B] shadow-xs transition-colors">
                    Kelola Master Rekanan &amp; Pejabat
                </button>
                <a href="{{ route('kartukendali.index') }}" wire:navigate
                   class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">
                    Kartu Kendali &rarr;
                </a>
            </div>
        </div>
    </x-slot>

    <div x-data="templateKeuanganApp()" @open-master-spj-modal.window="openMasterModal()" class="space-y-6">

        {{-- Toast Notification --}}
        <div x-show="toast.show" x-cloak
             class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border text-sm font-medium shadow-xs"
             :class="toast.type === 'error'
                ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300'
                : 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300'">
            <span x-text="toast.message"></span>
            <button type="button" @click="toast.show = false" class="opacity-70 hover:opacity-100 text-lg font-bold leading-none">&times;</button>
        </div>

        {{-- 3 Main Tabs --}}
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
            <button type="button" @click="switchTab('pajak')"
                    class="px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors flex items-center gap-2"
                    :class="activeTab === 'pajak'
                        ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'">
                <span>Rekap Pajak &amp; Setoran (NTPN)</span>
                <template x-if="globalCounts.belumDisetor > 0">
                    <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-amber-500 text-white"
                          x-text="globalCounts.belumDisetor + ' Belum Setor'"></span>
                </template>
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
                                        <template x-if="doc.nomor_bku">
                                            <div class="text-[11px] font-mono text-[#001F5B] dark:text-[#FFC000] mt-0.5" x-text="'BKU: ' + doc.nomor_bku"></div>
                                        </template>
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
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold border"
                                                  :class="getStatusMeta(doc.status).badgeClass"
                                                  x-text="getStatusMeta(doc.status).label"></span>
                                            <template x-if="doc.is_locked">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-[#001F5B]/10 dark:bg-[#FFC000]/20 text-[#001F5B] dark:text-[#FFC000] border border-[#001F5B]/20 dark:border-[#FFC000]/40"
                                                      title="Dokumen SPJ sah dan terkunci">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                                    </svg>
                                                    <span>Terkunci</span>
                                                </span>
                                            </template>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-semibold border"
                                                  :class="getChecklistProgress(doc).done >= getChecklistProgress(doc).total && getChecklistProgress(doc).total > 0
                                                    ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                                    : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
                                                  x-text="getChecklistProgress(doc).done + '/' + getChecklistProgress(doc).total + ' Berkas'"></span>
                                            <template x-if="doc.file_spj_final">
                                                <a :href="getFinalPdfUrl(doc)" target="_blank" rel="noopener"
                                                   class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-semibold bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 hover:underline">
                                                    PDF Final &check;
                                                </a>
                                            </template>
                                        </div>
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
        {{-- TAB 3: REKAP PAJAK & SETORAN (NTPN)                                   --}}
        {{-- ===================================================================== --}}
        <div x-show="activeTab === 'pajak'" x-cloak class="space-y-5">

            {{-- Filter Bar & Export CSV --}}
            <div class="p-4 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                    <div class="lg:col-span-2">
                        <select x-model="taxFilterYear"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">Semua Tahun</option>
                            <template x-for="yr in availableTaxYears" :key="yr">
                                <option :value="yr" x-text="'Tahun ' + yr"></option>
                            </template>
                        </select>
                    </div>
                    <div class="lg:col-span-3">
                        <select x-model="taxFilterPeriode"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">Semua Bulan / Periode</option>
                            <optgroup label="Triwulan">
                                <option value="tw:1">Triwulan I (Jan - Mar)</option>
                                <option value="tw:2">Triwulan II (Apr - Jun)</option>
                                <option value="tw:3">Triwulan III (Jul - Sep)</option>
                                <option value="tw:4">Triwulan IV (Okt - Des)</option>
                            </optgroup>
                            <optgroup label="Per Bulan">
                                <option value="m:1">Januari</option>
                                <option value="m:2">Februari</option>
                                <option value="m:3">Maret</option>
                                <option value="m:4">April</option>
                                <option value="m:5">Mei</option>
                                <option value="m:6">Juni</option>
                                <option value="m:7">Juli</option>
                                <option value="m:8">Agustus</option>
                                <option value="m:9">September</option>
                                <option value="m:10">Oktober</option>
                                <option value="m:11">November</option>
                                <option value="m:12">Desember</option>
                            </optgroup>
                        </select>
                    </div>
                    <div class="lg:col-span-3">
                        <select x-model="taxFilterStatus"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">Semua Status Setor</option>
                            <option value="belum_disetor">Belum Disetor</option>
                            <option value="sudah_disetor">Sudah Disetor</option>
                        </select>
                    </div>
                    <div class="lg:col-span-4 flex flex-wrap justify-end items-center gap-2">
                        <button type="button" @click="taxFilterYear = ''; taxFilterPeriode = ''; taxFilterStatus = ''"
                                x-show="taxFilterYear || taxFilterPeriode || taxFilterStatus"
                                class="text-xs font-semibold text-[#001F5B] dark:text-[#FFC000] hover:underline px-2">
                            Reset
                        </button>
                        @if($canMutateSpj)
                            <a :href="taxExportUrl"
                               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-lg text-xs sm:text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span>Export Rekap Pajak (Excel/CSV)</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- 6 Kartu Ringkasan Pajak --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3.5">
                <div class="p-4 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total PPh Pasal 21</p>
                    <p class="text-lg font-extrabold text-[#001F5B] dark:text-slate-100 mt-1" x-text="formatRupiah(taxSummary.pph21)"></p>
                </div>
                <div class="p-4 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total PPh Pasal 22</p>
                    <p class="text-lg font-extrabold text-[#001F5B] dark:text-slate-100 mt-1" x-text="formatRupiah(taxSummary.pph22)"></p>
                </div>
                <div class="p-4 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total PPh Pasal 23</p>
                    <p class="text-lg font-extrabold text-[#001F5B] dark:text-slate-100 mt-1" x-text="formatRupiah(taxSummary.pph23)"></p>
                </div>
                <div class="p-4 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total PPN</p>
                    <p class="text-lg font-extrabold text-[#001F5B] dark:text-slate-100 mt-1" x-text="formatRupiah(taxSummary.ppn)"></p>
                </div>
                <div class="p-4 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total PB1 (Restoran)</p>
                    <p class="text-lg font-extrabold text-[#001F5B] dark:text-slate-100 mt-1" x-text="formatRupiah(taxSummary.pb1)"></p>
                </div>
                <div class="p-4 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 shadow-xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-amber-800 dark:text-[#FFC000]">Pajak Belum Disetor</p>
                    <p class="text-lg font-extrabold text-rose-600 dark:text-rose-400 mt-1" x-text="formatRupiah(taxSummary.belumDisetorNominal)"></p>
                    <p class="text-[11px] text-amber-800/80 dark:text-amber-300/80 mt-0.5"
                       x-text="taxSummary.belumDisetorCount + ' SPJ menunggu NTPN'"></p>
                </div>
            </div>

            {{-- Tabel Rekap Setoran Pajak --}}
            <div class="rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs min-w-[1160px]">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="py-3 px-3 w-10 text-center">No</th>
                                <th class="py-3 px-3 w-40">Tanggal &amp; No. SPJ / BKU</th>
                                <th class="py-3 px-3 w-52">Penerima &amp; Jenis SPJ</th>
                                <th class="py-3 px-2.5 text-right">Bruto</th>
                                <th class="py-3 px-2.5 text-right">PPh 21</th>
                                <th class="py-3 px-2.5 text-right">PPh 22</th>
                                <th class="py-3 px-2.5 text-right">PPh 23</th>
                                <th class="py-3 px-2.5 text-right">PPN</th>
                                <th class="py-3 px-2.5 text-right">PB1</th>
                                <th class="py-3 px-2.5 text-right">Total Pajak</th>
                                <th class="py-3 px-3 w-44">Status &amp; NTPN</th>
                                <th class="py-3 px-3 text-right w-36">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            <template x-if="filteredTaxDocuments.length === 0">
                                <tr>
                                    <td colspan="12" class="py-12 px-4 text-center text-sm text-slate-400 dark:text-slate-500 italic">
                                        Tidak ada dokumen SPJ berpajak pada periode / filter yang dipilih.
                                    </td>
                                </tr>
                            </template>

                            <template x-for="(doc, idx) in filteredTaxDocuments" :key="'tax-' + doc.id">
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 align-top">
                                    <td class="py-3 px-3 text-center font-semibold text-slate-500" x-text="idx + 1"></td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <div class="font-semibold text-slate-800 dark:text-slate-100" x-text="doc.nomor_spj || '(Tanpa Nomor)'"></div>
                                        <template x-if="doc.nomor_bku">
                                            <div class="text-[11px] font-mono text-[#001F5B] dark:text-[#FFC000]" x-text="'BKU: ' + doc.nomor_bku"></div>
                                        </template>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400" x-text="doc.tanggal_spj || '-'"></div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-slate-800 dark:text-slate-100" x-text="doc.nama_penerima || '-'"></div>
                                        <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-50 dark:bg-[#FFC000]/15 text-[#001F5B] dark:text-[#FFC000]"
                                              x-text="templateLabels[doc.template_spj] || doc.template_spj"></span>
                                    </td>
                                    <td class="py-3 px-2.5 text-right whitespace-nowrap font-medium text-slate-700 dark:text-slate-300" x-text="formatRupiah(doc.total_bruto)"></td>
                                    <td class="py-3 px-2.5 text-right whitespace-nowrap text-slate-600 dark:text-slate-300" x-text="formatTaxCell(getDocRincianPajak(doc).pph21)"></td>
                                    <td class="py-3 px-2.5 text-right whitespace-nowrap text-slate-600 dark:text-slate-300" x-text="formatTaxCell(getDocRincianPajak(doc).pph22)"></td>
                                    <td class="py-3 px-2.5 text-right whitespace-nowrap text-slate-600 dark:text-slate-300" x-text="formatTaxCell(getDocRincianPajak(doc).pph23)"></td>
                                    <td class="py-3 px-2.5 text-right whitespace-nowrap text-slate-600 dark:text-slate-300" x-text="formatTaxCell(getDocRincianPajak(doc).ppn)"></td>
                                    <td class="py-3 px-2.5 text-right whitespace-nowrap text-slate-600 dark:text-slate-300" x-text="formatTaxCell(getDocRincianPajak(doc).pb1)"></td>
                                    <td class="py-3 px-2.5 text-right whitespace-nowrap font-bold text-[#001F5B] dark:text-[#FFC000]" x-text="formatRupiah(doc.total_pajak)"></td>
                                    <td class="py-3 px-3">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border"
                                              :class="doc.status_setor_pajak === 'sudah_disetor'
                                                ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                                : 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-[#FFC000] border-amber-300 dark:border-amber-800'"
                                              x-text="doc.status_setor_pajak === 'sudah_disetor' ? 'Sudah Disetor' : 'Belum Disetor'"></span>
                                        <template x-if="doc.ntpn_billing">
                                            <div class="font-mono text-[11px] text-slate-700 dark:text-slate-300 mt-1 break-all" x-text="'NTPN: ' + doc.ntpn_billing"></div>
                                        </template>
                                        <template x-if="doc.tanggal_setor_pajak">
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400" x-text="'Tgl Setor: ' + doc.tanggal_setor_pajak"></div>
                                        </template>
                                    </td>
                                    <td class="py-3 px-3 text-right whitespace-nowrap">
                                        @if($canMutateSpj)
                                            <button type="button" @click="openTaxModal(doc)"
                                                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90">
                                                Catat NTPN / Setor
                                            </button>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot x-show="filteredTaxDocuments.length > 0" class="bg-slate-50 dark:bg-slate-900 border-t-2 border-slate-200 dark:border-slate-700 font-bold text-slate-800 dark:text-slate-100">
                            <tr>
                                <td colspan="3" class="py-3 px-3 text-right uppercase tracking-wider text-[11px]">Total Terfilter</td>
                                <td class="py-3 px-2.5 text-right whitespace-nowrap" x-text="formatRupiah(taxSummary.totalBruto)"></td>
                                <td class="py-3 px-2.5 text-right whitespace-nowrap" x-text="formatRupiah(taxSummary.pph21)"></td>
                                <td class="py-3 px-2.5 text-right whitespace-nowrap" x-text="formatRupiah(taxSummary.pph22)"></td>
                                <td class="py-3 px-2.5 text-right whitespace-nowrap" x-text="formatRupiah(taxSummary.pph23)"></td>
                                <td class="py-3 px-2.5 text-right whitespace-nowrap" x-text="formatRupiah(taxSummary.ppn)"></td>
                                <td class="py-3 px-2.5 text-right whitespace-nowrap" x-text="formatRupiah(taxSummary.pb1)"></td>
                                <td class="py-3 px-2.5 text-right whitespace-nowrap text-[#001F5B] dark:text-[#FFC000]" x-text="formatRupiah(taxSummary.totalPajak)"></td>
                                <td colspan="2" class="py-3 px-3 text-right text-[11px] font-semibold text-emerald-600 dark:text-emerald-400"
                                    x-text="'Sudah Setor: ' + formatRupiah(taxSummary.sudahDisetorNominal)"></td>
                            </tr>
                        </tfoot>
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
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 text-sm">
                            <div>
                                <span class="block text-xs text-slate-500 dark:text-slate-400">Tanggal SPJ</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="auditDoc.tanggal_spj || '-'"></span>
                            </div>
                            <div>
                                <span class="block text-xs text-slate-500 dark:text-slate-400">Nomor BKU</span>
                                <span class="font-mono text-xs font-semibold text-[#001F5B] dark:text-[#FFC000]" x-text="auditDoc.nomor_bku || '-'"></span>
                            </div>
                            <div>
                                <span class="block text-xs text-slate-500 dark:text-slate-400">Kode Rekening</span>
                                <code class="text-xs font-mono text-[#001F5B] dark:text-[#FFC000]" x-text="auditDoc.kode_rekening || '-'"></code>
                            </div>
                            <div class="sm:col-span-3">
                                <span class="block text-xs text-slate-500 dark:text-slate-400">Sub Kegiatan</span>
                                <span class="font-medium text-slate-800 dark:text-slate-100" x-text="auditDoc.sub_kegiatan || '-'"></span>
                            </div>
                            <div class="sm:col-span-3">
                                <span class="block text-xs text-slate-500 dark:text-slate-400">Penerima / Penyedia</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="auditDoc.nama_penerima || '-'"></span>
                            </div>
                            <div class="sm:col-span-3">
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

                        {{-- Seksi Checklist Kelengkapan Berkas --}}
                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Checklist Kelengkapan Berkas SPJ</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400"
                                       x-text="auditChecklistProgress.done + ' dari ' + auditChecklistProgress.total + ' berkas terverifikasi (' + auditChecklistProgress.percent + '%)'"></p>
                                </div>
                                @if($canMutateSpj)
                                    <button type="button" @click="toggleAllAuditChecklist()"
                                            class="text-xs font-semibold text-[#001F5B] dark:text-[#FFC000] hover:underline"
                                            x-text="auditChecklistProgress.done === auditChecklistProgress.total ? 'Kosongkan Semua' : 'Centang Semua'"></button>
                                @endif
                            </div>

                            <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-300"
                                     :class="auditChecklistProgress.percent === 100 ? 'bg-emerald-500' : 'bg-[#001F5B] dark:bg-[#FFC000]'"
                                     :style="'width: ' + auditChecklistProgress.percent + '%'"></div>
                            </div>

                            <div class="space-y-1.5">
                                <template x-for="(itemLabel, idx) in getChecklistItems(auditDoc.template_spj)" :key="'chk-' + idx">
                                    <label class="flex items-start gap-2.5 p-2 rounded-lg hover:bg-white dark:hover:bg-slate-800/70 cursor-pointer text-xs text-slate-700 dark:text-slate-200">
                                        <input type="checkbox"
                                               :checked="auditForm.checklist_berkas.includes(itemLabel)"
                                               @change="toggleAuditChecklistItem(itemLabel)"
                                               {{ $canMutateSpj ? '' : 'disabled' }}
                                               class="mt-0.5 w-4 h-4 rounded text-[#001F5B] border-slate-300 dark:border-slate-600 focus:ring-[#001F5B]">
                                        <span :class="auditForm.checklist_berkas.includes(itemLabel) ? 'font-semibold text-emerald-700 dark:text-emerald-300' : ''"
                                              x-text="itemLabel"></span>
                                    </label>
                                </template>
                            </div>
                        </div>

                        {{-- Seksi Arsip PDF SPJ Final (Sudah TTD) --}}
                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Arsip PDF SPJ Final (Sudah TTD)</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Unggah hasil scan/arsip PDF final yang telah ditandatangani (maks. 15 MB).</p>
                                </div>
                                <template x-if="auditDoc.file_spj_final">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                        Arsip Tersedia &check;
                                    </span>
                                </template>
                            </div>

                            <template x-if="auditDoc.file_spj_final">
                                <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs">
                                    <span class="font-mono text-slate-600 dark:text-slate-300 truncate max-w-xs" x-text="auditDoc.file_spj_final.split('/').pop()"></span>
                                    <div class="flex items-center gap-2">
                                        <a :href="getFinalPdfUrl(auditDoc)" target="_blank" rel="noopener"
                                           class="px-2.5 py-1 rounded-md font-semibold bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 hover:opacity-85">
                                            Lihat PDF Final
                                        </a>
                                        @if($canMutateSpj)
                                            <button type="button" @click="deleteAuditFinalPdf()" :disabled="auditPdfUploading"
                                                    class="px-2.5 py-1 rounded-md font-semibold bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800 hover:opacity-85 disabled:opacity-50">
                                                Hapus PDF
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </template>

                            @if($canMutateSpj)
                                <div class="flex flex-wrap items-center gap-2">
                                    <input type="file" x-ref="auditPdfInput" accept="application/pdf,.pdf"
                                           class="flex-1 min-w-[200px] text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#001F5B] file:text-white dark:file:bg-[#FFC000] dark:file:text-[#001F5B] hover:file:opacity-90">
                                    <button type="button" @click="uploadAuditFinalPdf()" :disabled="auditPdfUploading"
                                            class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90 disabled:opacity-50">
                                        <span x-text="auditPdfUploading ? 'Mengunggah...' : (auditDoc.file_spj_final ? 'Ganti PDF Final' : 'Unggah PDF Final')"></span>
                                    </button>
                                </div>
                            @endif
                        </div>

                        {{-- Banner Status Kunci & Tombol Buka Kunci --}}
                        <template x-if="auditDoc.is_locked">
                            <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 flex flex-wrap items-center justify-between gap-3">
                                <div class="text-xs text-amber-900 dark:text-amber-200">
                                    <p class="font-bold">Dokumen SPJ Saat Ini Terkunci (Status VALID)</p>
                                    <p class="mt-0.5">Perubahan data dari editor template SPJ diblokir otomatis agar arsip sah tidak berubah tidak sengaja.</p>
                                </div>
                                @if($canMutateSpj)
                                    <button type="button" @click="toggleAuditLock(false)" :disabled="auditLockToggling"
                                            class="px-3.5 py-2 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-xs disabled:opacity-50 whitespace-nowrap">
                                        <span x-text="auditLockToggling ? 'Memproses...' : 'Buka Kunci untuk Revisi'"></span>
                                    </button>
                                @endif
                            </div>
                        </template>

                        {{-- Form Verifikasi Status --}}
                        <form @submit.prevent="submitAuditStatus()" class="space-y-4 pt-2 border-t border-slate-200 dark:border-slate-800">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Keputusan Status Pemeriksaan</label>
                                <select x-model="auditForm.status" {{ $canMutateSpj ? '' : 'disabled' }}
                                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    <option value="draft">Draft</option>
                                    <option value="menunggu_periksa">Menunggu Periksa</option>
                                    <option value="revisi">Perlu Revisi</option>
                                    <option value="valid">Valid / Disetujui (Otomatis Kunci Dokumen)</option>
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

        {{-- Modal CRUD Master Rekanan & Pejabat Penandatangan SPJ --}}
        <div x-show="masterModalOpen" x-cloak
             @keydown.escape.window="masterModalOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-3 sm:p-6">
            <div @click.outside="masterModalOpen = false"
                 class="w-full max-w-6xl max-h-[92vh] flex flex-col rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/70">
                    <div>
                        <h3 class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Master Rekanan / Penerima &amp; Pejabat Penandatangan SPJ</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Kelola database penyedia, penerima honorarium (beserta status NPWP untuk auto-tarif pajak), dan pejabat PA/PPTK/Bendahara.</p>
                    </div>
                    <button type="button" @click="masterModalOpen = false"
                            class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-800 dark:hover:text-white hover:bg-slate-200/70 dark:hover:bg-slate-800 text-xl leading-none">&times;</button>
                </div>

                {{-- Sub-tab Selector --}}
                <div class="px-5 pt-3 pb-2 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center gap-2 bg-white dark:bg-[#0f172a]">
                    <button type="button" @click="masterTab = 'rekanan'"
                            class="px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors"
                            :class="masterTab === 'rekanan'
                                ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                                : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'">
                        Master Rekanan / Penerima (<span x-text="rekanans.length"></span>)
                    </button>
                    <button type="button" @click="masterTab = 'pejabat'"
                            class="px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors"
                            :class="masterTab === 'pejabat'
                                ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                                : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'">
                        Pejabat Penandatangan PA / PPTK / Bendahara (<span x-text="pejabats.length"></span>)
                    </button>
                </div>

                <div class="p-5 overflow-y-auto space-y-5">
                    {{-- SUB-TAB 1: MASTER REKANAN / PENERIMA --}}
                    <div x-show="masterTab === 'rekanan'" class="space-y-4">
                        @if($canMutateSpj)
                            <form @submit.prevent="submitRekananForm()" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 p-4 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]"
                                        x-text="rekananForm.id ? 'Edit Master Rekanan / Penerima' : 'Tambah Rekanan / Penerima Baru'"></h4>
                                    <button type="button" x-show="rekananForm.id" @click="resetRekananForm()"
                                            class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline">Batal Edit</button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                    <div class="sm:col-span-4">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Kategori</label>
                                        <select x-model="rekananForm.kategori"
                                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                            @foreach($rekananCategories as $kat)
                                                <option value="{{ $kat }}">{{ $kat }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="sm:col-span-4">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Rekanan / Penerima *</label>
                                        <input type="text" x-model="rekananForm.nama_rekanan" required placeholder="CV / Warung / Nama Perorangan"
                                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    </div>
                                    <div class="sm:col-span-4">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Pimpinan / Penandatangan</label>
                                        <input type="text" x-model="rekananForm.nama_pimpinan" placeholder="Pemilik / Direktur / Penerima"
                                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    </div>
                                    <div class="sm:col-span-4">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Instansi / Jabatan</label>
                                        <input type="text" x-model="rekananForm.jabatan_instansi" placeholder="Instansi asal / jabatan"
                                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Golongan</label>
                                        <select x-model="rekananForm.golongan"
                                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                            @foreach($rekananGolongans as $gol)
                                                <option value="{{ $gol }}">{{ $gol }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2 flex items-end pb-2">
                                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                            <input type="checkbox" x-model="rekananForm.has_npwp"
                                                   class="w-4 h-4 rounded text-[#001F5B] border-slate-300 dark:border-slate-600 focus:ring-[#001F5B]">
                                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Memiliki NPWP</span>
                                        </label>
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nomor NPWP</label>
                                        <input type="text" x-model="rekananForm.npwp" :disabled="!rekananForm.has_npwp" placeholder="00.000.000.0-000.000"
                                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 disabled:opacity-50 text-sm font-mono text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">NIK / NIP</label>
                                        <input type="text" x-model="rekananForm.nik_nip" placeholder="NIK atau NIP"
                                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm font-mono text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Bank</label>
                                        <input type="text" x-model="rekananForm.nama_bank" placeholder="Bank Kalsel"
                                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">No. Rekening</label>
                                        <input type="text" x-model="rekananForm.nomor_rekening" placeholder="003.00.xx.xxxxx.x"
                                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm font-mono text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    </div>
                                    <div class="sm:col-span-3 flex items-end">
                                        <button type="submit" :disabled="rekananSaving"
                                                class="w-full py-2 px-4 rounded-lg text-sm font-semibold bg-[#001F5B] hover:bg-[#001744] text-white dark:bg-[#FFC000] dark:hover:bg-[#e6ad00] dark:text-[#001F5B] disabled:opacity-50 transition-colors">
                                            <span x-text="rekananSaving ? 'Menyimpan...' : (rekananForm.id ? 'Simpan Perubahan' : 'Simpan Rekanan')"></span>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <input type="text" x-model="rekananSearch" placeholder="Cari rekanan / pimpinan / NPWP / rekening..."
                                       class="w-full sm:w-72 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                <select x-model="rekananFilterKategori"
                                        class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    <option value="">Semua Kategori</option>
                                    @foreach($rekananCategories as $kat)
                                        <option value="{{ $kat }}">{{ $kat }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                                  x-text="filteredRekanans.length + ' dari ' + rekanans.length + ' data'"></span>
                        </div>

                        <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 uppercase tracking-wider text-[11px]">
                                    <tr>
                                        <th class="px-3 py-2.5">Kategori</th>
                                        <th class="px-3 py-2.5">Nama Rekanan / Penerima</th>
                                        <th class="px-3 py-2.5">Status NPWP</th>
                                        <th class="px-3 py-2.5">Golongan &amp; Rekening</th>
                                        @if($canMutateSpj)
                                            <th class="px-3 py-2.5 text-right w-32">Aksi</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800 bg-white dark:bg-slate-950 text-slate-700 dark:text-slate-200">
                                    <template x-if="filteredRekanans.length === 0">
                                        <tr>
                                            <td colspan="5" class="px-4 py-6 text-center text-slate-400 italic">Belum ada data rekanan yang cocok.</td>
                                        </tr>
                                    </template>
                                    <template x-for="r in filteredRekanans" :key="r.id">
                                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-900/60">
                                            <td class="px-3 py-2.5 align-top">
                                                <span class="inline-block px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 font-semibold text-[11px]" x-text="r.kategori"></span>
                                            </td>
                                            <td class="px-3 py-2.5 align-top">
                                                <div class="font-bold text-slate-900 dark:text-slate-100" x-text="r.nama_rekanan"></div>
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400" x-show="r.nama_pimpinan || r.jabatan_instansi">
                                                    <span x-text="r.nama_pimpinan || ''"></span>
                                                    <span x-show="r.nama_pimpinan && r.jabatan_instansi"> &middot; </span>
                                                    <span x-text="r.jabatan_instansi || ''"></span>
                                                </div>
                                            </td>
                                            <td class="px-3 py-2.5 align-top">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border"
                                                      :class="r.has_npwp
                                                        ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                                        : 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800'"
                                                      x-text="r.has_npwp ? 'Ber-NPWP' : 'Non-NPWP'"></span>
                                                <div class="font-mono text-[11px] text-slate-500 mt-0.5" x-show="r.npwp" x-text="r.npwp"></div>
                                            </td>
                                            <td class="px-3 py-2.5 align-top">
                                                <div class="font-medium" x-text="r.golongan || 'Non-ASN'"></div>
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400" x-show="r.nama_bank || r.nomor_rekening">
                                                    <span x-text="r.nama_bank || 'Bank Kalsel'"></span>
                                                    <span x-show="r.nomor_rekening" class="font-mono" x-text="' — ' + r.nomor_rekening"></span>
                                                </div>
                                            </td>
                                            @if($canMutateSpj)
                                                <td class="px-3 py-2.5 align-top text-right whitespace-nowrap space-x-1">
                                                    <button type="button" @click="editRekanan(r)"
                                                            class="px-2 py-1 rounded-md text-[11px] font-semibold bg-blue-50 dark:bg-blue-950/50 text-[#001F5B] dark:text-[#FFC000] border border-blue-200 dark:border-blue-900 hover:opacity-85">Edit</button>
                                                    <button type="button" @click="deleteRekanan(r)"
                                                            class="px-2 py-1 rounded-md text-[11px] font-semibold bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900 hover:opacity-85">Hapus</button>
                                                </td>
                                            @endif
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- SUB-TAB 2: MASTER PEJABAT PENANDATANGAN --}}
                    <div x-show="masterTab === 'pejabat'" class="space-y-4">
                        @if($canMutateSpj)
                            <form @submit.prevent="submitPejabatForm()" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 p-4 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]"
                                        x-text="pejabatForm.id ? 'Edit Pejabat Penandatangan' : 'Tambah Pejabat Penandatangan Baru'"></h4>
                                    <button type="button" x-show="pejabatForm.id" @click="resetPejabatForm()"
                                            class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline">Batal Edit</button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                    <div class="sm:col-span-3">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Peran</label>
                                        <select x-model="pejabatForm.peran"
                                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                            @foreach($pejabatPeranLabels as $pKey => $pLbl)
                                                <option value="{{ $pKey }}">{{ $pLbl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="sm:col-span-4">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama &amp; Gelar *</label>
                                        <input type="text" x-model="pejabatForm.nama" required placeholder="Nama lengkap beserta gelar"
                                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Pangkat / Golongan</label>
                                        <input type="text" x-model="pejabatForm.pangkat_golongan" placeholder="mis. Pembina Tingkat I / IV/b"
                                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">NIP</label>
                                        <input type="text" x-model="pejabatForm.nip" placeholder="19xxxxxxxxxxxxxx"
                                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm font-mono text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    </div>
                                    <div class="sm:col-span-8 flex items-center">
                                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                            <input type="checkbox" x-model="pejabatForm.is_default"
                                                   class="w-4 h-4 rounded text-[#001F5B] border-slate-300 dark:border-slate-600 focus:ring-[#001F5B]">
                                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Jadikan Pejabat Default untuk peran ini pada seluruh template SPJ</span>
                                        </label>
                                    </div>
                                    <div class="sm:col-span-4 flex justify-end">
                                        <button type="submit" :disabled="pejabatSaving"
                                                class="w-full sm:w-auto py-2 px-5 rounded-lg text-sm font-semibold bg-[#001F5B] hover:bg-[#001744] text-white dark:bg-[#FFC000] dark:hover:bg-[#e6ad00] dark:text-[#001F5B] disabled:opacity-50 transition-colors">
                                            <span x-text="pejabatSaving ? 'Menyimpan...' : (pejabatForm.id ? 'Simpan Perubahan' : 'Simpan Pejabat')"></span>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @endif

                        <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 uppercase tracking-wider text-[11px]">
                                    <tr>
                                        <th class="px-3 py-2.5 w-44">Peran</th>
                                        <th class="px-3 py-2.5">Nama &amp; Gelar</th>
                                        <th class="px-3 py-2.5">Pangkat &amp; NIP</th>
                                        @if($canMutateSpj)
                                            <th class="px-3 py-2.5 text-right w-56">Aksi</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800 bg-white dark:bg-slate-950 text-slate-700 dark:text-slate-200">
                                    <template x-if="pejabats.length === 0">
                                        <tr>
                                            <td colspan="4" class="px-4 py-6 text-center text-slate-400 italic">Belum ada data pejabat penandatangan.</td>
                                        </tr>
                                    </template>
                                    <template x-for="p in sortedPejabats" :key="p.id">
                                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-900/60">
                                            <td class="px-3 py-2.5 align-top">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border"
                                                      :class="p.peran === 'pa'
                                                        ? 'bg-blue-50 dark:bg-blue-950/60 text-[#001F5B] dark:text-[#FFC000] border-blue-200 dark:border-blue-800'
                                                        : (p.peran === 'pptk'
                                                            ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800'
                                                            : 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800')"
                                                      x-text="pejabatPeranLabels[p.peran] || p.peran"></span>
                                            </td>
                                            <td class="px-3 py-2.5 align-top">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="font-bold text-slate-900 dark:text-slate-100" x-text="p.nama"></span>
                                                    <span x-show="p.is_default"
                                                          class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#FFC000]/25 text-[#001F5B] dark:text-[#FFC000] border border-[#FFC000]/50">
                                                        Default
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="px-3 py-2.5 align-top">
                                                <div x-show="p.pangkat_golongan" x-text="p.pangkat_golongan"></div>
                                                <div class="font-mono text-[11px] text-slate-500" x-show="p.nip" x-text="'NIP. ' + p.nip"></div>
                                            </td>
                                            @if($canMutateSpj)
                                                <td class="px-3 py-2.5 align-top text-right whitespace-nowrap space-x-1">
                                                    <button type="button" x-show="!p.is_default" @click="setDefaultPejabat(p)"
                                                            class="px-2 py-1 rounded-md text-[11px] font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-[#FFC000] border border-amber-300 dark:border-amber-800 hover:opacity-85">
                                                        Jadikan Default
                                                    </button>
                                                    <button type="button" @click="editPejabat(p)"
                                                            class="px-2 py-1 rounded-md text-[11px] font-semibold bg-blue-50 dark:bg-blue-950/50 text-[#001F5B] dark:text-[#FFC000] border border-blue-200 dark:border-blue-900 hover:opacity-85">Edit</button>
                                                    <button type="button" @click="deletePejabat(p)"
                                                            class="px-2 py-1 rounded-md text-[11px] font-semibold bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900 hover:opacity-85">Hapus</button>
                                                </td>
                                            @endif
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Mini Catat NTPN / Setoran Pajak --}}
        <div x-show="taxModalOpen && taxDoc" x-cloak
             @keydown.escape.window="taxModalOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
            <div @click.outside="taxModalOpen = false"
                 class="w-full max-w-lg rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Catat Setoran Pajak &amp; NTPN</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"
                           x-text="taxDoc ? ((taxDoc.nomor_spj || '(Tanpa Nomor)') + ' · ' + (taxDoc.nama_penerima || '-')) : ''"></p>
                    </div>
                    <button type="button" @click="taxModalOpen = false" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
                </div>

                <template x-if="taxDoc">
                    <form @submit.prevent="submitTaxSetoran()" class="space-y-4">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-600 dark:text-slate-300">Total Pajak Terutang</span>
                            <span class="text-base font-extrabold text-[#001F5B] dark:text-[#FFC000]" x-text="formatRupiah(taxDoc.total_pajak)"></span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Status Setoran Pajak</label>
                            <select x-model="taxForm.status_setor_pajak"
                                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                <option value="belum_disetor">Belum Disetor</option>
                                <option value="sudah_disetor">Sudah Disetor</option>
                                <option value="bebas_pajak">Bebas Pajak</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nomor NTPN / Kode Billing</label>
                            <input type="text" x-model="taxForm.ntpn_billing" placeholder="Contoh: 4F8A9B2C1D3E5F6A"
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm font-mono text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Setor Pajak</label>
                            <input type="date" x-model="taxForm.tanggal_setor_pajak"
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                            <button type="button" @click="taxModalOpen = false"
                                    class="px-4 py-2 rounded-lg text-sm font-semibold border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                                Batal
                            </button>
                            <button type="submit" :disabled="taxSaving"
                                    class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90 disabled:opacity-50">
                                <span x-text="taxSaving ? 'Menyimpan...' : 'Simpan Setoran'"></span>
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>

<script>
    window.templateKeuanganApp = function () {
        const statusUrlTemplate = @json(route('spj_documents.updateStatus', ['spjDocument' => '__ID__']));
        const toggleLockUrlTemplate = @json(route('spj_documents.toggleLock', ['spjDocument' => '__ID__']));
        const uploadFinalUrlTemplate = @json(route('spj_documents.uploadFinal', ['spjDocument' => '__ID__']));
        const deleteFinalUrlTemplate = @json(route('spj_documents.deleteFinal', ['spjDocument' => '__ID__']));
        const setoranPajakUrlTemplate = @json(route('spj_documents.updateSetoranPajak', ['spjDocument' => '__ID__']));
        const exportPajakCsvBaseUrl = @json(route('spj_documents.exportRekapPajakCsv'));
        const publicAssetBase = @json(rtrim(asset(''), '/') . '/');
        const duplicateUrlTemplate = @json(route('spj_documents.duplicate', ['spjDocument' => '__ID__']));
        const deleteUrlTemplate = @json(route('spj_documents.destroy', ['spjDocument' => '__ID__']));
        const rekananStoreUrl = @json(route('master_spj.rekanan.store'));
        const rekananUpdateUrlTpl = @json(route('master_spj.rekanan.update', ['rekananSpj' => '__ID__']));
        const rekananDeleteUrlTpl = @json(route('master_spj.rekanan.destroy', ['rekananSpj' => '__ID__']));
        const pejabatStoreUrl = @json(route('master_spj.pejabat.store'));
        const pejabatUpdateUrlTpl = @json(route('master_spj.pejabat.update', ['pejabatSpj' => '__ID__']));
        const pejabatSetDefaultUrlTpl = @json(route('master_spj.pejabat.setDefault', ['pejabatSpj' => '__ID__']));
        const pejabatDeleteUrlTpl = @json(route('master_spj.pejabat.destroy', ['pejabatSpj' => '__ID__']));

        return {
            csrfToken: '{{ csrf_token() }}',
            activeTab: @json($startTab),
            templateSearch: '',
            templateCards: @json($templateCards),
            templateLabels: @json($labels),
            checklistTemplates: @json($checklistMap),
            templateRoutes: @json($routes),
            documents: @json($docs),

            filterTemplate: '',
            filterStatus: '',
            filterSearch: '',

            taxFilterYear: '',
            taxFilterPeriode: '',
            taxFilterStatus: '',
            taxModalOpen: false,
            taxDoc: null,
            taxSaving: false,
            taxForm: {
                status_setor_pajak: 'sudah_disetor',
                ntpn_billing: '',
                tanggal_setor_pajak: '',
            },

            auditModalOpen: false,
            auditDoc: null,
            auditSaving: false,
            auditPdfUploading: false,
            auditLockToggling: false,
            auditForm: {
                status: 'valid',
                catatan_revisi: '',
                checklist_berkas: [],
            },

            masterModalOpen: false,
            masterTab: 'rekanan',
            rekanans: @json($rekananList),
            pejabats: @json($pejabatList),
            pejabatPeranLabels: @json($pejabatPeranLabels),
            rekananSearch: '',
            rekananFilterKategori: '',
            rekananSaving: false,
            rekananForm: {
                id: null,
                kategori: 'Catering / Konsumsi',
                nama_rekanan: '',
                nama_pimpinan: '',
                jabatan_instansi: '',
                golongan: 'Non-ASN',
                has_npwp: true,
                npwp: '',
                nik_nip: '',
                nama_bank: 'Bank Kalsel',
                nomor_rekening: '',
            },
            pejabatSaving: false,
            pejabatForm: {
                id: null,
                peran: 'pa',
                nama: '',
                pangkat_golongan: '',
                nip: '',
                is_default: false,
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
                    if (tab === 'riwayat' || tab === 'pajak') url.searchParams.set('tab', tab);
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
                    belumDisetor: this.documents.filter(d => (Number(d.total_pajak) || 0) > 0 && d.status_setor_pajak !== 'sudah_disetor').length,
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
                            d.nomor_bku,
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

            getChecklistItems(tplKey) {
                return Array.isArray(this.checklistTemplates[tplKey]) ? this.checklistTemplates[tplKey] : [];
            },

            getChecklistProgress(doc) {
                const tplItems = this.getChecklistItems(doc?.template_spj);
                const checked = Array.isArray(doc?.checklist_berkas) ? doc.checklist_berkas : [];
                const done = tplItems.filter(item => checked.includes(item)).length;
                const total = tplItems.length;
                return {
                    done,
                    total,
                    percent: total > 0 ? Math.round((done / total) * 100) : 0,
                };
            },

            get auditChecklistProgress() {
                const tplItems = this.getChecklistItems(this.auditDoc?.template_spj);
                const checked = Array.isArray(this.auditForm.checklist_berkas) ? this.auditForm.checklist_berkas : [];
                const done = tplItems.filter(item => checked.includes(item)).length;
                const total = tplItems.length;
                return {
                    done,
                    total,
                    percent: total > 0 ? Math.round((done / total) * 100) : 0,
                };
            },

            toggleAuditChecklistItem(label) {
                const list = Array.isArray(this.auditForm.checklist_berkas) ? [...this.auditForm.checklist_berkas] : [];
                const pos = list.indexOf(label);
                if (pos === -1) list.push(label);
                else list.splice(pos, 1);
                this.auditForm.checklist_berkas = list;
            },

            toggleAllAuditChecklist() {
                const tplItems = this.getChecklistItems(this.auditDoc?.template_spj);
                if (this.auditChecklistProgress.done === tplItems.length) {
                    this.auditForm.checklist_berkas = [];
                } else {
                    this.auditForm.checklist_berkas = [...tplItems];
                }
            },

            getFinalPdfUrl(doc) {
                if (!doc || !doc.file_spj_final) return '#';
                const clean = String(doc.file_spj_final).replace(/^\/+/, '');
                return publicAssetBase + clean;
            },

            getDocRincianPajak(doc) {
                const raw = (doc && doc.rincian_pajak && typeof doc.rincian_pajak === 'object') ? doc.rincian_pajak : {};
                const res = {
                    pph21: Math.max(0, Number(raw.pph21) || 0),
                    pph22: Math.max(0, Number(raw.pph22) || 0),
                    pph23: Math.max(0, Number(raw.pph23) || 0),
                    ppn: Math.max(0, Number(raw.ppn) || 0),
                    pb1: Math.max(0, Number(raw.pb1) || 0),
                };
                const sum = res.pph21 + res.pph22 + res.pph23 + res.ppn + res.pb1;
                const total = Math.max(0, Number(doc?.total_pajak) || 0);
                if (sum <= 0 && total > 0) {
                    if (['spj_narasumber', 'spj_moderator', 'spj_honor_pbj', 'spj_tenaga_pendukung'].includes(doc.template_spj)) {
                        res.pph21 = total;
                    } else if (doc.template_spj === 'spj_barang') {
                        res.pph22 = total;
                    } else {
                        res.pph23 = total;
                    }
                }
                return res;
            },

            formatTaxCell(n) {
                const num = Number(n) || 0;
                return num > 0 ? this.formatRupiah(num) : '-';
            },

            getDocDateParts(doc) {
                const src = String(doc?.tanggal_spj || doc?.created_at || '');
                const m = src.match(/^(\d{4})-(\d{2})/);
                if (!m) return { year: null, month: null };
                return { year: m[1], month: Number(m[2]) };
            },

            get availableTaxYears() {
                const set = new Set([String(new Date().getFullYear())]);
                this.documents.forEach(d => {
                    const p = this.getDocDateParts(d);
                    if (p.year) set.add(p.year);
                });
                return Array.from(set).sort((a, b) => Number(b) - Number(a));
            },

            get filteredTaxDocuments() {
                return this.documents.filter(d => {
                    if ((Number(d.total_pajak) || 0) <= 0) return false;
                    const parts = this.getDocDateParts(d);
                    if (this.taxFilterYear && parts.year !== String(this.taxFilterYear)) return false;
                    if (this.taxFilterPeriode) {
                        if (this.taxFilterPeriode.startsWith('tw:')) {
                            const tw = Number(this.taxFilterPeriode.slice(3));
                            const minM = ((tw - 1) * 3) + 1;
                            const maxM = tw * 3;
                            if (!parts.month || parts.month < minM || parts.month > maxM) return false;
                        } else if (this.taxFilterPeriode.startsWith('m:')) {
                            const m = Number(this.taxFilterPeriode.slice(2));
                            if (parts.month !== m) return false;
                        }
                    }
                    if (this.taxFilterStatus) {
                        const st = d.status_setor_pajak || 'belum_disetor';
                        if (st !== this.taxFilterStatus) return false;
                    }
                    return true;
                });
            },

            get taxSummary() {
                const list = this.filteredTaxDocuments;
                const acc = {
                    totalBruto: 0,
                    pph21: 0,
                    pph22: 0,
                    pph23: 0,
                    ppn: 0,
                    pb1: 0,
                    totalPajak: 0,
                    belumDisetorNominal: 0,
                    belumDisetorCount: 0,
                    sudahDisetorNominal: 0,
                };
                list.forEach(d => {
                    const r = this.getDocRincianPajak(d);
                    const totalPajak = Number(d.total_pajak) || 0;
                    acc.totalBruto += Number(d.total_bruto) || 0;
                    acc.pph21 += r.pph21;
                    acc.pph22 += r.pph22;
                    acc.pph23 += r.pph23;
                    acc.ppn += r.ppn;
                    acc.pb1 += r.pb1;
                    acc.totalPajak += totalPajak;
                    if (d.status_setor_pajak === 'sudah_disetor') {
                        acc.sudahDisetorNominal += totalPajak;
                    } else {
                        acc.belumDisetorNominal += totalPajak;
                        acc.belumDisetorCount += 1;
                    }
                });
                return acc;
            },

            get taxExportUrl() {
                const params = new URLSearchParams();
                if (this.taxFilterYear) params.set('tahun', this.taxFilterYear);
                if (this.taxFilterPeriode.startsWith('tw:')) {
                    params.set('triwulan', this.taxFilterPeriode.slice(3));
                } else if (this.taxFilterPeriode.startsWith('m:')) {
                    params.set('bulan', this.taxFilterPeriode.slice(2));
                }
                if (this.taxFilterStatus) params.set('status_setor_pajak', this.taxFilterStatus);
                const qs = params.toString();
                return qs ? `${exportPajakCsvBaseUrl}?${qs}` : exportPajakCsvBaseUrl;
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
                    checklist_berkas: Array.isArray(doc.checklist_berkas) ? [...doc.checklist_berkas] : [],
                };
                if (this.$refs.auditPdfInput) this.$refs.auditPdfInput.value = '';
                this.auditModalOpen = true;
            },

            syncUpdatedDoc(updated) {
                if (!updated || !updated.id) return;
                const idx = this.documents.findIndex(d => Number(d.id) === Number(updated.id));
                if (idx !== -1) this.documents.splice(idx, 1, updated);
                if (this.auditDoc && Number(this.auditDoc.id) === Number(updated.id)) {
                    this.auditDoc = updated;
                    this.auditForm.status = updated.status || 'draft';
                    this.auditForm.catatan_revisi = updated.catatan_revisi || '';
                    this.auditForm.checklist_berkas = Array.isArray(updated.checklist_berkas) ? [...updated.checklist_berkas] : [];
                }
                if (this.taxDoc && Number(this.taxDoc.id) === Number(updated.id)) {
                    this.taxDoc = updated;
                }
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
                        this.syncUpdatedDoc(json.data);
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

            async toggleAuditLock(targetLock) {
                if (!this.auditDoc) return;
                let reason = '';
                if (!targetLock) {
                    const input = prompt('Masukkan alasan pembukaan kunci dokumen SPJ (opsional):', this.auditForm.catatan_revisi || '');
                    if (input === null) return;
                    reason = input.trim();
                }
                this.auditLockToggling = true;
                try {
                    const url = toggleLockUrlTemplate.replace('__ID__', String(this.auditDoc.id));
                    const res = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            is_locked: Boolean(targetLock),
                            catatan_revisi: reason,
                        }),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok && json.success && json.data) {
                        this.syncUpdatedDoc(json.data);
                        this.notify(json.message || 'Status kunci dokumen diperbarui.');
                    } else {
                        this.notify(json.message || 'Gagal mengubah status kunci dokumen.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                } finally {
                    this.auditLockToggling = false;
                }
            },

            async uploadAuditFinalPdf() {
                if (!this.auditDoc) return;
                const input = this.$refs.auditPdfInput;
                if (!input || !input.files || !input.files[0]) {
                    this.notify('Pilih file PDF terlebih dahulu sebelum mengunggah.', 'error');
                    return;
                }
                const file = input.files[0];
                if (file.size > 15 * 1024 * 1024) {
                    this.notify('Ukuran file PDF maksimal 15 MB.', 'error');
                    return;
                }
                this.auditPdfUploading = true;
                try {
                    const fd = new FormData();
                    fd.append('file_spj_final', file);
                    const url = uploadFinalUrlTemplate.replace('__ID__', String(this.auditDoc.id));
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: fd,
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok && json.success && json.data) {
                        this.syncUpdatedDoc(json.data);
                        input.value = '';
                        this.notify(json.message || 'PDF SPJ final berhasil diunggah.');
                    } else {
                        this.notify(json.message || 'Gagal mengunggah PDF SPJ final.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan jaringan saat mengunggah PDF.', 'error');
                } finally {
                    this.auditPdfUploading = false;
                }
            },

            async deleteAuditFinalPdf() {
                if (!this.auditDoc || !this.auditDoc.file_spj_final) return;
                if (!confirm('Hapus file PDF arsip SPJ final dari dokumen ini?')) return;
                this.auditPdfUploading = true;
                try {
                    const url = deleteFinalUrlTemplate.replace('__ID__', String(this.auditDoc.id));
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok && json.success && json.data) {
                        this.syncUpdatedDoc(json.data);
                        this.notify(json.message || 'Arsip PDF SPJ final dihapus.');
                    } else {
                        this.notify(json.message || 'Gagal menghapus PDF SPJ final.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                } finally {
                    this.auditPdfUploading = false;
                }
            },

            openTaxModal(doc) {
                this.taxDoc = doc;
                this.taxForm = {
                    status_setor_pajak: doc.status_setor_pajak || 'sudah_disetor',
                    ntpn_billing: doc.ntpn_billing || '',
                    tanggal_setor_pajak: doc.tanggal_setor_pajak || new Date().toISOString().slice(0, 10),
                };
                if (this.taxForm.status_setor_pajak === 'belum_disetor' && !doc.ntpn_billing) {
                    this.taxForm.status_setor_pajak = 'sudah_disetor';
                }
                this.taxModalOpen = true;
            },

            async submitTaxSetoran() {
                if (!this.taxDoc) return;
                this.taxSaving = true;
                try {
                    const url = setoranPajakUrlTemplate.replace('__ID__', String(this.taxDoc.id));
                    const res = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify(this.taxForm),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok && json.success && json.data) {
                        this.syncUpdatedDoc(json.data);
                        this.taxModalOpen = false;
                        this.notify(json.message || 'Data setoran pajak berhasil diperbarui.');
                    } else {
                        this.notify(json.message || 'Gagal menyimpan setoran pajak.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                } finally {
                    this.taxSaving = false;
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

            openMasterModal(tab = 'rekanan') {
                this.masterTab = tab;
                this.masterModalOpen = true;
            },

            get filteredRekanans() {
                const kw = (this.rekananSearch || '').trim().toLowerCase();
                return this.rekanans.filter(r => {
                    if (this.rekananFilterKategori && r.kategori !== this.rekananFilterKategori) return false;
                    if (kw) {
                        const hay = `${r.kategori || ''} ${r.nama_rekanan || ''} ${r.nama_pimpinan || ''} ${r.jabatan_instansi || ''} ${r.npwp || ''} ${r.nomor_rekening || ''}`.toLowerCase();
                        if (!hay.includes(kw)) return false;
                    }
                    return true;
                });
            },

            get sortedPejabats() {
                const order = { pa: 1, pptk: 2, bendahara: 3 };
                return [...this.pejabats].sort((a, b) =>
                    ((order[a.peran] || 9) - (order[b.peran] || 9))
                    || ((b.is_default ? 1 : 0) - (a.is_default ? 1 : 0))
                    || String(a.nama || '').localeCompare(String(b.nama || ''))
                );
            },

            resetRekananForm() {
                this.rekananForm = {
                    id: null,
                    kategori: 'Catering / Konsumsi',
                    nama_rekanan: '',
                    nama_pimpinan: '',
                    jabatan_instansi: '',
                    golongan: 'Non-ASN',
                    has_npwp: true,
                    npwp: '',
                    nik_nip: '',
                    nama_bank: 'Bank Kalsel',
                    nomor_rekening: '',
                };
            },

            editRekanan(r) {
                this.rekananForm = {
                    id: r.id,
                    kategori: r.kategori || 'Catering / Konsumsi',
                    nama_rekanan: r.nama_rekanan || '',
                    nama_pimpinan: r.nama_pimpinan || '',
                    jabatan_instansi: r.jabatan_instansi || '',
                    golongan: r.golongan || 'Non-ASN',
                    has_npwp: Boolean(r.has_npwp),
                    npwp: r.npwp || '',
                    nik_nip: r.nik_nip || '',
                    nama_bank: r.nama_bank || 'Bank Kalsel',
                    nomor_rekening: r.nomor_rekening || '',
                };
            },

            async submitRekananForm() {
                if (!String(this.rekananForm.nama_rekanan || '').trim()) {
                    this.notify('Nama rekanan / penerima wajib diisi.', 'error');
                    return;
                }
                this.rekananSaving = true;
                try {
                    const isEdit = Boolean(this.rekananForm.id);
                    const url = isEdit
                        ? rekananUpdateUrlTpl.replace('__ID__', String(this.rekananForm.id))
                        : rekananStoreUrl;
                    const res = await fetch(url, {
                        method: isEdit ? 'PUT' : 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify(this.rekananForm),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok && json.success && json.data) {
                        if (isEdit) {
                            const idx = this.rekanans.findIndex(x => Number(x.id) === Number(json.data.id));
                            if (idx !== -1) this.rekanans.splice(idx, 1, json.data);
                        } else {
                            this.rekanans.push(json.data);
                        }
                        this.resetRekananForm();
                        this.notify(isEdit ? 'Data rekanan diperbarui.' : 'Rekanan baru ditambahkan ke master.');
                    } else {
                        this.notify(json.message || 'Gagal menyimpan data rekanan.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan jaringan saat menyimpan rekanan.', 'error');
                } finally {
                    this.rekananSaving = false;
                }
            },

            async deleteRekanan(r) {
                if (!confirm(`Hapus "${r.nama_rekanan}" dari Master Rekanan SPJ?`)) return;
                try {
                    const url = rekananDeleteUrlTpl.replace('__ID__', String(r.id));
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
                    });
                    if (res.ok) {
                        this.rekanans = this.rekanans.filter(x => Number(x.id) !== Number(r.id));
                        if (Number(this.rekananForm.id) === Number(r.id)) this.resetRekananForm();
                        this.notify('Data rekanan dihapus.');
                    } else {
                        this.notify('Gagal menghapus data rekanan.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                }
            },

            resetPejabatForm() {
                this.pejabatForm = {
                    id: null,
                    peran: 'pa',
                    nama: '',
                    pangkat_golongan: '',
                    nip: '',
                    is_default: false,
                };
            },

            editPejabat(p) {
                this.pejabatForm = {
                    id: p.id,
                    peran: p.peran || 'pa',
                    nama: p.nama || '',
                    pangkat_golongan: p.pangkat_golongan || '',
                    nip: p.nip || '',
                    is_default: Boolean(p.is_default),
                };
            },

            async submitPejabatForm() {
                if (!String(this.pejabatForm.nama || '').trim()) {
                    this.notify('Nama pejabat wajib diisi.', 'error');
                    return;
                }
                this.pejabatSaving = true;
                try {
                    const isEdit = Boolean(this.pejabatForm.id);
                    const url = isEdit
                        ? pejabatUpdateUrlTpl.replace('__ID__', String(this.pejabatForm.id))
                        : pejabatStoreUrl;
                    const res = await fetch(url, {
                        method: isEdit ? 'PUT' : 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify(this.pejabatForm),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok && json.success && json.data) {
                        if (json.data.is_default) {
                            this.pejabats = this.pejabats.map(x =>
                                x.peran === json.data.peran ? { ...x, is_default: Number(x.id) === Number(json.data.id) } : x
                            );
                        }
                        if (isEdit) {
                            const idx = this.pejabats.findIndex(x => Number(x.id) === Number(json.data.id));
                            if (idx !== -1) this.pejabats.splice(idx, 1, json.data);
                        } else {
                            this.pejabats.push(json.data);
                        }
                        this.resetPejabatForm();
                        this.notify(isEdit ? 'Data pejabat diperbarui.' : 'Pejabat baru ditambahkan ke master.');
                    } else {
                        this.notify(json.message || 'Gagal menyimpan data pejabat.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan jaringan saat menyimpan pejabat.', 'error');
                } finally {
                    this.pejabatSaving = false;
                }
            },

            async setDefaultPejabat(p) {
                try {
                    const url = pejabatSetDefaultUrlTpl.replace('__ID__', String(p.id));
                    const res = await fetch(url, {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok && json.success && json.data) {
                        this.pejabats = this.pejabats.map(x =>
                            x.peran === json.data.peran ? { ...x, is_default: Number(x.id) === Number(json.data.id) } : x
                        );
                        this.notify(`${json.data.nama} ditetapkan sebagai pejabat default.`);
                    } else {
                        this.notify(json.message || 'Gagal mengubah pejabat default.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                }
            },

            async deletePejabat(p) {
                if (!confirm(`Hapus "${p.nama}" dari Master Pejabat Penandatangan?`)) return;
                try {
                    const url = pejabatDeleteUrlTpl.replace('__ID__', String(p.id));
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
                    });
                    if (res.ok) {
                        this.pejabats = this.pejabats.filter(x => Number(x.id) !== Number(p.id));
                        if (Number(this.pejabatForm.id) === Number(p.id)) this.resetPejabatForm();
                        this.notify('Data pejabat dihapus.');
                    } else {
                        this.notify('Gagal menghapus data pejabat.', 'error');
                    }
                } catch (e) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                }
            },
        };
    };
</script>
</x-app-layout>
