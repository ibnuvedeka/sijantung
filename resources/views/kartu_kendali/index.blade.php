<x-app-layout>
    @php
        $canInputTransaksi = auth()->check() && auth()->user()->canAny(['kelola kartu kendali', 'input transaksi kartu kendali']);
        $canManageRka = auth()->check() && auth()->user()->canAny(['kelola kartu kendali', 'import rka sipd']);
        $spjDocsByTrx = $spjDocsByTrx ?? (\Illuminate\Support\Facades\Schema::hasTable('spj_documents')
            ? \App\Models\SpjDocument::whereNotNull('transaksi_id')
                ->orderBy('id', 'asc')
                ->get(['id', 'transaksi_id', 'template_spj', 'status', 'total_bruto', 'nomor_spj', 'catatan_revisi'])
                ->keyBy('transaksi_id')
            : collect());
        $pejabatPresets = $pejabatPresets ?? [
            'pa' => ['nama' => 'Dr. H. MEIDY HARRIS PRAYOGA, S.E., M.E., CGRE.', 'pangkat' => 'Pembina Tingkat I / IV/b', 'nip' => '198405222008031001'],
            'pptk' => ['nama' => 'SITI NUR AZIZAH, S.Kom.', 'pangkat' => '', 'nip' => '198501122009042004'],
            'bendahara' => ['nama' => 'MUHAMMAD SYAHDANI, S.Ak.', 'pangkat' => '', 'nip' => '197509012009011006'],
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3 no-print">
            <h2 class="text-base sm:text-lg font-bold text-[#001F5B] dark:text-[#FFC000]">
                Kartu Kendali Anggaran
            </h2>
            <span class="text-xs sm:text-sm font-medium px-3 py-1 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-[#0f172a] text-slate-600 dark:text-slate-300">
                SIPD RKA & Pengendalian Belanja SKPD
            </span>
        </div>
    </x-slot>

    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 12mm;
        }
        @media print {
            ::-webkit-scrollbar { display: none !important; }
            .no-print, nav, header, aside { display: none !important; }
            body, main {
                background: #ffffff !important;
                color: #000000 !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            #print-area {
                display: block !important;
                position: static !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
                background: #ffffff !important;
                color: #000000 !important;
            }
            #print-area * {
                color: #000000 !important;
                border-color: #000000 !important;
            }
            .print-table th,
            .print-table td {
                border: 1px solid #000000 !important;
                padding: 5px 8px !important;
            }
            table { page-break-inside: auto; }
            tr { page-break-inside: avoid; page-break-after: auto; }
            thead { display: table-header-group; }
        }
    </style>

    <div x-data="kartuKendaliApp()" x-init="init()" class="space-y-6">

        {{-- Toast Notification --}}
        <div x-show="toast.show" x-cloak
             class="no-print flex items-center justify-between gap-3 px-4 py-3 rounded-xl border text-sm font-medium shadow-xs transition-all"
             :class="toast.type === 'error'
                ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300'
                : 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300'">
            <span x-text="toast.message"></span>
            <button type="button" @click="toast.show = false" class="opacity-70 hover:opacity-100 text-lg font-bold leading-none">&times;</button>
        </div>

        {{-- 4 Navigation Tabs --}}
        <div class="no-print flex flex-wrap items-center gap-1.5 p-1.5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs w-fit">
            <button type="button" @click="activeTab = 'dashboard'"
                    class="px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors"
                    :class="activeTab === 'dashboard'
                        ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'">
                Dashboard & Monitoring
            </button>

            @if($canInputTransaksi)
                <button type="button" @click="activeTab = 'transaksi'"
                        class="px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors"
                        :class="activeTab === 'transaksi'
                            ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'">
                    Input Transaksi
                </button>
            @endif

            @if($canManageRka)
                <button type="button" @click="activeTab = 'master'"
                        class="px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors flex items-center gap-2"
                        :class="activeTab === 'master'
                            ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'">
                    <span>Master RKA & Import PDF SIPD</span>
                </button>
            @endif

            <button type="button" @click="activeTab = 'laporan'"
                    class="px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors"
                    :class="activeTab === 'laporan'
                        ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'">
                Cetak Laporan
            </button>
        </div>

        {{-- ===================================================================== --}}
        {{-- TAB 1: DASHBOARD & MONITORING                                         --}}
        {{-- ===================================================================== --}}
        <div x-show="activeTab === 'dashboard'" class="space-y-6 no-print">

            {{-- 4 KPI Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div class="p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Pagu</p>
                    <p class="text-2xl xl:text-3xl font-bold text-[#001F5B] dark:text-slate-100 my-1.5 break-words" x-text="formatRupiah(kpiSummary.totalPagu)"></p>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400" x-text="dashViewMode === 'all' ? 'Berdasarkan semua RKA terfilter' : 'Berdasarkan RKA terealisasi'"></p>
                </div>

                <div class="p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400"
                           x-text="dashFilterPeriode ? ('Terserap (' + getPeriodeLabel(dashFilterPeriode) + ')') : 'Total Terserap'"></p>
                        <span class="text-xs font-bold px-2 py-0.5 rounded-md bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-[#FFC000]"
                              x-text="kpiSummary.persenTerserap.toFixed(1) + '%'"></span>
                    </div>
                    <p class="text-2xl xl:text-3xl font-bold text-amber-600 dark:text-[#FFC000] my-1.5 break-words" x-text="formatRupiah(kpiSummary.totalTerserap)"></p>
                    <div class="w-full h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden mt-2">
                        <div class="h-full bg-[#001F5B] dark:bg-[#FFC000] transition-all"
                             :style="'width:' + kpiSummary.persenTerserap + '%'"></div>
                    </div>
                </div>

                <div class="p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Sisa Saldo Kumulatif</p>
                    <p class="text-2xl xl:text-3xl font-bold text-emerald-600 dark:text-emerald-400 my-1.5 break-words" x-text="formatRupiah(kpiSummary.totalSisa)"></p>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Saldo aktual tersedia siap realisasi</p>
                </div>

                <div class="p-5 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Sub Kegiatan / Rekening</p>
                    <div class="flex flex-wrap items-baseline gap-2 my-1.5">
                        <span class="text-2xl xl:text-3xl font-bold text-[#001F5B] dark:text-slate-100" x-text="kpiSummary.countSubKegiatan"></span>
                        <span class="text-sm text-slate-500 dark:text-slate-400">Sub Keg</span>
                        <span class="text-slate-300 dark:text-slate-600">/</span>
                        <span class="text-2xl xl:text-3xl font-bold text-[#001F5B] dark:text-[#FFC000]" x-text="kpiSummary.countRekening"></span>
                        <span class="text-sm text-slate-500 dark:text-slate-400">Rekening</span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400"
                       x-text="kpiSummary.countTransaksi + ' transaksi' + (dashFilterPeriode ? (' · ' + getPeriodeLabel(dashFilterPeriode)) : ' tercatat')"></p>
                </div>
            </div>

            {{-- Filters & Toggle Pill --}}
            <div class="p-6 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex p-1 rounded-lg bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                        <button type="button" @click="dashViewMode = 'all'"
                                class="px-4 py-2 rounded-md text-sm font-semibold transition-colors"
                                :class="dashViewMode === 'all'
                                    ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'">
                            Semua Rekening RKA
                        </button>
                        <button type="button" @click="dashViewMode = 'realized'"
                                class="px-4 py-2 rounded-md text-sm font-semibold transition-colors"
                                :class="dashViewMode === 'realized'
                                    ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'">
                            Sudah Ada Realisasi
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" @click="toggleAllDashExpand()" x-show="dashFilteredRkas.length > 0"
                                class="px-3.5 py-2 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">
                            <span x-text="isAllDashExpanded ? 'Tutup Semua Rincian' : 'Buka Semua Rincian'"></span>
                        </button>
                        <button type="button" @click="resetDashFilters()" x-show="dashFilterTahun || dashFilterPeriode || dashFilterProgram || dashFilterKegiatan || dashFilterSubKegiatan || dashFilterRekening || dashSearch"
                                class="text-sm font-semibold text-[#001F5B] dark:text-[#FFC000] hover:underline">
                            Reset Filter
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                    <select x-model="dashFilterTahun" @change="dashFilterProgram = ''; dashFilterKegiatan = ''; dashFilterSubKegiatan = ''; dashFilterRekening = ''"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <option value="">-- Semua Tahun Anggaran --</option>
                        <template x-for="ta in uniqueTahun(dashSourceRkas)" :key="ta">
                            <option :value="ta" x-text="'TA ' + ta"></option>
                        </template>
                    </select>

                    <select x-model="dashFilterPeriode"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <option value="">-- Semua Periode Realisasi --</option>
                        <optgroup label="Per Triwulan">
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

                    <select x-model="dashFilterProgram" @change="dashFilterKegiatan = ''; dashFilterSubKegiatan = ''; dashFilterRekening = ''"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <option value="">-- Semua Program --</option>
                        <template x-for="p in uniqueProgram(dashSourceByTahun)" :key="p">
                            <option :value="p" x-text="p"></option>
                        </template>
                    </select>

                    <select x-model="dashFilterKegiatan" @change="dashFilterSubKegiatan = ''; dashFilterRekening = ''"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <option value="">-- Semua Kegiatan --</option>
                        <template x-for="k in uniqueKegiatanByProgram(dashSourceByTahun, dashFilterProgram)" :key="k">
                            <option :value="k" x-text="k"></option>
                        </template>
                    </select>

                    <select x-model="dashFilterSubKegiatan" @change="dashFilterRekening = ''"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <option value="">-- Semua Sub Kegiatan --</option>
                        <template x-for="sk in uniqueSubKegiatanByFilter(dashSourceByTahun, dashFilterProgram, dashFilterKegiatan)" :key="sk">
                            <option :value="sk" x-text="sk"></option>
                        </template>
                    </select>

                    <select x-model="dashFilterRekening"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <option value="">-- Semua Rekening --</option>
                        <template x-for="r in filterRekeningsByHierarchy(dashSourceByTahun, dashFilterProgram, dashFilterKegiatan, dashFilterSubKegiatan)" :key="r.id">
                            <option :value="r.id" x-text="r.kode + ' - ' + r.nama"></option>
                        </template>
                    </select>

                    <input type="text" x-model.debounce.200ms="dashSearch" placeholder="Cari program, sub kegiatan, kode, uraian..."
                           class="sm:col-span-2 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                </div>
            </div>

            {{-- Expandable RKA & Realisasi Table --}}
            <div class="rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse min-w-[760px]">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th colspan="4" class="p-0">
                                    <div class="grid grid-cols-12 items-center py-3.5 px-4 gap-3">
                                        <div class="col-span-6">Program, Kegiatan, Sub Kegiatan &amp; Rekening Belanja</div>
                                        <div class="col-span-2 text-right">Pagu</div>
                                        <div class="col-span-2 text-right">Terserap &amp; Progres</div>
                                        <div class="col-span-2 text-right">Sisa Saldo</div>
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                            <template x-if="dashGroupedRkas.length === 0">
                                <tr>
                                    <td colspan="4" class="py-12 px-4 text-center text-sm text-slate-400 dark:text-slate-500 italic">
                                        Tidak ada data RKA yang sesuai filter.
                                    </td>
                                </tr>
                            </template>

                            <template x-for="grp in dashGroupedRkas" :key="grp.key">
                                <tr>
                                    <td colspan="4" class="p-0">
                                        {{-- Group Header: Program, Kegiatan, Sub Kegiatan + Subtotals --}}
                                        <div class="grid grid-cols-12 items-start bg-slate-50/70 dark:bg-slate-900/40 py-3.5 px-4 gap-3 border-b border-slate-100 dark:border-slate-800/80">
                                            <div class="col-span-12 lg:col-span-6 min-w-0 space-y-1">
                                                <div class="text-xs font-semibold text-[#001F5B] dark:text-[#FFC000] leading-snug">
                                                    <span class="uppercase tracking-wider opacity-75">Program:</span>
                                                    <span x-text="grp.program"></span>
                                                </div>
                                                <div class="font-bold text-slate-800 dark:text-slate-100 leading-snug" x-text="grp.kegiatan"></div>
                                                <div class="text-xs sm:text-sm font-medium text-slate-600 dark:text-slate-300 leading-snug" x-text="grp.sub_kegiatan"></div>
                                                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                                    <span class="text-xs font-medium px-2 py-0.5 rounded-md bg-slate-200/70 dark:bg-slate-800 text-slate-700 dark:text-slate-300" x-text="'TA ' + grp.tahun_anggaran"></span>
                                                    <template x-if="grp.sumber_dana">
                                                        <span class="text-xs font-medium px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/50 text-[#001F5B] dark:text-blue-300" x-text="grp.sumber_dana"></span>
                                                    </template>
                                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-[#FFC000]" x-text="grp.items.length + ' Rekening Belanja'"></span>
                                                </div>
                                            </div>

                                            <div class="col-span-4 lg:col-span-2 text-right font-bold text-slate-800 dark:text-slate-100 whitespace-nowrap"
                                                 x-text="formatRupiah(grp.totalPagu)"></div>

                                            <div class="col-span-4 lg:col-span-2 text-right whitespace-nowrap">
                                                <div class="font-bold text-amber-600 dark:text-[#FFC000]" x-text="formatRupiah(grp.totalTerserap)"></div>
                                                <div class="flex items-center justify-end gap-2 mt-1.5">
                                                    <div class="w-20 h-2 bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
                                                        <div class="h-full bg-[#001F5B] dark:bg-[#FFC000]" :style="'width:' + getGroupPersenSerapan(grp) + '%'"></div>
                                                    </div>
                                                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400" x-text="getGroupPersenSerapan(grp).toFixed(0) + '%'"></span>
                                                </div>
                                            </div>

                                            <div class="col-span-4 lg:col-span-2 text-right font-bold whitespace-nowrap"
                                                 :class="grp.totalSisa > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                                                 x-text="formatRupiah(grp.totalSisa)"></div>
                                        </div>

                                        {{-- Rekening Belanja Rows Underneath (Same 1st Column) --}}
                                        <div class="divide-y divide-slate-100 dark:divide-slate-800/70">
                                            <template x-for="rka in grp.items" :key="rka.id">
                                                <div>
                                                    <div @click="toggleExpand(rka.id)"
                                                         class="group grid grid-cols-12 items-start cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors py-3 px-4 gap-3">
                                                        <div class="col-span-12 lg:col-span-6 min-w-0 pl-3 lg:pl-5 border-l-2 border-[#001F5B]/30 dark:border-[#FFC000]/40 flex items-start gap-2.5">
                                                            <button type="button" class="mt-0.5 text-slate-400 group-hover:text-[#001F5B] dark:group-hover:text-[#FFC000] shrink-0">
                                                                <svg class="w-4 h-4 transition-transform" :class="isExpanded(rka.id) ? 'rotate-90 text-[#001F5B] dark:text-[#FFC000]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                                </svg>
                                                            </button>
                                                            <div class="min-w-0">
                                                                <div class="flex flex-wrap items-center gap-2">
                                                                    <code class="text-xs font-mono px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[#001F5B] dark:text-[#FFC000]" x-text="rka.kode"></code>
                                                                    <span class="font-medium text-slate-700 dark:text-slate-200" x-text="rka.nama"></span>
                                                                    <span class="px-2 py-0.5 rounded-md text-xs font-semibold border"
                                                                          :class="getRkaStatus(rka).badgeClass"
                                                                          x-text="getRkaStatus(rka).label"></span>
                                                                </div>
                                                                <div class="flex flex-wrap items-center gap-1.5 mt-1 text-xs text-slate-500 dark:text-slate-400">
                                                                    <span x-text="(rka.rincian_items ? rka.rincian_items.length : 0) + ' komponen SSH/SBU'"></span>
                                                                    <span>&bull;</span>
                                                                    <span x-text="getTransaksisForRkaByPeriode(rka.id, dashFilterPeriode).length + ' transaksi' + (dashFilterPeriode ? ' (' + getPeriodeLabel(dashFilterPeriode) + ')' : '')"></span>
                                                                    <template x-if="getRkaSpjCompliance(rka, dashFilterPeriode).total > 0">
                                                                        <span class="inline-flex flex-wrap items-center gap-1 ml-1">
                                                                            <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold border"
                                                                                  :class="getRkaSpjCompliance(rka, dashFilterPeriode).valid === getRkaSpjCompliance(rka, dashFilterPeriode).total
                                                                                    ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                                                                    : 'bg-blue-50 dark:bg-blue-950/50 text-[#001F5B] dark:text-blue-300 border-blue-200 dark:border-blue-800'"
                                                                                  x-text="getRkaSpjCompliance(rka, dashFilterPeriode).valid + '/' + getRkaSpjCompliance(rka, dashFilterPeriode).total + ' SPJ Selesai'"></span>
                                                                            <template x-if="getRkaSpjCompliance(rka, dashFilterPeriode).revisi > 0">
                                                                                <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800"
                                                                                      x-text="getRkaSpjCompliance(rka, dashFilterPeriode).revisi + ' Perlu Perbaikan'"></span>
                                                                            </template>
                                                                            <template x-if="getRkaSpjCompliance(rka, dashFilterPeriode).belum > 0">
                                                                                <span class="px-1.5 py-0.5 rounded text-[11px] font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-[#FFC000] border border-amber-200 dark:border-amber-800"
                                                                                      x-text="getRkaSpjCompliance(rka, dashFilterPeriode).belum + ' Belum SPJ'"></span>
                                                                            </template>
                                                                        </span>
                                                                    </template>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="col-span-4 lg:col-span-2 text-right font-medium text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                                            <div x-text="formatRupiah(rka.pagu)"></div>
                                                            <template x-if="hasPaguShift(rka)">
                                                                <div class="mt-0.5">
                                                                    <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold border"
                                                                          :class="getPaguDiff(rka) > 0
                                                                            ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                                                            : 'bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'"
                                                                          x-text="formatSignedRupiah(getPaguDiff(rka))"></span>
                                                                </div>
                                                            </template>
                                                            <template x-if="hasPaguShift(rka) || (Array.isArray(rka.pagu_history) && rka.pagu_history.length > 0)">
                                                                <button type="button" @click.stop="openPaguHistoryModal(rka)"
                                                                        class="mt-1 text-[11px] font-semibold text-[#001F5B] dark:text-[#FFC000] hover:underline">
                                                                    Riwayat Pagu
                                                                </button>
                                                            </template>
                                                        </div>

                                                        <div class="col-span-4 lg:col-span-2 text-right whitespace-nowrap">
                                                            <div class="font-medium text-amber-600 dark:text-[#FFC000]" x-text="formatRupiah(getRealisasiByPeriode(rka, dashFilterPeriode))"></div>
                                                            <div class="flex items-center justify-end gap-2 mt-1">
                                                                <div class="w-20 h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                                                    <div class="h-full bg-[#001F5B] dark:bg-[#FFC000]" :style="'width:' + getPersenSerapanByPeriode(rka, dashFilterPeriode) + '%'"></div>
                                                                </div>
                                                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400" x-text="getPersenSerapanByPeriode(rka, dashFilterPeriode).toFixed(0) + '%'"></span>
                                                            </div>
                                                        </div>

                                                        <div class="col-span-4 lg:col-span-2 text-right font-semibold whitespace-nowrap"
                                                             :class="Number(rka.sisa) > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
                                                            <div x-text="formatRupiah(rka.sisa)"></div>
                                                            <div x-show="dashFilterPeriode" class="text-[10px] font-normal text-slate-400">Kumulatif</div>
                                                        </div>
                                                    </div>

                                                    {{-- Expanded Detail Drawer: Progress + SSH/SBU Items + Transaksis --}}
                                                    <div x-show="isExpanded(rka.id)" x-cloak
                                                         class="border-t border-slate-200 dark:border-slate-800 bg-slate-50/90 dark:bg-slate-900/60 px-6 py-4 space-y-4">

                                                        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-800">
                                                            <div class="text-sm text-slate-600 dark:text-slate-300">
                                                                <span class="font-semibold">Rekening:</span>
                                                                <span x-text="rka.kode + ' - ' + rka.nama"></span>
                                                            </div>
                                                            <div class="flex items-center gap-2.5">
                                                                <template x-if="canInputTransaksi && Number(rka.sisa) > 0">
                                                                    <button type="button" @click="quickInputTransaksi(rka)"
                                                                            class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90 transition-opacity">
                                                                        + Catat Transaksi
                                                                    </button>
                                                                </template>
                                                                <button type="button" @click="quickPrintLaporan(rka)"
                                                                        class="px-4 py-2 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">
                                                                    Preview Laporan
                                                                </button>
                                                            </div>
                                                        </div>

                                                        {{-- SSH / SBU Items Table --}}
                                                        <div>
                                                            <h4 class="text-xs font-semibold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000] mb-2">
                                                                Rincian Komponen SSH / SBU (<span x-text="rka.rincian_items ? rka.rincian_items.length : 0"></span>)
                                                            </h4>
                                                            <template x-if="!rka.rincian_items || rka.rincian_items.length === 0">
                                                                <p class="text-sm text-slate-400 dark:text-slate-500 italic">Belum ada rincian komponen SSH/SBU terlampir pada rekening ini.</p>
                                                            </template>
                                                            <template x-if="rka.rincian_items && rka.rincian_items.length > 0">
                                                                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-[#0f172a]">
                                                                    <table class="w-full text-left border-collapse text-sm">
                                                                        <thead>
                                                                            <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                                                                <th class="py-3 px-4">Uraian Komponen</th>
                                                                                <th class="py-3 px-4">Spesifikasi</th>
                                                                                <th class="py-3 px-4 text-center">Pagu Vol</th>
                                                                                <th class="py-3 px-4 text-center">Terpakai / Sisa</th>
                                                                                <th class="py-3 px-4">Satuan</th>
                                                                                <th class="py-3 px-4 text-right">Harga Satuan</th>
                                                                                <th class="py-3 px-4 text-right">Jumlah</th>
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                                                            <template x-for="(comp, idx) in rka.rincian_items" :key="idx">
                                                                                <tr>
                                                                                    <td class="py-3 px-4 font-medium text-slate-700 dark:text-slate-200">
                                                                                        <template x-if="comp.kelompok">
                                                                                            <span class="inline-block mb-0.5 mr-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-50 dark:bg-[#FFC000]/15 text-[#001F5B] dark:text-[#FFC000]" x-text="comp.kelompok"></span>
                                                                                        </template>
                                                                                        <span x-text="comp.uraian"></span>
                                                                                        <template x-if="Number(comp.koefisien || 0) <= 0 && Number(comp.jumlah || 0) <= 0">
                                                                                            <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-500">Rp 0 (Dihapus)</span>
                                                                                        </template>
                                                                                    </td>
                                                                                    <td class="py-3 px-4 text-slate-500 dark:text-slate-400" x-text="comp.spesifikasi || '-'"></td>
                                                                                    <td class="py-3 px-4 text-center text-slate-700 dark:text-slate-200" x-text="comp.koefisien"></td>
                                                                                    <td class="py-3 px-4 text-center whitespace-nowrap text-xs">
                                                                                        <span class="font-semibold text-amber-600 dark:text-[#FFC000]" x-text="formatVol(getSshVolumeStats(rka, idx, false).volumeTerpakai)"></span>
                                                                                        <span class="text-slate-400"> / </span>
                                                                                        <span class="font-bold"
                                                                                              :class="getSshVolumeStats(rka, idx, false).sisaVolume < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'"
                                                                                              x-text="formatVol(getSshVolumeStats(rka, idx, false).sisaVolume)"></span>
                                                                                    </td>
                                                                                    <td class="py-3 px-4 text-slate-600 dark:text-slate-300" x-text="comp.satuan"></td>
                                                                                    <td class="py-3 px-4 text-right text-slate-600 dark:text-slate-300" x-text="formatRupiah(comp.harga_satuan)"></td>
                                                                                    <td class="py-3 px-4 text-right font-semibold text-[#001F5B] dark:text-[#FFC000]" x-text="formatRupiah(comp.jumlah)"></td>
                                                                                </tr>
                                                                            </template>
                                                                        </tbody>
                                                                    </table>
                                                                </div>
                                                            </template>
                                                        </div>

                                                        {{-- Chronological Transaksis --}}
                                                        <div>
                                                            <h4 class="text-xs font-semibold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000] mb-2">
                                                                Riwayat Realisasi Kartu Kendali (<span x-text="getTransaksisForRkaByPeriode(rka.id, dashFilterPeriode).length"></span>)<span x-show="dashFilterPeriode" x-text="' — ' + getPeriodeLabel(dashFilterPeriode)"></span>
                                                            </h4>
                                                            <template x-if="getTransaksisForRkaByPeriode(rka.id, dashFilterPeriode).length === 0">
                                                                <p class="text-sm text-slate-400 dark:text-slate-500 italic" x-text="dashFilterPeriode ? 'Belum ada transaksi realisasi pada periode ini.' : 'Belum ada transaksi realisasi pada rekening ini.'"></p>
                                                            </template>
                                                            <template x-if="getTransaksisForRkaByPeriode(rka.id, dashFilterPeriode).length > 0">
                                                                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-[#0f172a]">
                                                                    <table class="w-full text-left border-collapse text-sm">
                                                                        <thead>
                                                                            <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                                                                <th class="py-3 px-4 w-28">Tanggal</th>
                                                                                <th class="py-3 px-4">Uraian Belanja</th>
                                                                                <th class="py-3 px-4 text-right w-36">Jumlah</th>
                                                                                <th class="py-3 px-4 text-right w-36">Sisa Saldo</th>
                                                                                <th class="py-3 px-4 text-right w-48">Aksi</th>
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                                                            <template x-for="trx in getTransaksisForRkaByPeriode(rka.id, dashFilterPeriode)" :key="trx.id">
                                                                                <tr>
                                                                                    <td class="py-3 px-4 text-slate-600 dark:text-slate-300 whitespace-nowrap" x-text="trx.tanggal"></td>
                                                                                    <td class="py-3 px-4 text-slate-800 dark:text-slate-100">
                                                                                        <div x-text="trx.uraian"></div>
                                                                                        <template x-if="hasSavedSpj(trx)">
                                                                                            <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-md text-[11px] font-semibold border"
                                                                                                  :class="getSpjBadgeMeta(trx).badgeClass"
                                                                                                  :title="getSpjDocForTrx(trx)?.catatan_revisi || ''"
                                                                                                  x-text="getSpjBadgeMeta(trx).label">
                                                                                            </span>
                                                                                        </template>
                                                                                    </td>
                                                                                    <td class="py-3 px-4 text-right font-semibold text-amber-600 dark:text-[#FFC000] whitespace-nowrap" x-text="formatRupiah(trx.jumlah)"></td>
                                                                                    <td class="py-3 px-4 text-right font-semibold text-emerald-600 dark:text-emerald-400 whitespace-nowrap" x-text="formatRupiah(trx.sisa_akhir)"></td>
                                                                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                                                                        <div class="inline-flex items-center gap-2">
                                                                                            <a :href="getSpjRouteUrl(getSpjDocForTrx(trx)?.template_spj || trx.template_spj || detectSpjTemplateByRka(rka) || 'spj', trx.id, trx.rka_id, getSpjDocForTrx(trx)?.id || null)"
                                                                                               wire:navigate
                                                                                               class="px-3 py-1.5 rounded-lg text-sm font-semibold border transition-opacity hover:opacity-80"
                                                                                               :class="hasSavedSpj(trx)
                                                                                                  ? 'border-emerald-300 dark:border-emerald-700 bg-emerald-600 text-white dark:bg-emerald-500 dark:text-slate-950'
                                                                                                  : 'border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300'"
                                                                                               x-text="hasSavedSpj(trx) ? 'Edit / Cetak SPJ' : 'Buat SPJ'">
                                                                                            </a>
                                                                                            <template x-if="canInputTransaksi">
                                                                                                <div class="inline-flex items-center gap-2">
                                                                                                    <button type="button" @click="openEditModal(trx)"
                                                                                                            class="px-3 py-1.5 rounded-lg text-sm font-semibold border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 hover:opacity-80">
                                                                                                        Edit
                                                                                                    </button>
                                                                                                    <button type="button" @click="deleteTransaksi(trx)"
                                                                                                            class="px-3 py-1.5 rounded-lg text-sm font-semibold border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 hover:opacity-80">
                                                                                                        Hapus
                                                                                                    </button>
                                                                                                </div>
                                                                                            </template>
                                                                                        </div>
                                                                                    </td>
                                                                                </tr>
                                                                            </template>
                                                                        </tbody>
                                                                    </table>
                                                                </div>
                                                            </template>
                                                        </div>

                                                    </div>
                                                </div>
                                            </template>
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
        {{-- TAB 2: INPUT TRANSAKSI                                                --}}
        {{-- ===================================================================== --}}
        @if($canInputTransaksi)
            <template x-if="activeTab === 'transaksi'">
            <div class="no-print w-full grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

                {{-- Kolom Kiri: Form Input Transaksi & Simulasi Saldo --}}
                <div class="w-full min-w-0 p-6 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-4">
                        <div>
                            <h3 class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Catat Realisasi Belanja Kartu Kendali</h3>
                            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Pilih rekening RKA secara berjenjang dan pantau simulasi saldo sebelum menyimpan.</p>
                        </div>
                        <button type="button"
                                @click="resetTrxHierarchy()"
                                x-show="trxProgram || trxKegiatan || trxSubKegiatan || trxRekeningSearch || trxRkaId"
                                class="text-sm font-semibold text-[#001F5B] dark:text-[#FFC000] hover:underline">
                            Reset Pilihan
                        </button>
                    </div>

                    <form @submit.prevent="submitTransaksi(false)" class="space-y-4">
                        {{-- 4 Dropdown Hierarki Bertumpuk Vertikal --}}
                        <div class="space-y-3.5">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Program</label>
                                <select x-model="trxProgram" @change="trxKegiatan = ''; trxSubKegiatan = ''; trxRkaId = ''; trxSelectedItemIdx = ''"
                                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    <option value="">-- Semua Program --</option>
                                    <template x-for="p in uniqueProgram(rkas)" :key="p">
                                        <option :value="p" x-text="p"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Kegiatan</label>
                                <select x-model="trxKegiatan" @change="trxSubKegiatan = ''; trxRkaId = ''; trxSelectedItemIdx = ''"
                                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    <option value="">-- Semua Kegiatan --</option>
                                    <template x-for="k in uniqueKegiatanByProgram(rkas, trxProgram)" :key="k">
                                        <option :value="k" x-text="k"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Sub Kegiatan</label>
                                <select x-model="trxSubKegiatan" @change="trxRkaId = ''; trxSelectedItemIdx = ''"
                                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    <option value="">-- Semua Sub Kegiatan --</option>
                                    <template x-for="sk in uniqueSubKegiatanByFilter(rkas, trxProgram, trxKegiatan)" :key="sk">
                                        <option :value="sk" x-text="sk"></option>
                                    </template>
                                </select>
                            </div>

                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                                        Rekening RKA (<span x-text="trxFilteredRekeningOptions.length"></span> tersedia)
                                    </label>
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-300 cursor-pointer select-none">
                                            <input type="checkbox" x-model="trxHideZeroRka"
                                                   class="w-3.5 h-3.5 rounded border-slate-300 dark:border-slate-600 text-[#001F5B] focus:ring-[#001F5B]">
                                            <span>Sembunyikan rekening pagu/sisa Rp 0</span>
                                        </label>
                                        <input type="text" x-model.debounce.200ms="trxRekeningSearch"
                                               placeholder="Cari kode / nama rekening..."
                                               class="w-full sm:w-56 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/70 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    </div>
                                </div>
                                <select x-model="trxRkaId" @change="onTrxRkaChanged()" required
                                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                    <option value="">-- Pilih Rekening Belanja --</option>
                                    <template x-for="r in trxFilteredRekeningOptions" :key="r.id">
                                        <option :value="r.id" x-text="r.kode + ' - ' + r.nama + ' (Sisa: ' + formatRupiah(r.sisa) + ')'"></option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        {{-- Baris Tanggal Transaksi --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tanggal Transaksi</label>
                            <input type="date" x-model="trxTanggal" required
                                   class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>

                        {{-- Baris Jumlah Realisasi (Lebar Penuh) --}}
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Jumlah Realisasi (Rp)</label>
                                <button type="button"
                                        @click="useFullRemainingBalance()"
                                        :disabled="!selectedTrxRka || Number(selectedTrxRka.sisa) <= 0"
                                        class="px-2.5 py-1 rounded-md text-xs font-semibold border border-[#001F5B] dark:border-[#FFC000] text-[#001F5B] dark:text-[#FFC000] hover:bg-[#001F5B]/5 dark:hover:bg-[#FFC000]/10 disabled:opacity-40 transition-colors"
                                        x-text="selectedTrxRka ? ('Gunakan Sisa Penuh (' + formatRupiah(selectedTrxRka.sisa) + ')') : 'Gunakan Sisa Penuh'">
                                </button>
                            </div>
                            <div class="relative w-full">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-semibold text-slate-500 dark:text-slate-400 pointer-events-none">
                                    Rp.
                                </span>
                                <input type="text"
                                       inputmode="numeric"
                                       :value="formatInputRupiah(trxJumlah)"
                                       @input="onTrxJumlahInput($event)"
                                       required
                                       placeholder="0"
                                       class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-base text-slate-800 dark:text-slate-100 py-2.5 pl-11 pr-4 font-bold tracking-wide focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            </div>
                        </div>

                        {{-- Uraian Belanja --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Uraian Belanja</label>
                            <textarea x-model="trxUraian" required rows="3" placeholder="Masukkan uraian belanja atau tambahkan komponen SSH/SBU di bawah..."
                                      class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]"></textarea>
                        </div>

                        {{-- Pilihan Template SPJ Otomatis sesuai Rekening Belanja --}}
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                                    Template Dokumen SPJ
                                </label>
                                <span x-show="trxTemplateSpj"
                                      class="text-xs font-semibold px-2 py-0.5 rounded bg-blue-100 dark:bg-[#FFC000]/20 text-[#001F5B] dark:text-[#FFC000]">
                                    Otomatis sesuai rekening
                                </span>
                            </div>
                            @php
                                $spjTemplateOptions = [
                                    '' => 'Tanpa Template SPJ (Catat Kartu Kendali Saja)',
                                    'spj' => 'SPJ Makan & Minum',
                                    'spj_narasumber' => 'SPJ Honorarium Narasumber',
                                    'spj_moderator' => 'SPJ Honorarium Moderator',
                                    'spj_hki' => 'SPJ Pendaftaran / Fasilitasi HKI',
                                    'spj_barang' => 'SPJ Pengadaan Barang (Bahan Cetak / Suvenir / PDL)',
                                    'spj_tenaga_ahli' => 'SPJ Jasa Tenaga Ahli & Laboratorium',
                                    'spj_tenaga_pendukung' => 'SPJ Jasa Tenaga Pendukung (Adm / Kebersihan)',
                                    'spj_event_publikasi' => 'SPJ Jasa Acara (EO) & Publikasi Media',
                                    'spj_honor_pbj' => 'SPJ Honorarium Pengadaan Barang/Jasa (PBJ)',
                                    'spj_hadiah_lomba' => 'SPJ Hadiah Perlombaan Inovasi',
                                ];
                                $pejabatPresets = $pejabatPresets ?? [
            'pa' => ['nama' => 'Dr. H. MEIDY HARRIS PRAYOGA, S.E., M.E., CGRE.', 'pangkat' => 'Pembina Tingkat I / IV/b', 'nip' => '198405222008031001'],
            'pptk' => ['nama' => 'SITI NUR AZIZAH, S.Kom.', 'pangkat' => '', 'nip' => '198501122009042004'],
            'bendahara' => ['nama' => 'MUHAMMAD SYAHDANI, S.Ak.', 'pangkat' => '', 'nip' => '197509012009011006'],
        ];
    @endphp
                            <select x-model="trxTemplateSpj"
                                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                @foreach ($spjTemplateOptions as $tplKey => $tplLabel)
                                    <option value="{{ $tplKey }}">{{ $tplLabel }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Pilihan template menyesuaikan rekening belanja secara otomatis dan dapat diubah manual jika diperlukan.
                            </p>
                        </div>

                        {{-- Bantu Hitung dari Komponen SSH/SBU (Opsional) --}}
                        <template x-if="selectedTrxRka && selectedTrxRka.rincian_items && selectedTrxRka.rincian_items.length > 0">
                            <div class="p-4 rounded-xl bg-blue-50/70 dark:bg-slate-900/80 border border-blue-200 dark:border-[#FFC000]/30 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">
                                        Bantu Hitung dari Komponen SSH/SBU (Opsional)
                                    </span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400"
                                          x-text="activeTrxSshItems.length + ' komponen aktif' + (hiddenZeroSshCount > 0 ? ' · ' + hiddenZeroSshCount + ' item Rp 0 disembunyikan' : '')"></span>
                                </div>

                                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                                    <select x-model="trxSelectedItemIdx" @change="onSshItemSelectChange()"
                                            class="flex-1 min-w-0 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 text-sm">
                                        <option value="">-- Pilih Komponen SSH/SBU --</option>
                                        <template x-for="entry in activeTrxSshItems" :key="'ssh-opt-' + entry.idx">
                                            <option :value="entry.idx" x-text="(entry.comp.kelompok ? '[' + entry.comp.kelompok + '] ' : '') + (entry.comp.spesifikasi || entry.comp.uraian) + ' @ ' + formatRupiah(entry.comp.harga_satuan) + '/' + (entry.comp.satuan || 'unit') + ' [Sisa: ' + formatVol(getSshVolumeStats(selectedTrxRka, entry.idx).sisaVolume) + '/' + formatVol(getSshVolumeStats(selectedTrxRka, entry.idx).koefisienPagu) + ']'"></option>
                                        </template>
                                    </select>
                                    <input type="number" min="0.01" step="0.01" x-model="trxItemVolume"
                                           placeholder="Vol"
                                           title="Koefisien / Volume"
                                           class="w-20 shrink-0 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-100 py-2.5 px-3 text-sm text-center">
                                    <button type="button"
                                            @click="applyRkaItemHelper()"
                                            :disabled="!selectedTrxSshItem || Number(trxItemVolume || 0) <= 0"
                                            class="shrink-0 px-3 py-2.5 rounded-lg text-xs sm:text-sm font-semibold border border-[#001F5B] dark:border-[#FFC000] text-[#001F5B] dark:text-[#FFC000] bg-white dark:bg-slate-950 hover:bg-[#001F5B]/5 disabled:opacity-40 transition-colors whitespace-nowrap">
                                        Terapkan
                                    </button>
                                    <button type="button"
                                            @click="appendRkaItemHelper()"
                                            :disabled="!selectedTrxSshItem || Number(trxItemVolume || 0) <= 0"
                                            class="shrink-0 px-3 py-2.5 rounded-lg text-xs sm:text-sm font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90 disabled:opacity-40 transition-opacity whitespace-nowrap">
                                        + Tambahkan
                                    </button>
                                </div>

                                <template x-if="selectedTrxSshItem">
                                    <div class="space-y-2 pt-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 dark:text-slate-300">
                                            <span>
                                                Hitung: <strong class="text-[#001F5B] dark:text-[#FFC000]" x-text="formatRupiah(calculatedSshSubtotal)"></strong>
                                                (<span x-text="formatVol(Math.max(0, Number(trxItemVolume || 0))) + ' ' + (selectedTrxSshItem.satuan || 'unit')"></span>)
                                            </span>
                                            <span x-text="'Anggaran RKA: ' + formatRupiah(selectedTrxSshItem.jumlah)"></span>
                                        </div>
                                        <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-lg bg-white/80 dark:bg-slate-950/70 border border-blue-200/70 dark:border-slate-700 text-xs">
                                            <div class="flex flex-wrap items-center gap-3">
                                                <span>Pagu Vol: <strong class="text-slate-800 dark:text-slate-100" x-text="formatVol(selectedSshVolStats.koefisienPagu) + ' ' + (selectedTrxSshItem.satuan || 'unit')"></strong></span>
                                                <span>Terpakai: <strong class="text-amber-600 dark:text-[#FFC000]" x-text="formatVol(selectedSshVolStats.volumeTerpakai)"></strong></span>
                                                <span>Sisa Volume: <strong :class="selectedSshVolStats.sisaVolume < 0 ? 'text-rose-600 dark:text-rose-400' : (selectedSshVolStats.sisaVolume === 0 ? 'text-[#001F5B] dark:text-slate-300' : 'text-emerald-600 dark:text-emerald-400')" x-text="formatVol(selectedSshVolStats.sisaVolume) + ' ' + (selectedTrxSshItem.satuan || 'unit')"></strong></span>
                                            </div>
                                            <template x-if="selectedSshVolStats.koefisienPagu > 0 && selectedSshVolStats.sisaVolume < 0">
                                                <span class="px-2 py-0.5 rounded-md font-bold bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-300 dark:border-rose-700"
                                                      x-text="'Melebihi koefisien RKA (lebih ' + formatVol(Math.abs(selectedSshVolStats.sisaVolume)) + ')'"></span>
                                            </template>
                                            <template x-if="selectedSshVolStats.koefisienPagu > 0 && selectedSshVolStats.sisaVolume >= 0 && Number(trxItemVolume || 0) > selectedSshVolStats.sisaVolume">
                                                <span class="px-2 py-0.5 rounded-md font-bold bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-[#FFC000] border border-amber-300 dark:border-amber-700"
                                                      x-text="'Input Vol melebihi sisa (' + formatVol(selectedSshVolStats.sisaVolume) + ')'"></span>
                                            </template>
                                            <template x-if="selectedSshVolStats.koefisienPagu > 0 && selectedSshVolStats.sisaVolume === 0 && Number(trxItemVolume || 0) === 0">
                                                <span class="px-2 py-0.5 rounded-md font-bold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                                    Volume RKA pas (100% terpakai)
                                                </span>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="trxSshUsages.length > 0">
                                    <div class="pt-2 border-t border-blue-200/70 dark:border-slate-700 space-y-1.5">
                                        <div class="flex items-center justify-between text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                            <span>Komponen SSH/SBU Tercatat di Transaksi Ini (<span x-text="trxSshUsages.length"></span>):</span>
                                            <button type="button" @click="trxSshUsages = []" class="text-rose-600 dark:text-rose-400 hover:underline">Bersihkan</button>
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="(u, uIdx) in trxSshUsages" :key="'ssh-u-' + uIdx">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs bg-white dark:bg-slate-950 border border-blue-200 dark:border-slate-700 text-slate-700 dark:text-slate-200">
                                                    <span x-text="(u.spesifikasi || u.uraian) + ' (' + formatVol(u.volume) + ' ' + (u.satuan || 'unit') + ' = ' + formatRupiah(u.subtotal) + ')'"></span>
                                                    <button type="button" @click="removeSshUsage(uIdx)"
                                                            class="text-rose-500 hover:text-rose-700 font-bold leading-none ml-0.5" title="Hapus komponen">&times;</button>
                                                </span>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Panel Estimasi Simulasi Saldo (5 Kolom) --}}
                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/80 border space-y-3"
                             :class="selectedTrxRka && trxSimulasi.isOverBudget
                                ? 'border-rose-300 dark:border-rose-800 bg-rose-50/70 dark:bg-rose-950/30'
                                : 'border-slate-200 dark:border-slate-800'">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">
                                    Estimasi Simulasi Saldo:
                                </span>
                                <template x-if="selectedTrxRka">
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-md"
                                          :class="trxSimulasi.isOverBudget
                                            ? 'bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-200'
                                            : 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'"
                                          x-text="trxSimulasi.isOverBudget ? 'Melebihi Saldo' : 'Saldo Mencukupi'"></span>
                                </template>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-sm">
                                <div>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">Pagu</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="formatRupiah(trxSimulasi.pagu)"></span>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">Terserap</span>
                                    <span class="font-semibold text-amber-600 dark:text-[#FFC000]" x-text="formatRupiah(trxSimulasi.terserap)"></span>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">Sisa</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="formatRupiah(trxSimulasi.sisaSaatIni)"></span>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">Realisasi Ini</span>
                                    <span class="font-semibold text-[#001F5B] dark:text-blue-300" x-text="formatRupiah(trxSimulasi.nominal)"></span>
                                </div>
                                <div class="col-span-2 sm:col-span-1">
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">Sisa Akhir</span>
                                    <span class="font-bold"
                                          :class="!selectedTrxRka
                                            ? 'text-slate-500 dark:text-slate-400'
                                            : (trxSimulasi.estimasiSisa >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400')"
                                          x-text="!selectedTrxRka ? 'Rp 0' : (trxSimulasi.estimasiSisa >= 0 ? formatRupiah(trxSimulasi.estimasiSisa) + ' (Aman)' : formatRupiah(trxSimulasi.estimasiSisa))"></span>
                                </div>
                            </div>

                            <template x-if="selectedTrxRka && trxSimulasi.isOverBudget">
                                <p class="text-sm font-medium text-rose-700 dark:text-rose-300">
                                    Peringatan: Nominal melebihi sisa saldo sebesar <span class="font-bold" x-text="formatRupiah(Math.abs(trxSimulasi.estimasiSisa))"></span>. Tombol simpan terkunci hingga nominal disesuaikan.
                                </p>
                            </template>
                        </div>

                        {{-- Tombol Aksi Bawah --}}
                        <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                            <button type="submit"
                                    :disabled="isTrxSubmitDisabled"
                                    class="px-4 py-2.5 rounded-lg text-sm font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90 disabled:opacity-40 transition-opacity">
                                <span x-text="trxSubmitting ? 'Menyimpan...' : 'Simpan Transaksi'"></span>
                            </button>
                            <button type="button"
                                    @click="submitTransaksi(true)"
                                    :disabled="isTrxSubmitDisabled"
                                    class="px-4 py-2.5 rounded-lg text-sm font-semibold border border-[#001F5B] dark:border-[#FFC000] text-[#001F5B] dark:text-[#FFC000] hover:bg-[#001F5B]/5 dark:hover:bg-[#FFC000]/10 disabled:opacity-40 transition-colors">
                                <span x-text="trxSubmitting ? 'Menyimpan...' : 'Simpan & Input Lagi'"></span>
                            </button>
                            <button type="button"
                                    x-show="trxTemplateSpj !== ''"
                                    @click="submitTransaksi(false, true)"
                                    :disabled="isTrxSubmitDisabled"
                                    class="px-4 py-2.5 rounded-lg text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white disabled:opacity-40 transition-colors">
                                <span x-text="trxSubmitting ? 'Memproses...' : 'Simpan &amp; Buka Template SPJ →'"></span>
                            </button>
                            <button type="button"
                                    @click="clearTrxDraft()"
                                    class="px-4 py-2.5 rounded-lg text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Kolom Kanan: Panel Riwayat Transaksi Rekening Terpilih --}}
                <div class="w-full min-w-0 p-6 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 space-y-4">
                    <div class="border-b border-slate-200 dark:border-slate-800 pb-4">
                        <h3 class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Riwayat Transaksi Rekening Terpilih</h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Daftar realisasi belanja pada rekening yang sedang dipilih</p>
                        <template x-if="selectedTrxRka">
                            <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                <code class="text-xs font-mono px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[#001F5B] dark:text-[#FFC000]" x-text="selectedTrxRka.kode"></code>
                                <span class="text-sm font-medium text-slate-700 dark:text-slate-200" x-text="selectedTrxRka.nama"></span>
                            </div>
                        </template>
                    </div>

                    {{-- 3 KPI Mini-Cards --}}
                    <div class="grid grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800">
                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Pagu</p>
                            <p class="text-sm sm:text-base font-bold text-[#001F5B] dark:text-slate-100 mt-1 break-words"
                               x-text="selectedTrxRka ? formatRupiah(selectedTrxRka.pagu) : 'Rp 0'"></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800">
                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Terserap</p>
                            <p class="text-sm sm:text-base font-bold text-amber-600 dark:text-[#FFC000] mt-1 break-words"
                               x-text="selectedTrxRka ? formatRupiah(Number(selectedTrxRka.pagu) - Number(selectedTrxRka.sisa)) : 'Rp 0'"></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800">
                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Sisa Saldo</p>
                            <p class="text-sm sm:text-base font-bold mt-1 break-words"
                               :class="selectedTrxRka && Number(selectedTrxRka.sisa) <= 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'"
                               x-text="selectedTrxRka ? formatRupiah(selectedTrxRka.sisa) : 'Rp 0'"></p>
                        </div>
                    </div>

                    {{-- Tabel Riwayat Transaksi --}}
                    <template x-if="!selectedTrxRka || getTransaksisForRka(selectedTrxRka.id).length === 0">
                        <div class="py-12 px-4 text-center rounded-xl border border-dashed border-slate-200 dark:border-slate-800">
                            <p class="text-sm text-slate-500 dark:text-slate-400">
                                Belum ada riwayat transaksi pada rekening ini. Transaksi yang baru dicatat akan muncul di sini.
                            </p>
                        </div>
                    </template>

                    <template x-if="selectedTrxRka && getTransaksisForRka(selectedTrxRka.id).length > 0">
                        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                            <table class="w-full text-left border-collapse text-sm min-w-[540px]">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        <th class="py-3 px-3 w-10 text-center">No</th>
                                        <th class="py-3 px-3 w-28">Tanggal</th>
                                        <th class="py-3 px-3">Uraian Belanja</th>
                                        <th class="py-3 px-3 text-right whitespace-nowrap">Jumlah (Rp)</th>
                                        <th class="py-3 px-3 text-right whitespace-nowrap">Sisa Akhir</th>
                                        <th class="py-3 px-3 text-right w-28">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                    <template x-for="(trx, idx) in getTransaksisForRka(selectedTrxRka.id)" :key="trx.id">
                                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                            <td class="py-3 px-3 text-center text-slate-500 dark:text-slate-400 align-top" x-text="idx + 1"></td>
                                            <td class="py-3 px-3 text-slate-600 dark:text-slate-300 whitespace-nowrap align-top" x-text="trx.tanggal"></td>
                                            <td class="py-3 px-3 text-slate-800 dark:text-slate-100 whitespace-pre-line align-top">
                                                <div x-text="trx.uraian"></div>
                                                <template x-if="hasSavedSpj(trx)">
                                                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-md text-[11px] font-semibold border"
                                                          :class="getSpjBadgeMeta(trx).badgeClass"
                                                          :title="getSpjDocForTrx(trx)?.catatan_revisi || ''"
                                                          x-text="getSpjBadgeMeta(trx).label">
                                                    </span>
                                                </template>
                                            </td>
                                            <td class="py-3 px-3 text-right font-semibold text-amber-600 dark:text-[#FFC000] whitespace-nowrap align-top" x-text="formatRupiah(trx.jumlah)"></td>
                                            <td class="py-3 px-3 text-right font-semibold text-emerald-600 dark:text-emerald-400 whitespace-nowrap align-top" x-text="formatRupiah(trx.sisa_akhir)"></td>
                                            <td class="py-3 px-3 text-right whitespace-nowrap align-top">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <a :href="getSpjRouteUrl(getSpjDocForTrx(trx)?.template_spj || trx.template_spj || detectSpjTemplateByRka(selectedTrxRka) || 'spj', trx.id, trx.rka_id, getSpjDocForTrx(trx)?.id || null)"
                                                       wire:navigate
                                                       class="px-2.5 py-1 rounded-md text-xs sm:text-sm font-semibold border transition-opacity hover:opacity-80"
                                                       :class="hasSavedSpj(trx)
                                                          ? 'border-emerald-300 dark:border-emerald-700 bg-emerald-600 text-white dark:bg-emerald-500 dark:text-slate-950'
                                                          : 'border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300'"
                                                       x-text="hasSavedSpj(trx) ? 'Edit / Cetak SPJ' : 'Buat SPJ'">
                                                    </a>
                                                    <button type="button" @click="openEditModal(trx)"
                                                            class="px-2.5 py-1 rounded-md text-xs sm:text-sm font-semibold border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 hover:opacity-80">
                                                        Edit
                                                    </button>
                                                    <button type="button" @click="deleteTransaksi(trx)"
                                                            class="px-2.5 py-1 rounded-md text-xs sm:text-sm font-semibold border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 hover:opacity-80">
                                                        Hapus
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </div>

            </div>
            </template>
        @endif

        {{-- ===================================================================== --}}
        {{-- TAB 3: MASTER RKA & IMPORT PDF SIPD                                   --}}
        {{-- ===================================================================== --}}
        @if($canManageRka)
            <template x-if="activeTab === 'master'">
            <div class="no-print space-y-6">

                {{-- Batch Upload Zone --}}
                <div class="p-6 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Import Otomatis PDF RKA-BELANJA SKPD (SIPD)</h3>
                            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Ekstrak Program, Kegiatan, Sub Kegiatan, Kode Rekening 6-segmen, Pagu, dan komponen SSH/SBU langsung dari file PDF SIPD.</p>
                        </div>
                        <button type="button" @click="manualRkaModalOpen = true"
                                class="px-4 py-2.5 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">
                            + Tambah RKA Manual
                        </button>
                    </div>

                    <div @dragover.prevent="isDragging = true"
                         @dragleave.prevent="isDragging = false"
                         @drop.prevent="handlePdfDrop($event)"
                         @click="$refs.pdfFileInput.click()"
                         class="border-2 border-dashed rounded-xl p-8 text-center cursor-pointer transition-colors"
                         :class="isDragging
                            ? 'border-[#001F5B] dark:border-[#FFC000] bg-blue-50/50 dark:bg-slate-800/70'
                            : 'border-slate-300 dark:border-slate-700 hover:border-[#001F5B] dark:hover:border-[#FFC000] bg-slate-50/50 dark:bg-slate-900/40'">
                        <input type="file" x-ref="pdfFileInput" accept=".pdf,application/pdf" multiple class="hidden" @change="handlePdfSelect($event)">
                        <svg class="w-10 h-10 mx-auto mb-3 text-[#001F5B] dark:text-[#FFC000]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                        </svg>
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200" x-text="pdfParsing ? 'Memproses & Mengekstrak PDF RKA SIPD...' : 'Seret & letakkan file PDF RKA SIPD (.pdf) di sini, atau klik untuk memilih banyak file'"></p>
                        <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500 mt-1.5">Mendukung batch multi-file PDF (maks 20 MB per file). Mendukung format Murni maupun Perubahan (Sebelum/Sesudah).</p>
                    </div>

                    {{-- Preview Table After PDF Extraction --}}
                    <template x-if="pdfPreviewDocs.length > 0">
                        <div class="space-y-4 pt-4 border-t border-slate-200 dark:border-slate-800">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                                    <span class="font-semibold" x-text="pdfPreviewDocs.length + ' file PDF'"></span>
                                    <span>&bull;</span>
                                    <span class="font-semibold text-[#001F5B] dark:text-[#FFC000]" x-text="pdfPreviewRecords.filter(r => r.selected).length + ' rekening siap disimpan'"></span>
                                    <template x-if="pdfPreviewRecords.filter(r => r.selected && isPreviewRecordIncomplete(r)).length > 0">
                                        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-300 dark:border-rose-700"
                                              x-text="pdfPreviewRecords.filter(r => r.selected && isPreviewRecordIncomplete(r)).length + ' baris perlu dilengkapi'"></span>
                                    </template>
                                </div>
                                <div class="flex items-center gap-3">
                                    <button type="button" @click="clearPdfPreview()"
                                            class="px-4 py-2.5 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                                        Batal
                                    </button>
                                    <button type="button" @click="commitPdfImport()" :disabled="pdfImporting || pdfPreviewRecords.filter(r => r.selected).length === 0"
                                            class="px-4 py-2.5 rounded-lg text-sm font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90 disabled:opacity-50 transition-opacity">
                                        <span x-text="pdfImporting ? 'Menyimpan...' : 'Simpan ke Database Kartu Kendali'"></span>
                                    </button>
                                </div>
                            </div>

                            {{-- Inline Validation / Import Error Details --}}
                            <template x-if="pdfImportError">
                                <div class="p-4 rounded-xl border border-rose-300 dark:border-rose-700 bg-rose-50 dark:bg-rose-950/40 text-sm text-rose-800 dark:text-rose-200 flex items-start justify-between gap-3">
                                    <div class="space-y-1">
                                        <p class="font-bold">Periksa Data Impor Berikut:</p>
                                        <p class="whitespace-pre-line leading-relaxed" x-text="pdfImportError"></p>
                                    </div>
                                    <button type="button" @click="pdfImportError = ''" class="text-rose-500 hover:text-rose-700 font-bold text-lg leading-none">&times;</button>
                                </div>
                            </template>

                            {{-- Document Warnings if any --}}
                            <template x-for="(doc, wIdx) in pdfPreviewDocs" :key="'warn-' + doc.file_name + '-' + wIdx">
                                <template x-if="doc.warnings && doc.warnings.length > 0">
                                    <div class="p-3.5 rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/40 text-sm text-amber-800 dark:text-amber-300">
                                        <span class="font-semibold" x-text="doc.file_name + ':'"></span>
                                        <span x-text="doc.warnings.join(' ')"></span>
                                    </div>
                                </template>
                            </template>

                            {{-- Editable Document Metadata Summary Cards --}}
                            <div class="space-y-3">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">
                                    Panel Metadata Dokumen PDF (Edit untuk memperbarui otomatis seluruh baris rekening dari dokumen terkait)
                                </h4>
                                <div class="grid grid-cols-1 gap-4">
                                    <template x-for="(doc, dIdx) in pdfPreviewDocs" :key="'doc-' + doc.file_name + '-' + dIdx">
                                        <div class="p-4 rounded-xl border bg-slate-50/70 dark:bg-slate-900/50 space-y-3"
                                             :class="(!(doc.program || '').trim() || !(doc.kegiatan || '').trim() || !(doc.sub_kegiatan || '').trim())
                                                ? 'border-rose-400 dark:border-rose-600'
                                                : 'border-slate-200 dark:border-slate-800'">
                                            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200 dark:border-slate-800">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-sm font-bold text-slate-800 dark:text-slate-100" x-text="doc.file_name"></span>
                                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-md bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-300"
                                                          x-text="doc.format_perubahan ? 'Format Perubahan' : 'Format Murni'"></span>
                                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/50 text-[#001F5B] dark:text-blue-300"
                                                          x-text="(doc.accounts_count || 0) + ' rekening'"></span>
                                                    <template x-if="!(doc.program || '').trim() || !(doc.kegiatan || '').trim() || !(doc.sub_kegiatan || '').trim()">
                                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-md bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-300 dark:border-rose-700">
                                                            Perlu dilengkapi
                                                        </span>
                                                    </template>
                                                </div>
                                                <span class="text-sm font-bold text-[#001F5B] dark:text-[#FFC000]" x-text="formatRupiah(doc.total_pagu)"></span>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                                                <div class="lg:col-span-1">
                                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Tahun Anggaran</label>
                                                    <input type="text" maxlength="4" x-model="doc.tahun_anggaran"
                                                           @input="syncDocMetadata(doc, 'tahun_anggaran')"
                                                           placeholder="2026"
                                                           class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                                </div>
                                                <div class="lg:col-span-2">
                                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Sumber Dana</label>
                                                    <input type="text" x-model="doc.sumber_dana"
                                                           @input="syncDocMetadata(doc, 'sumber_dana')"
                                                           placeholder="mis. PENDAPATAN ASLI DAERAH (PAD)"
                                                           class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                                </div>
                                                <div class="lg:col-span-3">
                                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Program <span class="text-rose-500">*</span></label>
                                                    <input type="text" x-model="doc.program"
                                                           @input="syncDocMetadata(doc, 'program')"
                                                           placeholder="Contoh: 5.05.03 PROGRAM ..."
                                                           :class="!(doc.program || '').trim() ? 'border-rose-500 dark:border-rose-500 bg-rose-50/40 dark:bg-rose-950/20' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950'"
                                                           class="w-full rounded-lg border text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                                </div>
                                                <div class="lg:col-span-3">
                                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Kegiatan <span class="text-rose-500">*</span></label>
                                                    <input type="text" x-model="doc.kegiatan"
                                                           @input="syncDocMetadata(doc, 'kegiatan')"
                                                           placeholder="Contoh: 5.05.03.2.02 ..."
                                                           :class="!(doc.kegiatan || '').trim() ? 'border-rose-500 dark:border-rose-500 bg-rose-50/40 dark:bg-rose-950/20' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950'"
                                                           class="w-full rounded-lg border text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                                </div>
                                                <div class="lg:col-span-3">
                                                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Sub Kegiatan <span class="text-rose-500">*</span></label>
                                                    <input type="text" x-model="doc.sub_kegiatan"
                                                           @input="syncDocMetadata(doc, 'sub_kegiatan')"
                                                           placeholder="Contoh: 5.05.03.2.02.0001 ..."
                                                           :class="!(doc.sub_kegiatan || '').trim() ? 'border-rose-500 dark:border-rose-500 bg-rose-50/40 dark:bg-rose-950/20' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950'"
                                                           class="w-full rounded-lg border text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                                <table class="w-full text-left border-collapse text-sm min-w-[960px]">
                                    <thead>
                                        <tr class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            <th class="py-3.5 px-3 w-10 text-center">
                                                <input type="checkbox" checked @change="toggleAllPreview($event.target.checked)" class="w-4 h-4 rounded">
                                            </th>
                                            <th class="py-3.5 px-2 w-12 text-center">No</th>
                                            <th class="py-3.5 px-4 min-w-[280px]">Program / Kegiatan / Sub Kegiatan</th>
                                            <th class="py-3.5 px-4">Kode Rekening</th>
                                            <th class="py-3.5 px-4 min-w-[220px]">Nama Rekening</th>
                                            <th class="py-3.5 px-4 text-right">Pagu (Rp)</th>
                                            <th class="py-3.5 px-4 text-center">SSH/SBU</th>
                                            <th class="py-3.5 px-4 text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                        <template x-for="(rec, idx) in pdfPreviewRecords" :key="idx">
                                            <tr :class="isPreviewRecordIncomplete(rec)
                                                    ? 'bg-rose-50/70 dark:bg-rose-950/25 border-l-4 border-l-rose-500'
                                                    : 'hover:bg-slate-50 dark:hover:bg-slate-800/40'">
                                                <td class="py-3.5 px-3 text-center align-top">
                                                    <input type="checkbox" x-model="rec.selected" class="w-4 h-4 rounded mt-2">
                                                </td>
                                                <td class="py-3.5 px-2 text-center align-top text-xs font-semibold text-slate-500 dark:text-slate-400 pt-5" x-text="idx + 1"></td>
                                                <td class="py-3.5 px-4 align-top space-y-1.5">
                                                    <div>
                                                        <input type="text" x-model="rec.program" placeholder="Nama Program (wajib diisi)"
                                                               :class="!(rec.program || '').trim() ? 'border-rose-500 dark:border-rose-500 bg-rose-50/50 dark:bg-rose-950/30' : 'border-slate-200 dark:border-slate-700 bg-transparent'"
                                                               class="w-full rounded-lg border text-xs text-slate-700 dark:text-slate-200 py-1.5 px-2.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                                    </div>
                                                    <div>
                                                        <input type="text" x-model="rec.kegiatan" placeholder="Nama Kegiatan (wajib diisi)"
                                                               :class="!(rec.kegiatan || '').trim() ? 'border-rose-500 dark:border-rose-500 bg-rose-50/50 dark:bg-rose-950/30' : 'border-slate-200 dark:border-slate-700 bg-transparent'"
                                                               class="w-full rounded-lg border text-xs font-medium text-slate-800 dark:text-slate-100 py-1.5 px-2.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                                    </div>
                                                    <div>
                                                        <input type="text" x-model="rec.sub_kegiatan" placeholder="Nama Sub Kegiatan (wajib diisi)"
                                                               :class="!(rec.sub_kegiatan || '').trim() ? 'border-rose-500 dark:border-rose-500 bg-rose-50/50 dark:bg-rose-950/30' : 'border-slate-200 dark:border-slate-700 bg-transparent'"
                                                               class="w-full rounded-lg border text-xs text-slate-600 dark:text-slate-300 py-1.5 px-2.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                                    </div>
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="text-[11px] font-medium px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300" x-text="'TA ' + (rec.tahun_anggaran || '2026')"></span>
                                                        <template x-if="rec.sumber_dana">
                                                            <span class="text-[11px] font-medium px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/40 text-[#001F5B] dark:text-blue-300" x-text="rec.sumber_dana"></span>
                                                        </template>
                                                    </div>
                                                </td>
                                                <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                                    <input type="text" x-model="rec.kode" placeholder="Kode Rekening"
                                                           :class="!(rec.kode || '').trim() ? 'border-rose-500 dark:border-rose-500 bg-rose-50/50 dark:bg-rose-950/30' : 'border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70'"
                                                           class="w-40 rounded-lg border text-xs font-mono text-[#001F5B] dark:text-[#FFC000] py-2 px-2.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                                </td>
                                                <td class="py-3.5 px-4 align-top">
                                                    <input type="text" x-model="rec.nama" placeholder="Nama Rekening (wajib diisi)"
                                                           :class="!(rec.nama || '').trim() ? 'border-rose-500 dark:border-rose-500 bg-rose-50/50 dark:bg-rose-950/30' : 'border-slate-200 dark:border-slate-700 bg-transparent'"
                                                           class="w-full rounded-lg border text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                                </td>
                                                <td class="py-3.5 px-4 align-top text-right whitespace-nowrap">
                                                    <input type="number" step="1" min="0" x-model.number="rec.pagu"
                                                           class="w-40 text-right rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent text-sm font-semibold text-slate-800 dark:text-slate-100 py-2 px-3">
                                                </td>
                                                <td class="py-3.5 px-4 align-top text-center whitespace-nowrap">
                                                    <button type="button" @click="sshModalRka = rec"
                                                            class="px-3 py-1.5 rounded-lg text-sm font-medium bg-slate-100 dark:bg-slate-800 text-[#001F5B] dark:text-[#FFC000] hover:underline">
                                                        <span x-text="(rec.rincian_items ? rec.rincian_items.length : 0) + ' item'"></span>
                                                    </button>
                                                </td>
                                                <td class="py-3.5 px-4 align-top text-center whitespace-nowrap">
                                                    <div class="flex flex-col items-center gap-1">
                                                        <span class="px-2.5 py-1 rounded-md text-xs font-semibold"
                                                              :class="rec.exists_in_db
                                                                ? 'bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-[#FFC000]'
                                                                : 'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300'"
                                                              x-text="rec.exists_in_db ? 'Update Pagu' : 'Baru'"></span>
                                                        <template x-if="isPreviewRecordIncomplete(rec)">
                                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-300 dark:border-rose-700">
                                                                Perlu dilengkapi
                                                            </span>
                                                        </template>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Master RKA Directory --}}
                <div class="p-6 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">
                            Direktori Master RKA (<span x-text="masterFilteredRkas.length"></span>)
                        </h3>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <button type="button"
                                    @click="resetMasterFilters()"
                                    x-show="masterFilterProgram || masterFilterKegiatan || masterFilterSubKegiatan || masterFilterRekening || masterSearch"
                                    class="text-sm font-semibold text-[#001F5B] dark:text-[#FFC000] hover:underline">
                                Reset Filter
                            </button>

                            <template x-if="canManageRka && selectedMasterRkaIds.length > 0">
                                <button type="button"
                                        @click="deleteSelectedRka()"
                                        :disabled="deletingSelectedRka"
                                        class="px-3.5 py-2 rounded-lg text-sm font-semibold border border-rose-300 dark:border-rose-700 bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/50 disabled:opacity-50 transition-colors">
                                    <span x-text="deletingSelectedRka ? 'Menghapus...' : ('Hapus Terpilih (' + selectedMasterRkaIds.length + ')')"></span>
                                </button>
                            </template>

                            <template x-if="canManageRka && rkas.length > 0">
                                <button type="button"
                                        @click="deleteAllRka()"
                                        :disabled="deletingAllRka"
                                        class="px-3.5 py-2 rounded-lg text-sm font-semibold border border-rose-200 dark:border-rose-800 bg-rose-600 text-white hover:bg-rose-700 disabled:opacity-50 transition-colors">
                                    <span x-text="deletingAllRka ? 'Menghapus Semua...' : 'Hapus Semua RKA'"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Dropdown Filter Program, Kegiatan, Sub Kegiatan, Rekening & Search --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                        <select x-model="masterFilterProgram"
                                @change="masterFilterKegiatan = ''; masterFilterSubKegiatan = ''; masterFilterRekening = ''"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">-- Semua Program --</option>
                            <template x-for="p in uniqueProgram(rkas)" :key="p">
                                <option :value="p" x-text="p"></option>
                            </template>
                        </select>

                        <select x-model="masterFilterKegiatan"
                                @change="masterFilterSubKegiatan = ''; masterFilterRekening = ''"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">-- Semua Kegiatan --</option>
                            <template x-for="k in uniqueKegiatanByProgram(rkas, masterFilterProgram)" :key="k">
                                <option :value="k" x-text="k"></option>
                            </template>
                        </select>

                        <select x-model="masterFilterSubKegiatan"
                                @change="masterFilterRekening = ''"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">-- Semua Sub Kegiatan --</option>
                            <template x-for="sk in uniqueSubKegiatanByFilter(rkas, masterFilterProgram, masterFilterKegiatan)" :key="sk">
                                <option :value="sk" x-text="sk"></option>
                            </template>
                        </select>

                        <select x-model="masterFilterRekening"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">-- Semua Rekening RKA --</option>
                            <template x-for="r in filterRekeningsByHierarchy(rkas, masterFilterProgram, masterFilterKegiatan, masterFilterSubKegiatan)" :key="r.id">
                                <option :value="r.id" x-text="r.kode + ' - ' + r.nama"></option>
                            </template>
                        </select>

                        <input type="text" x-model.debounce.200ms="masterSearch" placeholder="Cari kata kunci..."
                               class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                        <table class="w-full text-left border-collapse text-sm min-w-[840px]">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="py-3.5 px-4 w-10 text-center">
                                        <input type="checkbox"
                                               :checked="isAllMasterSelected"
                                               @change="toggleAllMasterSelection($event.target.checked)"
                                               class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-[#001F5B] focus:ring-[#001F5B]">
                                    </th>
                                    <th class="py-3.5 px-4">TA / Sumber Dana</th>
                                    <th class="py-3.5 px-4">Program, Kegiatan &amp; Sub Kegiatan</th>
                                    <th class="py-3.5 px-4">Rekening Belanja</th>
                                    <th class="py-3.5 px-4 text-right">Pagu</th>
                                    <th class="py-3.5 px-4 text-right">Sisa</th>
                                    <th class="py-3.5 px-4 text-center">Komponen SSH</th>
                                    <th class="py-3.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                <template x-if="masterFilteredRkas.length === 0">
                                    <tr>
                                        <td colspan="8" class="py-10 px-4 text-center text-sm text-slate-400 dark:text-slate-500 italic">
                                            Tidak ada data Master RKA yang sesuai dengan pilihan filter.
                                        </td>
                                    </tr>
                                </template>

                                <template x-for="rka in masterFilteredRkas" :key="rka.id">
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                        <td class="py-3.5 px-4 text-center align-top">
                                            <input type="checkbox"
                                                   :checked="isMasterSelected(rka.id)"
                                                   @change="toggleMasterSelection(rka.id, $event.target.checked)"
                                                   class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-[#001F5B] focus:ring-[#001F5B]">
                                        </td>
                                        <td class="py-3.5 px-4 align-top">
                                            <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="rka.tahun_anggaran || '2026'"></span>
                                            <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5" x-text="rka.sumber_dana || '-'"></div>
                                        </td>
                                        <td class="py-3.5 px-4 align-top max-w-xs space-y-0.5">
                                            <div class="text-xs font-semibold text-[#001F5B] dark:text-[#FFC000]" x-text="rka.program || '-'"></div>
                                            <div class="font-medium text-slate-800 dark:text-slate-100" x-text="rka.kegiatan || '-'"></div>
                                            <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400" x-text="rka.sub_kegiatan || '-'"></div>
                                        </td>
                                        <td class="py-3.5 px-4 align-top">
                                            <code class="text-xs font-mono px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[#001F5B] dark:text-[#FFC000]" x-text="rka.kode"></code>
                                            <div class="text-slate-700 dark:text-slate-200 mt-1" x-text="rka.nama"></div>
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap align-top">
                                            <div x-text="formatRupiah(rka.pagu)"></div>
                                            <template x-if="hasPaguShift(rka)">
                                                <div class="mt-1 space-y-0.5">
                                                    <span class="inline-block px-1.5 py-0.5 rounded text-[11px] font-bold border"
                                                          :class="getPaguDiff(rka) > 0
                                                            ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                                            : 'bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'"
                                                          x-text="formatSignedRupiah(getPaguDiff(rka))"></span>
                                                    <div class="text-[11px] font-normal text-slate-400" x-text="'Murni: ' + formatRupiah(rka.pagu_murni)"></div>
                                                </div>
                                            </template>
                                            <template x-if="hasPaguShift(rka) || (Array.isArray(rka.pagu_history) && rka.pagu_history.length > 0)">
                                                <button type="button" @click="openPaguHistoryModal(rka)"
                                                        class="mt-1 text-xs font-semibold text-[#001F5B] dark:text-[#FFC000] hover:underline">
                                                    Riwayat Pagu
                                                </button>
                                            </template>
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-semibold text-emerald-600 dark:text-emerald-400 whitespace-nowrap align-top" x-text="formatRupiah(rka.sisa)"></td>
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap align-top">
                                            <button type="button" @click="sshModalRka = rka"
                                                    class="px-3 py-1.5 rounded-lg text-sm font-medium border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-[#001F5B] dark:text-[#FFC000] hover:border-[#001F5B]">
                                                <span x-text="(rka.rincian_items ? rka.rincian_items.length : 0) + ' SSH'"></span>
                                            </button>
                                        </td>
                                        <td class="py-3.5 px-4 text-right whitespace-nowrap align-top">
                                            <template x-if="canManageRka">
                                                <div class="inline-flex items-center gap-2">
                                                    <button type="button"
                                                            @click="openEditRkaModal(rka)"
                                                            class="px-3 py-1.5 rounded-lg text-sm font-semibold border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 hover:opacity-80">
                                                        Edit
                                                    </button>
                                                    <button type="button"
                                                            @click="deleteRka(rka)"
                                                            :title="getTransaksisForRka(rka.id).length > 0 ? 'Hapus RKA beserta ' + getTransaksisForRka(rka.id).length + ' transaksi terkait' : 'Hapus RKA'"
                                                            class="px-3 py-1.5 rounded-lg text-sm font-semibold border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 hover:opacity-80">
                                                        Hapus
                                                    </button>
                                                </div>
                                            </template>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            </template>
        @endif

        {{-- ===================================================================== --}}
        {{-- TAB 4: CETAK LAPORAN                                                  --}}
        {{-- ===================================================================== --}}
        <template x-if="activeTab === 'laporan'">
        <div class="space-y-6">
            {{-- Filter Laporan & Pilihan Mode --}}
            <div class="no-print p-6 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
                {{-- Segmented Mode Laporan --}}
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-800">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Jenis Laporan Cetak A4 Landscape</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Pilih tampilan rinci per rekening, rekap 1 sub kegiatan, atau rekap seluruh rekening SKPD.</p>
                    </div>
                    <div class="inline-flex flex-wrap p-1 rounded-xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 gap-1">
                        <button type="button" @click="lapMode = 'rekening'"
                                class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors"
                                :class="lapMode === 'rekening'
                                    ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                                    : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'">
                            Kartu Kendali Per Rekening
                        </button>
                        <button type="button" @click="lapMode = 'sub_kegiatan'"
                                class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors"
                                :class="lapMode === 'sub_kegiatan'
                                    ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                                    : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'">
                            Rekap Per Sub Kegiatan
                        </button>
                        <button type="button" @click="lapMode = 'semua'"
                                class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors"
                                :class="lapMode === 'semua'
                                    ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]'
                                    : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'">
                            Rekap Seluruh Rekening / SKPD
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3.5">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tahun Anggaran</label>
                        <select x-model="lapTahun" @change="lapProgram = ''; lapKegiatan = ''; lapSubKegiatan = ''; lapRkaId = ''"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">-- Semua Tahun --</option>
                            <template x-for="ta in uniqueTahun(rkas)" :key="ta">
                                <option :value="ta" x-text="'TA ' + ta"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Periode Realisasi</label>
                        <select x-model="lapPeriode"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">Semua Periode</option>
                            <optgroup label="Per Triwulan">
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
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Program</label>
                        <select x-model="lapProgram" @change="lapKegiatan = ''; lapSubKegiatan = ''; lapRkaId = ''"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">-- Semua Program --</option>
                            <template x-for="p in uniqueProgram(lapSourceByTahun)" :key="p">
                                <option :value="p" x-text="p"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Kegiatan</label>
                        <select x-model="lapKegiatan" @change="lapSubKegiatan = ''; lapRkaId = ''"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">-- Semua Kegiatan --</option>
                            <template x-for="k in uniqueKegiatanByProgram(lapSourceByTahun, lapProgram)" :key="k">
                                <option :value="k" x-text="k"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Sub Kegiatan <span x-show="lapMode === 'sub_kegiatan'" class="text-rose-500">*</span>
                        </label>
                        <select x-model="lapSubKegiatan" @change="lapRkaId = ''"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">-- Pilih Sub Kegiatan --</option>
                            <template x-for="sk in uniqueSubKegiatanByFilter(lapSourceByTahun, lapProgram, lapKegiatan)" :key="sk">
                                <option :value="sk" x-text="sk"></option>
                            </template>
                        </select>
                    </div>
                    <div x-show="lapMode === 'rekening'">
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Rekening RKA <span class="text-rose-500">*</span>
                        </label>
                        <select x-model="lapRkaId"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="">-- Pilih Rekening --</option>
                            <template x-for="r in filterRekeningsByHierarchy(lapSourceByTahun, lapProgram, lapKegiatan, lapSubKegiatan)" :key="r.id">
                                <option :value="r.id" x-text="r.kode + ' - ' + r.nama"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <button type="button" @click="signerPanelOpen = !signerPanelOpen"
                            class="px-4 py-2.5 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">
                        <span x-text="signerPanelOpen ? 'Tutup Pengaturan Penandatangan' : 'Atur Pejabat Penandatangan'"></span>
                    </button>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <a :href="exportCsvUrl"
                           class="px-4 py-2.5 rounded-lg text-sm font-semibold border border-emerald-600 dark:border-emerald-500 bg-emerald-600 hover:bg-emerald-700 text-white flex items-center gap-2 transition-colors">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            <span>Export Excel (CSV)</span>
                        </a>

                        <button type="button" @click="window.print()" :disabled="!canPrintLaporan"
                                class="px-4 py-2.5 rounded-lg text-sm font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90 disabled:opacity-40 flex items-center gap-2 transition-opacity">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                            </svg>
                            <span>Cetak A4 Landscape</span>
                        </button>
                    </div>
                </div>

                {{-- Panel Pengaturan Pejabat Penandatangan (Tersimpan di localStorage) --}}
                <div x-show="signerPanelOpen" x-cloak
                     class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-sm font-bold text-[#001F5B] dark:text-[#FFC000]">Pejabat Penandatangan Dokumen</h4>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Otomatis mengambil default dari Master Pejabat SPJ. Perubahan manual tersimpan di browser.</p>
                        </div>
                        <button type="button" @click="resetSigners()"
                                class="text-sm font-semibold text-rose-600 dark:text-rose-400 hover:underline">
                            Sinkronkan dari Master Pejabat
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 space-y-3">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">PPTK</p>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Nama Lengkap &amp; Gelar</label>
                                <input type="text" x-model="signers.pptkNama" @input="saveSigners()"
                                       class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">NIP</label>
                                <input type="text" x-model="signers.pptkNip" @input="saveSigners()"
                                       class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 space-y-3">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Bendahara Pengeluaran</p>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Nama Lengkap &amp; Gelar</label>
                                <input type="text" x-model="signers.bendaharaNama" @input="saveSigners()"
                                       class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">NIP</label>
                                <input type="text" x-model="signers.bendaharaNip" @input="saveSigners()"
                                       class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 space-y-3">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Pengguna Anggaran</p>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Nama Lengkap &amp; Gelar</label>
                                <input type="text" x-model="signers.paNama" @input="saveSigners()"
                                       class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Pangkat / Golongan &amp; NIP</label>
                                <input type="text" x-model="signers.paNip" @input="saveSigners()"
                                       class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Tempat Cetak</label>
                                <input type="text" x-model="signers.tempat" @input="saveSigners()"
                                       class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Printable A4 Landscape Document --}}
            <div id="print-area" class="rounded-xl bg-white text-black border border-slate-200 dark:border-slate-800 shadow-xs p-6 sm:p-8">

                {{-- ================= MODE 1: KARTU KENDALI PER REKENING ================= --}}
                <template x-if="lapMode === 'rekening' && !selectedLapRka">
                    <div class="no-print py-16 text-center text-sm text-slate-400 italic">
                        Pilih Kegiatan, Sub Kegiatan, dan Rekening RKA di atas untuk menampilkan preview Laporan Kartu Kendali Per Rekening.
                    </div>
                </template>

                <template x-if="lapMode === 'rekening' && selectedLapRka">
                    <div class="space-y-4 text-[10.5pt] leading-snug">
                        <div class="flex items-center justify-between border-b-[3px] border-black pb-2 mb-1">
                            <img src="{{ asset('images/logotapin.png') }}" alt="Logo Tapin" loading="lazy" class="w-16 h-auto">
                            <div class="text-center flex-1">
                                <h1 class="text-sm font-bold tracking-wide uppercase">PEMERINTAH KABUPATEN TAPIN</h1>
                                <h2 class="text-base font-bold uppercase">BADAN PERENCANAAN PEMBANGUNAN, PENELITIAN DAN PENGEMBANGAN</h2>
                                <p class="text-[9pt]">Jalan Datu Nuraya RT. 1 Kel. Rangda Malingkung, Kawasan Rantau Baru 71114</p>
                            </div>
                            <div class="w-16"></div>
                        </div>
                        <div class="border-b border-black -mt-3 mb-3"></div>

                        <div class="text-center mb-3">
                            <h3 class="text-sm font-bold uppercase tracking-wider underline underline-offset-4">KARTU KENDALI KEGIATAN / SUB KEGIATAN</h3>
                            <p class="text-[9.5pt] mt-0.5"
                               x-text="'Tahun Anggaran ' + (selectedLapRka.tahun_anggaran || '2026') + (lapPeriode ? (' — Periode: ' + getPeriodeLabel(lapPeriode)) : '')"></p>
                        </div>

                        <table class="w-full text-[9.5pt] mb-3">
                            <tr>
                                <td class="w-36 font-semibold align-top py-0.5">Program</td>
                                <td class="w-3 align-top py-0.5">:</td>
                                <td class="align-top py-0.5" x-text="selectedLapRka.program || '-'"></td>
                                <td class="w-32 font-semibold align-top py-0.5">Kode Rekening</td>
                                <td class="w-3 align-top py-0.5">:</td>
                                <td class="w-44 font-semibold align-top py-0.5" x-text="selectedLapRka.kode"></td>
                            </tr>
                            <tr>
                                <td class="font-semibold align-top py-0.5">Kegiatan</td>
                                <td class="align-top py-0.5">:</td>
                                <td class="align-top py-0.5" x-text="selectedLapRka.kegiatan || '-'"></td>
                                <td class="font-semibold align-top py-0.5">Nama Rekening</td>
                                <td class="align-top py-0.5">:</td>
                                <td class="align-top py-0.5" x-text="selectedLapRka.nama"></td>
                            </tr>
                            <tr>
                                <td class="font-semibold align-top py-0.5">Sub Kegiatan</td>
                                <td class="align-top py-0.5">:</td>
                                <td class="align-top py-0.5" x-text="selectedLapRka.sub_kegiatan || '-'"></td>
                                <td class="font-semibold align-top py-0.5">Pagu Anggaran</td>
                                <td class="align-top py-0.5">:</td>
                                <td class="font-bold align-top py-0.5">
                                    <span x-text="formatRupiah(selectedLapRka.pagu)"></span>
                                    <span x-show="hasPaguShift(selectedLapRka)" class="font-normal text-[8.5pt]"
                                          x-text="' (Murni: ' + formatRupiah(selectedLapRka.pagu_murni) + ')'"></span>
                                </td>
                            </tr>
                        </table>

                        <table class="w-full border-collapse border border-black text-[9.5pt] print-table">
                            <thead>
                                <tr class="bg-gray-100">
                                    <th class="border border-black py-1.5 px-2 w-10 text-center">No</th>
                                    <th class="border border-black py-1.5 px-2 w-24 text-center">Tanggal</th>
                                    <th class="border border-black py-1.5 px-2 text-left">Uraian Belanja / Keterangan</th>
                                    <th class="border border-black py-1.5 px-2 w-28 text-center">Status SPJ</th>
                                    <th class="border border-black py-1.5 px-2 w-32 text-right">Realisasi (Rp)</th>
                                    <th class="border border-black py-1.5 px-2 w-32 text-right">Sisa Saldo (Rp)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="bg-gray-50 font-semibold">
                                    <td colspan="4" class="border border-black py-1.5 px-2 text-center">PAGU ANGGARAN AKTIF</td>
                                    <td class="border border-black py-1.5 px-2 text-center">-</td>
                                    <td class="border border-black py-1.5 px-2 text-right" x-text="formatRupiah(selectedLapRka.pagu)"></td>
                                </tr>

                                <template x-for="(trx, i) in getTransaksisForRkaByPeriode(selectedLapRka.id, lapPeriode)" :key="trx.id">
                                    <tr>
                                        <td class="border border-black py-1.5 px-2 text-center" x-text="i + 1"></td>
                                        <td class="border border-black py-1.5 px-2 text-center whitespace-nowrap" x-text="trx.tanggal"></td>
                                        <td class="border border-black py-1.5 px-2" x-text="trx.uraian"></td>
                                        <td class="border border-black py-1.5 px-2 text-center text-[8.5pt]" x-text="getSpjPrintStatusLabel(trx)"></td>
                                        <td class="border border-black py-1.5 px-2 text-right whitespace-nowrap" x-text="formatRupiah(trx.jumlah)"></td>
                                        <td class="border border-black py-1.5 px-2 text-right font-semibold whitespace-nowrap" x-text="formatRupiah(trx.sisa_akhir)"></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="bg-gray-100 font-bold">
                                    <td colspan="4" class="border border-black py-1.5 px-2 text-right uppercase"
                                        x-text="lapPeriode ? ('Total Realisasi (' + getPeriodeLabel(lapPeriode) + ') & Sisa Kumulatif') : 'Total Realisasi & Sisa Akhir'"></td>
                                    <td class="border border-black py-1.5 px-2 text-right whitespace-nowrap" x-text="formatRupiah(getRealisasiByPeriode(selectedLapRka, lapPeriode))"></td>
                                    <td class="border border-black py-1.5 px-2 text-right whitespace-nowrap" x-text="formatRupiah(selectedLapRka.sisa)"></td>
                                </tr>
                            </tfoot>
                        </table>

                        <div class="grid grid-cols-3 gap-6 pt-6 text-center text-[9.5pt]">
                            <div>
                                <p>Mengetahui,</p>
                                <p class="mb-14">Pejabat Pelaksana Teknis Kegiatan,</p>
                                <p class="font-bold underline underline-offset-2" x-text="signers.pptkNama"></p>
                                <p x-text="signers.pptkNip"></p>
                            </div>
                            <div>
                                <p>&nbsp;</p>
                                <p class="mb-14">Bendahara Pengeluaran,</p>
                                <p class="font-bold underline underline-offset-2" x-text="signers.bendaharaNama"></p>
                                <p x-text="signers.bendaharaNip"></p>
                            </div>
                            <div>
                                <p x-text="(signers.tempat || 'Rantau') + ', ' + todayFormatted()"></p>
                                <p class="mb-14">Kepala Badan / Pengguna Anggaran,</p>
                                <p class="font-bold underline underline-offset-2" x-text="signers.paNama"></p>
                                <p x-text="signers.paNip"></p>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- ================= MODE 2: REKAP PER SUB KEGIATAN ================= --}}
                <template x-if="lapMode === 'sub_kegiatan' && (!lapSubKegiatan || lapSubKegiatanRkas.length === 0)">
                    <div class="no-print py-16 text-center text-sm text-slate-400 italic">
                        Pilih Sub Kegiatan pada filter di atas untuk menampilkan Rekap Kartu Kendali seluruh rekening dalam 1 Sub Kegiatan.
                    </div>
                </template>

                <template x-if="lapMode === 'sub_kegiatan' && lapSubKegiatan && lapSubKegiatanRkas.length > 0">
                    <div class="space-y-4 text-[10pt] leading-snug">
                        <div class="flex items-center justify-between border-b-[3px] border-black pb-2 mb-1">
                            <img src="{{ asset('images/logotapin.png') }}" alt="Logo Tapin" loading="lazy" class="w-16 h-auto">
                            <div class="text-center flex-1">
                                <h1 class="text-sm font-bold tracking-wide uppercase">PEMERINTAH KABUPATEN TAPIN</h1>
                                <h2 class="text-base font-bold uppercase">BADAN PERENCANAAN PEMBANGUNAN, PENELITIAN DAN PENGEMBANGAN</h2>
                                <p class="text-[9pt]">Jalan Datu Nuraya RT. 1 Kel. Rangda Malingkung, Kawasan Rantau Baru 71114</p>
                            </div>
                            <div class="w-16"></div>
                        </div>
                        <div class="border-b border-black -mt-3 mb-3"></div>

                        <div class="text-center mb-3">
                            <h3 class="text-sm font-bold uppercase tracking-wider underline underline-offset-4">REKAPITULASI KARTU KENDALI PER SUB KEGIATAN</h3>
                            <p class="text-[9.5pt] mt-0.5"
                               x-text="'Tahun Anggaran ' + (lapSubKegiatanRkas[0]?.tahun_anggaran || lapTahun || '2026') + ' — Periode: ' + (lapPeriode ? getPeriodeLabel(lapPeriode) : 'Semua Periode')"></p>
                        </div>

                        <table class="w-full text-[9pt] mb-2">
                            <tr>
                                <td class="w-32 font-semibold align-top py-0.5">Program</td>
                                <td class="w-3 align-top py-0.5">:</td>
                                <td class="align-top py-0.5" x-text="lapSubKegiatanRkas[0]?.program || '-'"></td>
                            </tr>
                            <tr>
                                <td class="font-semibold align-top py-0.5">Kegiatan</td>
                                <td class="align-top py-0.5">:</td>
                                <td class="align-top py-0.5" x-text="lapSubKegiatanRkas[0]?.kegiatan || '-'"></td>
                            </tr>
                            <tr>
                                <td class="font-semibold align-top py-0.5">Sub Kegiatan</td>
                                <td class="align-top py-0.5">:</td>
                                <td class="font-bold align-top py-0.5" x-text="lapSubKegiatan"></td>
                            </tr>
                        </table>

                        <table class="w-full border-collapse border border-black text-[8.5pt] print-table">
                            <thead>
                                <tr class="bg-gray-100">
                                    <th class="border border-black py-1.5 px-1.5 w-8 text-center">No</th>
                                    <th class="border border-black py-1.5 px-1.5 w-32 text-left">Kode Rekening</th>
                                    <th class="border border-black py-1.5 px-1.5 text-left">Uraian Rekening</th>
                                    <th class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap">Pagu Murni</th>
                                    <th class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap">Pagu Aktif</th>
                                    <th class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="lapPeriode ? ('Real. ' + getPeriodeLabel(lapPeriode)) : 'Real. Periode'"></th>
                                    <th class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap">Real. Kumulatif</th>
                                    <th class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap">Sisa Pagu</th>
                                    <th class="border border-black py-1.5 px-1.5 w-14 text-right">% Serap</th>
                                    <th class="border border-black py-1.5 px-1.5 w-20 text-center">SPJ Selesai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(rka, idx) in lapSubKegiatanRkas" :key="'lsk-' + rka.id">
                                    <tr>
                                        <td class="border border-black py-1.5 px-1.5 text-center" x-text="idx + 1"></td>
                                        <td class="border border-black py-1.5 px-1.5 font-mono whitespace-nowrap" x-text="rka.kode"></td>
                                        <td class="border border-black py-1.5 px-1.5" x-text="rka.nama"></td>
                                        <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(rka.pagu_murni ?? rka.pagu)"></td>
                                        <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap font-semibold" x-text="formatRupiah(rka.pagu)"></td>
                                        <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(getRealisasiByPeriode(rka, lapPeriode))"></td>
                                        <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(Math.max(0, Number(rka.pagu || 0) - Number(rka.sisa || 0)))"></td>
                                        <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap font-semibold" x-text="formatRupiah(rka.sisa)"></td>
                                        <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="getPersenSerapan(rka).toFixed(1) + '%'"></td>
                                        <td class="border border-black py-1.5 px-1.5 text-center whitespace-nowrap"
                                            x-text="getRkaSpjCompliance(rka, lapPeriode).total > 0 ? (getRkaSpjCompliance(rka, lapPeriode).valid + '/' + getRkaSpjCompliance(rka, lapPeriode).total) : '-'"></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="bg-gray-100 font-bold">
                                    <td colspan="3" class="border border-black py-1.5 px-2 text-right uppercase">JUMLAH SUB KEGIATAN</td>
                                    <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(lapSubKegiatanTotals.paguMurni)"></td>
                                    <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(lapSubKegiatanTotals.paguAktif)"></td>
                                    <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(lapSubKegiatanTotals.realPeriode)"></td>
                                    <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(lapSubKegiatanTotals.realKumulatif)"></td>
                                    <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(lapSubKegiatanTotals.sisa)"></td>
                                    <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="lapSubKegiatanTotals.persen.toFixed(1) + '%'"></td>
                                    <td class="border border-black py-1.5 px-1.5 text-center whitespace-nowrap"
                                        x-text="lapSubKegiatanTotals.spjTotal > 0 ? (lapSubKegiatanTotals.spjValid + '/' + lapSubKegiatanTotals.spjTotal) : '-'"></td>
                                </tr>
                            </tfoot>
                        </table>

                        <div class="grid grid-cols-3 gap-6 pt-6 text-center text-[9.5pt]">
                            <div>
                                <p>Mengetahui,</p>
                                <p class="mb-14">Pejabat Pelaksana Teknis Kegiatan,</p>
                                <p class="font-bold underline underline-offset-2" x-text="signers.pptkNama"></p>
                                <p x-text="signers.pptkNip"></p>
                            </div>
                            <div>
                                <p>&nbsp;</p>
                                <p class="mb-14">Bendahara Pengeluaran,</p>
                                <p class="font-bold underline underline-offset-2" x-text="signers.bendaharaNama"></p>
                                <p x-text="signers.bendaharaNip"></p>
                            </div>
                            <div>
                                <p x-text="(signers.tempat || 'Rantau') + ', ' + todayFormatted()"></p>
                                <p class="mb-14">Kepala Badan / Pengguna Anggaran,</p>
                                <p class="font-bold underline underline-offset-2" x-text="signers.paNama"></p>
                                <p x-text="signers.paNip"></p>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- ================= MODE 3: REKAP SELURUH REKENING / SKPD ================= --}}
                <template x-if="lapMode === 'semua' && lapFilteredRkas.length === 0">
                    <div class="no-print py-16 text-center text-sm text-slate-400 italic">
                        Tidak ada rekening RKA yang sesuai dengan filter Tahun / Program / Kegiatan di atas.
                    </div>
                </template>

                <template x-if="lapMode === 'semua' && lapFilteredRkas.length > 0">
                    <div class="space-y-4 text-[10pt] leading-snug">
                        <div class="flex items-center justify-between border-b-[3px] border-black pb-2 mb-1">
                            <img src="{{ asset('images/logotapin.png') }}" alt="Logo Tapin" loading="lazy" class="w-16 h-auto">
                            <div class="text-center flex-1">
                                <h1 class="text-sm font-bold tracking-wide uppercase">PEMERINTAH KABUPATEN TAPIN</h1>
                                <h2 class="text-base font-bold uppercase">BADAN PERENCANAAN PEMBANGUNAN, PENELITIAN DAN PENGEMBANGAN</h2>
                                <p class="text-[9pt]">Jalan Datu Nuraya RT. 1 Kel. Rangda Malingkung, Kawasan Rantau Baru 71114</p>
                            </div>
                            <div class="w-16"></div>
                        </div>
                        <div class="border-b border-black -mt-3 mb-3"></div>

                        <div class="text-center mb-3">
                            <h3 class="text-sm font-bold uppercase tracking-wider underline underline-offset-4">REKAPITULASI KARTU KENDALI SELURUH REKENING BELANJA SKPD</h3>
                            <p class="text-[9.5pt] mt-0.5"
                               x-text="'Tahun Anggaran ' + (lapTahun || 'Semua TA') + ' — Periode: ' + (lapPeriode ? getPeriodeLabel(lapPeriode) : 'Semua Periode') + (lapProgram ? (' — ' + lapProgram) : '')"></p>
                        </div>

                        <table class="w-full border-collapse border border-black text-[8.5pt] print-table">
                            <thead>
                                <tr class="bg-gray-100">
                                    <th class="border border-black py-1.5 px-1.5 w-8 text-center">No</th>
                                    <th class="border border-black py-1.5 px-1.5 w-32 text-left">Kode Rekening</th>
                                    <th class="border border-black py-1.5 px-1.5 text-left">Uraian Rekening</th>
                                    <th class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap">Pagu Murni</th>
                                    <th class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap">Pagu Aktif</th>
                                    <th class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="lapPeriode ? ('Real. ' + getPeriodeLabel(lapPeriode)) : 'Real. Periode'"></th>
                                    <th class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap">Real. Kumulatif</th>
                                    <th class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap">Sisa Pagu</th>
                                    <th class="border border-black py-1.5 px-1.5 w-14 text-right">% Serap</th>
                                    <th class="border border-black py-1.5 px-1.5 w-20 text-center">SPJ Selesai</th>
                                </tr>
                            </thead>
                            <template x-for="(grp, gIdx) in lapGroupedRkas" :key="'lgrp-' + grp.key">
                                <tbody>
                                    <tr class="bg-gray-200 font-bold">
                                        <td colspan="10" class="border border-black py-1.5 px-2 text-left">
                                            <span x-text="(gIdx + 1) + '. ' + grp.sub_kegiatan"></span>
                                            <span class="font-normal text-[8pt]" x-text="' (' + grp.kegiatan + ')'"></span>
                                        </td>
                                    </tr>
                                    <template x-for="(rka, rIdx) in grp.items" :key="'lrka-' + rka.id">
                                        <tr>
                                            <td class="border border-black py-1 px-1.5 text-center" x-text="rIdx + 1"></td>
                                            <td class="border border-black py-1 px-1.5 font-mono whitespace-nowrap" x-text="rka.kode"></td>
                                            <td class="border border-black py-1 px-1.5" x-text="rka.nama"></td>
                                            <td class="border border-black py-1 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(rka.pagu_murni ?? rka.pagu)"></td>
                                            <td class="border border-black py-1 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(rka.pagu)"></td>
                                            <td class="border border-black py-1 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(getRealisasiByPeriode(rka, lapPeriode))"></td>
                                            <td class="border border-black py-1 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(Math.max(0, Number(rka.pagu || 0) - Number(rka.sisa || 0)))"></td>
                                            <td class="border border-black py-1 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(rka.sisa)"></td>
                                            <td class="border border-black py-1 px-1.5 text-right whitespace-nowrap" x-text="getPersenSerapan(rka).toFixed(1) + '%'"></td>
                                            <td class="border border-black py-1 px-1.5 text-center whitespace-nowrap"
                                                x-text="getRkaSpjCompliance(rka, lapPeriode).total > 0 ? (getRkaSpjCompliance(rka, lapPeriode).valid + '/' + getRkaSpjCompliance(rka, lapPeriode).total) : '-'"></td>
                                        </tr>
                                    </template>
                                    <tr class="bg-gray-50 font-bold">
                                        <td colspan="3" class="border border-black py-1 px-2 text-right">Subtotal Sub Kegiatan</td>
                                        <td class="border border-black py-1 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(grp.totals.paguMurni)"></td>
                                        <td class="border border-black py-1 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(grp.totals.paguAktif)"></td>
                                        <td class="border border-black py-1 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(grp.totals.realPeriode)"></td>
                                        <td class="border border-black py-1 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(grp.totals.realKumulatif)"></td>
                                        <td class="border border-black py-1 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(grp.totals.sisa)"></td>
                                        <td class="border border-black py-1 px-1.5 text-right whitespace-nowrap" x-text="grp.totals.persen.toFixed(1) + '%'"></td>
                                        <td class="border border-black py-1 px-1.5 text-center whitespace-nowrap"
                                            x-text="grp.totals.spjTotal > 0 ? (grp.totals.spjValid + '/' + grp.totals.spjTotal) : '-'"></td>
                                    </tr>
                                </tbody>
                            </template>
                            <tfoot>
                                <tr class="bg-gray-200 font-bold">
                                    <td colspan="3" class="border border-black py-1.5 px-2 text-right uppercase">GRAND TOTAL</td>
                                    <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(lapGrandTotals.paguMurni)"></td>
                                    <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(lapGrandTotals.paguAktif)"></td>
                                    <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(lapGrandTotals.realPeriode)"></td>
                                    <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(lapGrandTotals.realKumulatif)"></td>
                                    <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="formatRupiah(lapGrandTotals.sisa)"></td>
                                    <td class="border border-black py-1.5 px-1.5 text-right whitespace-nowrap" x-text="lapGrandTotals.persen.toFixed(1) + '%'"></td>
                                    <td class="border border-black py-1.5 px-1.5 text-center whitespace-nowrap"
                                        x-text="lapGrandTotals.spjTotal > 0 ? (lapGrandTotals.spjValid + '/' + lapGrandTotals.spjTotal) : '-'"></td>
                                </tr>
                            </tfoot>
                        </table>

                        <div class="grid grid-cols-3 gap-6 pt-6 text-center text-[9.5pt]">
                            <div>
                                <p>Mengetahui,</p>
                                <p class="mb-14">Pejabat Pelaksana Teknis Kegiatan,</p>
                                <p class="font-bold underline underline-offset-2" x-text="signers.pptkNama"></p>
                                <p x-text="signers.pptkNip"></p>
                            </div>
                            <div>
                                <p>&nbsp;</p>
                                <p class="mb-14">Bendahara Pengeluaran,</p>
                                <p class="font-bold underline underline-offset-2" x-text="signers.bendaharaNama"></p>
                                <p x-text="signers.bendaharaNip"></p>
                            </div>
                            <div>
                                <p x-text="(signers.tempat || 'Rantau') + ', ' + todayFormatted()"></p>
                                <p class="mb-14">Kepala Badan / Pengguna Anggaran,</p>
                                <p class="font-bold underline underline-offset-2" x-text="signers.paNama"></p>
                                <p x-text="signers.paNip"></p>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
        </template>

        {{-- ===================================================================== --}}
        {{-- MODALS                                                                --}}
        {{-- ===================================================================== --}}

        {{-- Modal Edit Transaksi --}}
        @if($canInputTransaksi)
        <div x-show="editModalOpen" x-cloak
             class="no-print fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="editModalOpen = false"
                 class="w-full max-w-lg rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-5">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h3 class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Edit Transaksi Kartu Kendali</h3>
                    <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
                </div>
                <template x-if="getSpjDocForTrx(editForm)">
                    <div class="p-3.5 rounded-xl border text-xs space-y-1"
                         :class="getSpjDocForTrx(editForm).status === 'valid'
                            ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200'
                            : 'bg-amber-50 dark:bg-amber-950/30 border-amber-300 dark:border-amber-800 text-amber-800 dark:text-amber-200'">
                        <div class="font-bold flex items-center gap-1.5">
                            <span x-text="getSpjDocForTrx(editForm).status === 'valid' ? 'Peringatan Guardrail: SPJ Berstatus Selesai / Siap Serah!' : 'Perhatian: Transaksi Terhubung ke Dokumen SPJ'"></span>
                        </div>
                        <p>
                            Dokumen SPJ <strong x-text="getSpjDocForTrx(editForm).nomor_spj || ('#' + getSpjDocForTrx(editForm).id)"></strong>
                            saat ini berstatus <strong x-text="getSpjBadgeMeta(editForm).label"></strong>.
                            Mengubah nominal transaksi akan otomatis mengubah status SPJ menjadi <strong>Perlu Perbaikan</strong> beserta catatan penyesuaian.
                        </p>
                    </div>
                </template>
                <form @submit.prevent="submitEditTransaksi()" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tanggal</label>
                        <input type="date" x-model="editForm.tanggal" required
                               class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Uraian Belanja</label>
                        <textarea x-model="editForm.uraian" required rows="3"
                                  class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Template Dokumen SPJ</label>
                        <select x-model="editForm.template_spj"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            @foreach ($spjTemplateOptions as $tplKey => $tplLabel)
                                <option value="{{ $tplKey }}">{{ $tplLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Jumlah (Rp)</label>
                        <input type="number" min="1" step="0.01" x-model="editForm.jumlah" required
                               class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 font-semibold focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <p class="mt-1.5 text-sm font-semibold text-[#001F5B] dark:text-[#FFC000]"
                           x-text="'Pratinjau: ' + formatRupiah(Number(editForm.jumlah) || 0)"></p>
                    </div>
                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-3">
                        <button type="button" @click="editModalOpen = false"
                                class="px-4 py-2.5 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" :disabled="editSaving"
                                class="px-4 py-2.5 rounded-lg text-sm font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]">
                            <span x-text="editSaving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        {{-- Modal Inspect SSH/SBU Details --}}
        <div x-show="sshModalRka !== null" x-cloak
             class="no-print fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="sshModalRka = null"
                 class="w-full max-w-4xl max-h-[85vh] flex flex-col rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 p-6 shadow-xs">
                <div class="flex items-start justify-between border-b border-slate-200 dark:border-slate-800 pb-3.5 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Detail Komponen SSH / SBU</h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 mt-1" x-text="sshModalRka ? (sshModalRka.kode + ' - ' + sshModalRka.nama) : ''"></p>
                    </div>
                    <button type="button" @click="sshModalRka = null" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
                </div>

                <div class="overflow-y-auto flex-1">
                    <template x-if="sshModalRka && (!sshModalRka.rincian_items || sshModalRka.rincian_items.length === 0)">
                        <p class="py-8 text-center text-sm text-slate-400 italic">Tidak ada komponen SSH/SBU pada rekening ini.</p>
                    </template>
                    <template x-if="sshModalRka && sshModalRka.rincian_items && sshModalRka.rincian_items.length > 0">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="py-3.5 px-4 w-10">No</th>
                                    <th class="py-3.5 px-4">Uraian</th>
                                    <th class="py-3.5 px-4">Spesifikasi</th>
                                    <th class="py-3.5 px-4 text-center">Koefisien</th>
                                    <th class="py-3.5 px-4">Satuan</th>
                                    <th class="py-3.5 px-4 text-right">Harga Satuan</th>
                                    <th class="py-3.5 px-4 text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                <template x-for="(item, idx) in sshModalRka.rincian_items" :key="idx">
                                    <tr>
                                        <td class="py-3.5 px-4 text-slate-500" x-text="idx + 1"></td>
                                        <td class="py-3.5 px-4 font-medium text-slate-800 dark:text-slate-100" x-text="item.uraian"></td>
                                        <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400" x-text="item.spesifikasi || '-'"></td>
                                        <td class="py-3.5 px-4 text-center text-slate-700 dark:text-slate-200" x-text="item.koefisien"></td>
                                        <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300" x-text="item.satuan"></td>
                                        <td class="py-3.5 px-4 text-right text-slate-600 dark:text-slate-300 whitespace-nowrap" x-text="formatRupiah(item.harga_satuan)"></td>
                                        <td class="py-3.5 px-4 text-right font-semibold text-[#001F5B] dark:text-[#FFC000] whitespace-nowrap" x-text="formatRupiah(item.jumlah)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </template>
                </div>

                <div class="pt-4 mt-4 border-t border-slate-200 dark:border-slate-800 flex justify-end">
                    <button type="button" @click="sshModalRka = null"
                            class="px-4 py-2.5 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        {{-- Modal Riwayat Pergeseran Pagu (Murni vs Perubahan) --}}
        <div x-show="paguHistoryModalRka !== null" x-cloak
             @keydown.escape.window="paguHistoryModalRka = null"
             class="no-print fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="paguHistoryModalRka = null"
                 class="w-full max-w-3xl max-h-[85vh] flex flex-col rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
                <div class="flex items-start justify-between border-b border-slate-200 dark:border-slate-800 pb-3.5">
                    <div>
                        <h3 class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Riwayat Pergeseran Pagu Anggaran</h3>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-0.5"
                           x-text="paguHistoryModalRka ? (paguHistoryModalRka.kode + ' - ' + paguHistoryModalRka.nama) : ''"></p>
                    </div>
                    <button type="button" @click="paguHistoryModalRka = null" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
                </div>

                <template x-if="paguHistoryModalRka">
                    <div class="space-y-4 overflow-y-auto flex-1">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800">
                                <p class="text-xs text-slate-500 dark:text-slate-400">Pagu Murni (Awal)</p>
                                <p class="text-base font-bold text-slate-800 dark:text-slate-100 mt-1"
                                   x-text="formatRupiah(paguHistoryModalRka.pagu_murni ?? paguHistoryModalRka.pagu)"></p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800">
                                <p class="text-xs text-slate-500 dark:text-slate-400">Pagu Saat Ini (Aktif)</p>
                                <p class="text-base font-bold text-[#001F5B] dark:text-[#FFC000] mt-1"
                                   x-text="formatRupiah(paguHistoryModalRka.pagu)"></p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800">
                                <p class="text-xs text-slate-500 dark:text-slate-400">Selisih Pergeseran</p>
                                <p class="text-base font-bold mt-1"
                                   :class="getPaguDiff(paguHistoryModalRka) > 0
                                      ? 'text-emerald-600 dark:text-emerald-400'
                                      : (getPaguDiff(paguHistoryModalRka) < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-600 dark:text-slate-300')"
                                   x-text="getPaguDiff(paguHistoryModalRka) === 0 ? 'Rp 0 (Tetap)' : formatSignedRupiah(getPaguDiff(paguHistoryModalRka))"></p>
                            </div>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        <th class="py-3 px-3">Tanggal</th>
                                        <th class="py-3 px-3">Sumber</th>
                                        <th class="py-3 px-3 text-right">Pagu Sebelum</th>
                                        <th class="py-3 px-3 text-right">Pagu Sesudah</th>
                                        <th class="py-3 px-3 text-right">Selisih</th>
                                        <th class="py-3 px-3">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                    <template x-if="!Array.isArray(paguHistoryModalRka.pagu_history) || paguHistoryModalRka.pagu_history.length === 0">
                                        <tr>
                                            <td colspan="6" class="py-8 text-center text-slate-400 italic">Belum ada catatan riwayat perubahan pagu.</td>
                                        </tr>
                                    </template>
                                    <template x-for="(h, hIdx) in (paguHistoryModalRka.pagu_history || [])" :key="'ph-' + hIdx">
                                        <tr>
                                            <td class="py-2.5 px-3 whitespace-nowrap text-slate-600 dark:text-slate-300" x-text="h.tanggal || '-'"></td>
                                            <td class="py-2.5 px-3 font-medium text-slate-800 dark:text-slate-100" x-text="h.sumber || '-'"></td>
                                            <td class="py-2.5 px-3 text-right whitespace-nowrap text-slate-600 dark:text-slate-300" x-text="formatRupiah(h.pagu_sebelum)"></td>
                                            <td class="py-2.5 px-3 text-right whitespace-nowrap font-semibold text-[#001F5B] dark:text-[#FFC000]" x-text="formatRupiah(h.pagu_sesudah)"></td>
                                            <td class="py-2.5 px-3 text-right whitespace-nowrap font-bold"
                                                :class="Number(h.selisih) > 0 ? 'text-emerald-600 dark:text-emerald-400' : (Number(h.selisih) < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-500')"
                                                x-text="formatSignedRupiah(h.selisih)"></td>
                                            <td class="py-2.5 px-3 text-slate-600 dark:text-slate-300" x-text="h.keterangan || '-'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>

                <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end">
                    <button type="button" @click="paguHistoryModalRka = null"
                            class="px-4 py-2 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        {{-- Modal Tambah RKA Manual --}}
        @if($canManageRka)
        <div x-show="manualRkaModalOpen" x-cloak
             class="no-print fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="manualRkaModalOpen = false"
                 class="w-full max-w-xl rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-5">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h3 class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Tambah Rekening RKA Manual</h3>
                    <button type="button" @click="manualRkaModalOpen = false" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
                </div>
                <form @submit.prevent="submitManualRka()" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tahun Anggaran</label>
                            <input type="text" maxlength="4" x-model="manualRkaForm.tahun_anggaran" required
                                   class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Sumber Dana</label>
                            <input type="text" x-model="manualRkaForm.sumber_dana" placeholder="mis. PENDAPATAN ASLI DAERAH (PAD)"
                                   class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Program</label>
                        <input type="text" x-model="manualRkaForm.program" required placeholder="5.05.02 PROGRAM ..."
                               class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Kegiatan</label>
                        <input type="text" x-model="manualRkaForm.kegiatan" required placeholder="5.05.02.2.04 ..."
                               class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Sub Kegiatan</label>
                        <input type="text" x-model="manualRkaForm.sub_kegiatan" required placeholder="5.05.02.2.04.0004 ..."
                               class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Kode Rekening</label>
                            <input type="text" x-model="manualRkaForm.kode" required placeholder="5.1.02.01.001.00052"
                                   class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Rekening</label>
                            <input type="text" x-model="manualRkaForm.nama" required placeholder="Belanja Makanan dan Minuman Rapat"
                                   class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Pagu Anggaran (Rp)</label>
                        <input type="number" min="0" step="1" x-model="manualRkaForm.pagu" required
                               class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 font-semibold focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-3">
                        <button type="button" @click="manualRkaModalOpen = false"
                                class="px-4 py-2.5 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" :disabled="manualRkaSaving"
                                class="px-4 py-2.5 rounded-lg text-sm font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]">
                            <span x-text="manualRkaSaving ? 'Menyimpan...' : 'Simpan RKA'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        {{-- Modal Edit RKA --}}
        @if($canManageRka)
        <div x-show="editRkaModalOpen" x-cloak
             class="no-print fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="editRkaModalOpen = false"
                 class="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-5">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h3 class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Edit Data Rekening RKA</h3>
                    <button type="button" @click="editRkaModalOpen = false" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
                </div>
                <form @submit.prevent="submitEditRka()" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Tahun Anggaran</label>
                            <input type="text" maxlength="4" x-model="editRkaForm.tahun_anggaran" required
                                   class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Sumber Dana</label>
                            <input type="text" x-model="editRkaForm.sumber_dana"
                                   class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Program</label>
                        <input type="text" x-model="editRkaForm.program" required
                               class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Kegiatan</label>
                        <input type="text" x-model="editRkaForm.kegiatan" required
                               class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Sub Kegiatan</label>
                        <input type="text" x-model="editRkaForm.sub_kegiatan" required
                               class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Kode Rekening</label>
                            <input type="text" x-model="editRkaForm.kode" required
                                   class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Nama Rekening</label>
                            <input type="text" x-model="editRkaForm.nama" required
                                   class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Pagu Anggaran (Rp)</label>
                            <span class="text-xs font-semibold text-amber-600 dark:text-[#FFC000]"
                                  x-text="'Realisasi Saat Ini: ' + formatRupiah(editRkaForm.totalRealisasi)"></span>
                        </div>
                        <input type="number" min="0" step="0.01" x-model="editRkaForm.pagu" required
                               class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2.5 px-3.5 font-semibold focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <p class="mt-1.5 text-sm font-semibold text-[#001F5B] dark:text-[#FFC000]"
                           x-text="'Pratinjau Pagu: ' + formatRupiah(Number(editRkaForm.pagu) || 0)"></p>
                        <template x-if="Number(editRkaForm.pagu) < Number(editRkaForm.totalRealisasi)">
                            <p class="mt-1 text-sm font-medium text-rose-600 dark:text-rose-400">
                                Pagu baru tidak boleh lebih kecil dari total realisasi yang sudah tercatat.
                            </p>
                        </template>
                    </div>
                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-3">
                        <button type="button" @click="editRkaModalOpen = false"
                                class="px-4 py-2.5 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="editRkaSaving || Number(editRkaForm.pagu) < Number(editRkaForm.totalRealisasi)"
                                class="px-4 py-2.5 rounded-lg text-sm font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] disabled:opacity-40">
                            <span x-text="editRkaSaving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif

    </div>

<script>
    window.kartuKendaliApp = function () {
        const SIGNERS_STORAGE_KEY = 'kartu_kendali_signers_v1';
        const masterPejabatPresets = @json($pejabatPresets);
        const formatMasterNip = (nip, pangkat = '') => {
            const cleanNip = String(nip || '').trim();
            const cleanPangkat = String(pangkat || '').trim();
            const nipText = cleanNip ? (cleanNip.toUpperCase().startsWith('NIP') ? cleanNip : ('NIP ' + cleanNip)) : '';
            if (cleanPangkat && nipText) return `${cleanPangkat} \u2022 ${nipText}`;
            return cleanPangkat || nipText;
        };
        const DEFAULT_SIGNERS = {
            pptkNama: masterPejabatPresets?.pptk?.nama || 'SITI NUR AZIZAH, S.Kom.',
            pptkNip: formatMasterNip(masterPejabatPresets?.pptk?.nip || '198501122009042004'),
            bendaharaNama: masterPejabatPresets?.bendahara?.nama || 'MUHAMMAD SYAHDANI, S.Ak.',
            bendaharaNip: formatMasterNip(masterPejabatPresets?.bendahara?.nip || '197509012009011006'),
            paNama: masterPejabatPresets?.pa?.nama || 'Dr. H. MEIDY HARRIS PRAYOGA, S.E., M.E., CGRE.',
            paNip: formatMasterNip(masterPejabatPresets?.pa?.nip || '198405222008031001', masterPejabatPresets?.pa?.pangkat || 'Pembina Tingkat I / IV/b'),
            tempat: 'Rantau',
        };

        return {
            canInputTransaksi: @json($canInputTransaksi),
            canManageRka: @json($canManageRka),
            csrfToken: '{{ csrf_token() }}',
            activeTab: 'dashboard',

            rkas: @json($rkas),
            transaksis: @json($transaksis),
            _trxMap: new Map(),
            spjDocsByTrx: @json($spjDocsByTrx),

            toast: { show: false, type: 'success', message: '' },

            // Tab 1: Dashboard & Monitoring
            dashViewMode: 'all',
            dashFilterTahun: '',
            dashFilterPeriode: '',
            dashFilterProgram: '',
            dashFilterKegiatan: '',
            dashFilterSubKegiatan: '',
            dashFilterRekening: '',
            dashSearch: '',
            expandedRkaIds: [],

            // Tab 2: Input Transaksi
            trxProgram: '',
            trxKegiatan: '',
            trxSubKegiatan: '',
            trxHideZeroRka: true,
            trxRekeningSearch: '',
            trxRkaId: '',
            trxSelectedItemIdx: '',
            trxItemVolume: 1,
            trxSshUsages: [],
            trxTanggal: new Date().toISOString().split('T')[0],
            trxUraian: '',
            trxTemplateSpj: '',
            trxJumlah: '',
            trxSubmitting: false,

            // Tab 3: Master RKA & PDF Import
            isDragging: false,
            pdfParsing: false,
            pdfImporting: false,
            pdfImportError: '',
            pdfPreviewDocs: [],
            pdfPreviewRecords: [],
            masterFilterProgram: '',
            masterFilterKegiatan: '',
            masterFilterSubKegiatan: '',
            masterFilterRekening: '',
            masterSearch: '',
            selectedMasterRkaIds: [],
            deletingSelectedRka: false,
            deletingAllRka: false,
            sshModalRka: null,
            paguHistoryModalRka: null,
            manualRkaModalOpen: false,
            manualRkaSaving: false,
            manualRkaForm: {
                tahun_anggaran: '2026',
                sumber_dana: 'PENDAPATAN ASLI DAERAH (PAD)',
                program: '',
                kegiatan: '',
                sub_kegiatan: '',
                kode: '',
                nama: '',
                pagu: 0,
            },
            editRkaModalOpen: false,
            editRkaSaving: false,
            editRkaForm: {
                id: null,
                tahun_anggaran: '2026',
                sumber_dana: '',
                program: '',
                kegiatan: '',
                sub_kegiatan: '',
                kode: '',
                nama: '',
                pagu: 0,
                totalRealisasi: 0,
            },

            // Tab 4: Laporan & Pejabat Penandatangan
            lapMode: 'rekening',
            lapPeriode: '',
            lapTahun: '',
            lapProgram: '',
            lapKegiatan: '',
            lapSubKegiatan: '',
            lapRkaId: '',
            signerPanelOpen: false,
            signers: { ...DEFAULT_SIGNERS },

            // Edit Transaksi Modal
            editModalOpen: false,
            editSaving: false,
            editForm: { id: null, rka_id: null, tanggal: '', uraian: '', template_spj: '', jumlah: 0 },

            init() {
                this.rebuildTransaksiIndex();
                try {
                    const saved = localStorage.getItem(SIGNERS_STORAGE_KEY);
                    if (saved) {
                        const parsed = JSON.parse(saved);
                        if (parsed && typeof parsed === 'object') {
                            this.signers = { ...DEFAULT_SIGNERS, ...parsed };
                        }
                    }
                } catch (e) {
                    this.signers = { ...DEFAULT_SIGNERS };
                }
            },

            saveSigners() {
                try {
                    localStorage.setItem(SIGNERS_STORAGE_KEY, JSON.stringify(this.signers));
                } catch (e) {}
            },

            resetSigners() {
                this.signers = { ...DEFAULT_SIGNERS };
                try { localStorage.removeItem(SIGNERS_STORAGE_KEY); } catch (e) {}
                this.notify('Pejabat penandatangan disinkronkan dari Master Pejabat default.');
            },

            notify(message, type = 'success') {
                this.toast = { show: true, type, message };
                setTimeout(() => { this.toast.show = false; }, 5000);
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

            formatVol(v) {
                const num = Number(v) || 0;
                return new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 2,
                }).format(num);
            },

            getPeriodeLabel(periodeKey) {
                if (!periodeKey) return 'Semua Periode';
                if (periodeKey === 'tw:1') return 'Triwulan I';
                if (periodeKey === 'tw:2') return 'Triwulan II';
                if (periodeKey === 'tw:3') return 'Triwulan III';
                if (periodeKey === 'tw:4') return 'Triwulan IV';
                if (periodeKey.startsWith('m:')) {
                    const m = Number(periodeKey.slice(2));
                    const months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                    return months[m] || periodeKey;
                }
                return periodeKey;
            },

            filterTransaksisByPeriode(list, periodeKey) {
                if (!Array.isArray(list)) return [];
                if (!periodeKey) return list;
                return list.filter(trx => {
                    const match = String(trx?.tanggal || '').match(/^\d{4}-(\d{2})/);
                    if (!match) return false;
                    const month = Number(match[1]);
                    if (periodeKey.startsWith('tw:')) {
                        const tw = Number(periodeKey.slice(3));
                        const minM = ((tw - 1) * 3) + 1;
                        const maxM = tw * 3;
                        return month >= minM && month <= maxM;
                    }
                    if (periodeKey.startsWith('m:')) {
                        return month === Number(periodeKey.slice(2));
                    }
                    return true;
                });
            },

            getTransaksisForRkaByPeriode(rkaId, periodeKey) {
                const all = this.getTransaksisForRka(rkaId);
                return this.filterTransaksisByPeriode(all, periodeKey);
            },

            getRealisasiByPeriode(rka, periodeKey) {
                if (!rka) return 0;
                if (!periodeKey) {
                    return Math.max(0, Number(rka.pagu || 0) - Number(rka.sisa || 0));
                }
                return this.getTransaksisForRkaByPeriode(rka.id, periodeKey)
                    .reduce((sum, t) => sum + (Number(t.jumlah) || 0), 0);
            },

            getPersenSerapanByPeriode(rka, periodeKey) {
                const pagu = Number(rka?.pagu || 0);
                if (pagu <= 0) return 0;
                const real = this.getRealisasiByPeriode(rka, periodeKey);
                return Math.min(100, (real / pagu) * 100);
            },

            hasPaguShift(rka) {
                if (!rka || rka.pagu_murni === null || rka.pagu_murni === undefined) return false;
                return Number(rka.pagu_murni) > 0 && Math.abs(Number(rka.pagu || 0) - Number(rka.pagu_murni || 0)) >= 0.01;
            },

            getPaguDiff(rka) {
                if (!rka) return 0;
                const murni = rka.pagu_murni !== null && rka.pagu_murni !== undefined ? Number(rka.pagu_murni) : Number(rka.pagu || 0);
                return Math.round((Number(rka.pagu || 0) - murni) * 100) / 100;
            },

            openPaguHistoryModal(rka) {
                this.paguHistoryModalRka = rka;
            },

            getRkaSpjCompliance(rka, periodeKey = '') {
                const list = this.getTransaksisForRkaByPeriode(rka?.id, periodeKey);
                let valid = 0;
                let revisi = 0;
                let menunggu = 0;
                let draft = 0;
                let belum = 0;
                list.forEach(trx => {
                    const doc = this.getSpjDocForTrx(trx);
                    if (doc) {
                        if (doc.status === 'valid') valid++;
                        else if (doc.status === 'revisi') revisi++;
                        else if (doc.status === 'menunggu_periksa') menunggu++;
                        else draft++;
                    } else if (this.hasSavedSpj(trx)) {
                        draft++;
                    } else {
                        belum++;
                    }
                });
                return { total: list.length, valid, revisi, menunggu, draft, belum };
            },

            getSpjPrintStatusLabel(trx) {
                const doc = this.getSpjDocForTrx(trx);
                if (doc) {
                    if (doc.status === 'valid') return 'Selesai';
                    if (doc.status === 'revisi') return 'Perlu Perbaikan';
                    if (doc.status === 'menunggu_periksa') return 'Cek Internal';
                    return 'Draft';
                }
                return this.hasSavedSpj(trx) ? 'Draft' : 'Belum SPJ';
            },

            getSshVolumeStats(rka, itemIndex, includeCurrentDraft = true) {
                const idx = Number(itemIndex);
                const item = (rka && Array.isArray(rka.rincian_items)) ? rka.rincian_items[idx] : null;
                if (!item) {
                    return { koefisienPagu: 0, volumeTerpakai: 0, sisaVolume: 0 };
                }
                const koefisienPagu = Number(item.koefisien || 0);
                const itemUraian = String(item.uraian || '').trim().toLowerCase();
                let volumeTerpakai = 0;

                this.getTransaksisForRka(rka.id).forEach(trx => {
                    if (!Array.isArray(trx.ssh_usage)) return;
                    trx.ssh_usage.forEach(u => {
                        const matchByIdx = u.item_index !== null && u.item_index !== undefined && Number(u.item_index) === idx;
                        const matchByName = (u.item_index === null || u.item_index === undefined) && String(u.uraian || '').trim().toLowerCase() === itemUraian;
                        if (matchByIdx || matchByName) {
                            volumeTerpakai += Number(u.volume) || 0;
                        }
                    });
                });

                if (includeCurrentDraft && this.selectedTrxRka && Number(this.selectedTrxRka.id) === Number(rka.id)) {
                    (this.trxSshUsages || []).forEach(u => {
                        const matchByIdx = u.item_index !== null && u.item_index !== undefined && Number(u.item_index) === idx;
                        const matchByName = (u.item_index === null || u.item_index === undefined) && String(u.uraian || '').trim().toLowerCase() === itemUraian;
                        if (matchByIdx || matchByName) {
                            volumeTerpakai += Number(u.volume) || 0;
                        }
                    });
                }

                volumeTerpakai = Math.round(volumeTerpakai * 10000) / 10000;
                const sisaVolume = Math.round((koefisienPagu - volumeTerpakai) * 10000) / 10000;
                return { koefisienPagu, volumeTerpakai, sisaVolume };
            },

            formatInputRupiah(val) {
                if (val === '' || val === null || val === undefined) return '';
                const num = Number(val);
                if (!Number.isFinite(num) || num <= 0) return '';
                return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(num);
            },

            onTrxJumlahInput(event) {
                const digits = String(event.target.value || '').replace(/\D/g, '');
                if (!digits) {
                    this.trxJumlah = '';
                    event.target.value = '';
                    return;
                }
                const num = parseInt(digits, 10);
                this.trxJumlah = num;
                event.target.value = new Intl.NumberFormat('id-ID').format(num);
            },

            todayFormatted() {
                return new Date().toLocaleDateString('id-ID', {
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric',
                });
            },

            get dashSourceRkas() {
                if (this.dashViewMode === 'realized') {
                    return this.rkas.filter(r => this.getRealisasiByPeriode(r, this.dashFilterPeriode) > 0);
                }
                return this.rkas;
            },

            get dashSourceByTahun() {
                if (!this.dashFilterTahun) return this.dashSourceRkas;
                return this.dashSourceRkas.filter(r => (r.tahun_anggaran || '2026') === this.dashFilterTahun);
            },

            get dashFilteredRkas() {
                const kw = (this.dashSearch || '').trim().toLowerCase();
                return this.dashSourceByTahun.filter(r => {
                    if (this.dashFilterProgram && r.program !== this.dashFilterProgram) return false;
                    if (this.dashFilterKegiatan && r.kegiatan !== this.dashFilterKegiatan) return false;
                    if (this.dashFilterSubKegiatan && r.sub_kegiatan !== this.dashFilterSubKegiatan) return false;
                    if (this.dashFilterRekening && Number(r.id) !== Number(this.dashFilterRekening)) return false;
                    if (kw) {
                        const matchMeta = [r.program, r.kegiatan, r.sub_kegiatan, r.kode, r.nama, r.sumber_dana]
                            .some(v => (v || '').toLowerCase().includes(kw));
                        const matchItems = Array.isArray(r.rincian_items) && r.rincian_items.some(i =>
                            ((i.uraian || '') + ' ' + (i.spesifikasi || '')).toLowerCase().includes(kw)
                        );
                        if (!matchMeta && !matchItems) return false;
                    }
                    return true;
                });
            },

            get isAllDashExpanded() {
                if (this.dashFilteredRkas.length === 0) return false;
                return this.dashFilteredRkas.every(r => this.expandedRkaIds.includes(r.id));
            },

            toggleAllDashExpand() {
                const visibleIds = this.dashFilteredRkas.map(r => r.id);
                if (this.isAllDashExpanded) {
                    this.expandedRkaIds = this.expandedRkaIds.filter(id => !visibleIds.includes(id));
                } else {
                    const merged = new Set([...this.expandedRkaIds, ...visibleIds]);
                    this.expandedRkaIds = Array.from(merged);
                }
            },

            getRkaStatus(rka) {
                const sisa = Number(rka.sisa || 0);
                if (sisa <= 0) {
                    return {
                        label: 'Habis',
                        badgeClass: 'bg-rose-100 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800',
                    };
                }
                const persen = this.getPersenSerapan(rka);
                if (persen >= 85) {
                    return {
                        label: 'Hampir Habis',
                        badgeClass: 'bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-[#FFC000] border-amber-200 dark:border-amber-800',
                    };
                }
                return {
                    label: 'Tersedia',
                    badgeClass: 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                };
            },

            get dashGroupedRkas() {
                const map = new Map();
                for (const rka of this.dashFilteredRkas) {
                    const key = `${rka.program || ''}|||${rka.kegiatan || ''}|||${rka.sub_kegiatan || ''}`;
                    if (!map.has(key)) {
                        map.set(key, {
                            key,
                            program: rka.program || '-',
                            kegiatan: rka.kegiatan || '-',
                            sub_kegiatan: rka.sub_kegiatan || '-',
                            tahun_anggaran: rka.tahun_anggaran || '2026',
                            sumber_dana: rka.sumber_dana || '',
                            items: [],
                            totalPagu: 0,
                            totalSisa: 0,
                            totalTerserap: 0,
                        });
                    }
                    const grp = map.get(key);
                    grp.items.push(rka);
                    const pagu = Number(rka.pagu || 0);
                    const sisa = Number(rka.sisa || 0);
                    grp.totalPagu += pagu;
                    grp.totalSisa += sisa;
                    grp.totalTerserap += this.getRealisasiByPeriode(rka, this.dashFilterPeriode);
                }
                return Array.from(map.values());
            },

            get kpiSummary() {
                const list = this.dashFilteredRkas;
                const totalPagu = list.reduce((sum, r) => sum + Number(r.pagu || 0), 0);
                const totalSisa = list.reduce((sum, r) => sum + Number(r.sisa || 0), 0);
                const totalTerserap = list.reduce((sum, r) => sum + this.getRealisasiByPeriode(r, this.dashFilterPeriode), 0);
                const persenTerserap = totalPagu > 0 ? Math.min(100, (totalTerserap / totalPagu) * 100) : 0;
                const countSubKegiatan = new Set(list.map(r => r.sub_kegiatan).filter(Boolean)).size;
                const countTransaksi = list.reduce((sum, r) => sum + this.getTransaksisForRkaByPeriode(r.id, this.dashFilterPeriode).length, 0);
                return {
                    totalPagu,
                    totalTerserap,
                    persenTerserap,
                    totalSisa,
                    countSubKegiatan,
                    countRekening: list.length,
                    countTransaksi,
                };
            },

            get trxFilteredRekeningOptions() {
                let list = this.filterRekeningsByHierarchy(this.rkas, this.trxProgram, this.trxKegiatan, this.trxSubKegiatan);
                if (this.trxHideZeroRka) {
                    list = list.filter(r =>
                        (Number(r.pagu || 0) > 0 && Number(r.sisa || 0) > 0)
                        || (this.trxRkaId && Number(r.id) === Number(this.trxRkaId))
                    );
                }
                const kw = (this.trxRekeningSearch || '').trim().toLowerCase();
                if (!kw) return list;
                return list.filter(r =>
                    ((r.kode || '') + ' ' + (r.nama || '') + ' ' + (r.sub_kegiatan || '')).toLowerCase().includes(kw)
                );
            },

            get activeTrxSshItems() {
                const rka = this.selectedTrxRka;
                if (!rka || !Array.isArray(rka.rincian_items)) return [];
                const result = [];
                rka.rincian_items.forEach((comp, idx) => {
                    if (Number(comp.koefisien || 0) <= 0 && Number(comp.jumlah || 0) <= 0) {
                        return;
                    }
                    result.push({ comp, idx });
                });
                return result;
            },

            get hiddenZeroSshCount() {
                const rka = this.selectedTrxRka;
                if (!rka || !Array.isArray(rka.rincian_items)) return 0;
                return Math.max(0, rka.rincian_items.length - this.activeTrxSshItems.length);
            },

            get selectedTrxRka() {
                if (!this.trxRkaId) return null;
                return this.rkas.find(r => Number(r.id) === Number(this.trxRkaId)) || null;
            },

            get selectedTrxSshItem() {
                const rka = this.selectedTrxRka;
                if (!rka || !Array.isArray(rka.rincian_items) || this.trxSelectedItemIdx === '') return null;
                return rka.rincian_items[Number(this.trxSelectedItemIdx)] || null;
            },

            get calculatedSshSubtotal() {
                const comp = this.selectedTrxSshItem;
                if (!comp) return 0;
                const vol = Number(this.trxItemVolume || 0);
                if (vol <= 0) return 0;
                const harga = Number(comp.harga_satuan || 0);
                return Math.round(harga * vol * 100) / 100;
            },

            get selectedSshVolStats() {
                if (!this.selectedTrxRka || this.trxSelectedItemIdx === '') {
                    return { koefisienPagu: 0, volumeTerpakai: 0, sisaVolume: 0 };
                }
                return this.getSshVolumeStats(this.selectedTrxRka, Number(this.trxSelectedItemIdx), true);
            },

            get trxSimulasi() {
                const rka = this.selectedTrxRka;
                if (!rka) {
                    return { pagu: 0, terserap: 0, sisaSaatIni: 0, nominal: 0, estimasiSisa: 0, isOverBudget: false };
                }
                const pagu = Number(rka.pagu || 0);
                const sisaSaatIni = Number(rka.sisa || 0);
                const terserap = Math.max(0, pagu - sisaSaatIni);
                const nominal = Math.max(0, Number(this.trxJumlah) || 0);
                const estimasiSisa = sisaSaatIni - nominal;
                return {
                    pagu,
                    terserap,
                    sisaSaatIni,
                    nominal,
                    estimasiSisa,
                    isOverBudget: nominal > sisaSaatIni,
                };
            },

            get isTrxSubmitDisabled() {
                return this.trxSubmitting
                    || !this.trxRkaId
                    || !(this.trxUraian || '').trim()
                    || !(Number(this.trxJumlah) > 0)
                    || this.trxSimulasi.isOverBudget;
            },

            get masterFilteredRkas() {
                const kw = (this.masterSearch || '').trim().toLowerCase();
                return this.rkas.filter(r => {
                    if (this.masterFilterProgram && r.program !== this.masterFilterProgram) return false;
                    if (this.masterFilterKegiatan && r.kegiatan !== this.masterFilterKegiatan) return false;
                    if (this.masterFilterSubKegiatan && r.sub_kegiatan !== this.masterFilterSubKegiatan) return false;
                    if (this.masterFilterRekening && Number(r.id) !== Number(this.masterFilterRekening)) return false;
                    if (kw) {
                        const match = [r.tahun_anggaran, r.sumber_dana, r.program, r.kegiatan, r.sub_kegiatan, r.kode, r.nama]
                            .some(v => (v || '').toLowerCase().includes(kw));
                        if (!match) return false;
                    }
                    return true;
                });
            },

            get isAllMasterSelected() {
                if (this.masterFilteredRkas.length === 0) return false;
                return this.masterFilteredRkas.every(r => this.selectedMasterRkaIds.includes(Number(r.id)));
            },

            isMasterSelected(id) {
                return this.selectedMasterRkaIds.includes(Number(id));
            },

            toggleMasterSelection(id, checked) {
                const numId = Number(id);
                if (checked) {
                    if (!this.selectedMasterRkaIds.includes(numId)) {
                        this.selectedMasterRkaIds.push(numId);
                    }
                } else {
                    this.selectedMasterRkaIds = this.selectedMasterRkaIds.filter(x => x !== numId);
                }
            },

            toggleAllMasterSelection(checked) {
                const visibleIds = this.masterFilteredRkas.map(r => Number(r.id));
                if (checked) {
                    const merged = new Set([...this.selectedMasterRkaIds, ...visibleIds]);
                    this.selectedMasterRkaIds = Array.from(merged);
                } else {
                    this.selectedMasterRkaIds = this.selectedMasterRkaIds.filter(id => !visibleIds.includes(id));
                }
            },

            get lapSourceByTahun() {
                if (!this.lapTahun) return this.rkas;
                return this.rkas.filter(r => (r.tahun_anggaran || '2026') === this.lapTahun);
            },

            get exportCsvUrl() {
                const base = @json(route('kartukendali.exportCsv'));
                const params = new URLSearchParams();
                if (this.lapTahun) params.set('tahun_anggaran', this.lapTahun);
                if (this.lapProgram) params.set('program', this.lapProgram);
                if (this.lapKegiatan) params.set('kegiatan', this.lapKegiatan);
                if (this.lapSubKegiatan) params.set('sub_kegiatan', this.lapSubKegiatan);
                if (this.lapMode === 'rekening' && this.lapRkaId) params.set('rka_id', this.lapRkaId);
                if (this.lapPeriode && this.lapPeriode.startsWith('tw:')) {
                    params.set('periode_tipe', 'triwulan');
                    params.set('triwulan', this.lapPeriode.slice(3));
                } else if (this.lapPeriode && this.lapPeriode.startsWith('m:')) {
                    params.set('periode_tipe', 'bulan');
                    params.set('bulan', this.lapPeriode.slice(2));
                } else {
                    params.set('periode_tipe', 'semua');
                }
                const qs = params.toString();
                return qs ? `${base}?${qs}` : base;
            },

            get selectedLapRka() {
                if (!this.lapRkaId) return null;
                return this.rkas.find(r => Number(r.id) === Number(this.lapRkaId)) || null;
            },

            get lapFilteredRkas() {
                return this.filterRekeningsByHierarchy(
                    this.lapSourceByTahun,
                    this.lapProgram,
                    this.lapKegiatan,
                    this.lapSubKegiatan
                );
            },

            get lapSubKegiatanRkas() {
                if (!this.lapSubKegiatan) return [];
                return this.filterRekeningsByHierarchy(
                    this.lapSourceByTahun,
                    this.lapProgram,
                    this.lapKegiatan,
                    this.lapSubKegiatan
                );
            },

            calcReportTotals(rkaList) {
                const acc = {
                    paguMurni: 0,
                    paguAktif: 0,
                    realPeriode: 0,
                    realKumulatif: 0,
                    sisa: 0,
                    persen: 0,
                    spjValid: 0,
                    spjTotal: 0,
                };
                (rkaList || []).forEach(rka => {
                    const pagu = Number(rka.pagu || 0);
                    const murni = rka.pagu_murni !== null && rka.pagu_murni !== undefined ? Number(rka.pagu_murni) : pagu;
                    const sisa = Number(rka.sisa || 0);
                    const comp = this.getRkaSpjCompliance(rka, this.lapPeriode);
                    acc.paguMurni += murni;
                    acc.paguAktif += pagu;
                    acc.realPeriode += this.getRealisasiByPeriode(rka, this.lapPeriode);
                    acc.realKumulatif += Math.max(0, pagu - sisa);
                    acc.sisa += sisa;
                    acc.spjValid += comp.valid;
                    acc.spjTotal += comp.total;
                });
                acc.persen = acc.paguAktif > 0 ? Math.min(100, (acc.realKumulatif / acc.paguAktif) * 100) : 0;
                return acc;
            },

            get lapSubKegiatanTotals() {
                return this.calcReportTotals(this.lapSubKegiatanRkas);
            },

            get lapGroupedRkas() {
                const map = new Map();
                this.lapFilteredRkas.forEach(rka => {
                    const key = `${rka.program || ''}|||${rka.kegiatan || ''}|||${rka.sub_kegiatan || ''}`;
                    if (!map.has(key)) {
                        map.set(key, {
                            key,
                            program: rka.program || '-',
                            kegiatan: rka.kegiatan || '-',
                            sub_kegiatan: rka.sub_kegiatan || '-',
                            items: [],
                            totals: null,
                        });
                    }
                    map.get(key).items.push(rka);
                });
                const groups = Array.from(map.values());
                groups.forEach(g => {
                    g.totals = this.calcReportTotals(g.items);
                });
                return groups;
            },

            get lapGrandTotals() {
                return this.calcReportTotals(this.lapFilteredRkas);
            },

            get canPrintLaporan() {
                if (this.lapMode === 'rekening') return Boolean(this.selectedLapRka);
                if (this.lapMode === 'sub_kegiatan') return Boolean(this.lapSubKegiatan && this.lapSubKegiatanRkas.length > 0);
                if (this.lapMode === 'semua') return this.lapFilteredRkas.length > 0;
                return false;
            },

            getSpjDocForTrx(trx) {
                if (!trx || !this.spjDocsByTrx) return null;
                return this.spjDocsByTrx[String(trx.id)] || this.spjDocsByTrx[Number(trx.id)] || null;
            },

            hasSavedSpj(trx) {
                if (this.getSpjDocForTrx(trx)) return true;
                return !!(trx && (trx.has_spj_payload || (trx.spj_payload && typeof trx.spj_payload === 'object' && Object.keys(trx.spj_payload).length > 0)));
            },

            getSpjBadgeMeta(trx) {
                const doc = this.getSpjDocForTrx(trx);
                const st = doc?.status || 'draft';
                if (st === 'valid') {
                    return {
                        label: 'Selesai / Siap Serah',
                        badgeClass: 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                    };
                }
                if (st === 'revisi') {
                    return {
                        label: 'Perlu Perbaikan',
                        badgeClass: 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-300 dark:border-rose-800',
                    };
                }
                if (st === 'menunggu_periksa') {
                    return {
                        label: 'Cek Internal',
                        badgeClass: 'bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-[#FFC000] border-amber-200 dark:border-amber-800',
                    };
                }
                return {
                    label: doc ? 'Draft' : 'SPJ Tersimpan',
                    badgeClass: 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                };
            },

            uniqueTahun(source) {
                return [...new Set(source.map(r => r.tahun_anggaran || '2026').filter(Boolean))].sort().reverse();
            },

            uniqueProgram(source) {
                return [...new Set(source.map(r => r.program).filter(Boolean))];
            },

            uniqueKegiatanByProgram(source, program) {
                return [...new Set(source.filter(r => !program || r.program === program).map(r => r.kegiatan).filter(Boolean))];
            },

            uniqueSubKegiatanByFilter(source, program, kegiatan) {
                return [...new Set(source.filter(r =>
                    (!program || r.program === program) &&
                    (!kegiatan || r.kegiatan === kegiatan)
                ).map(r => r.sub_kegiatan).filter(Boolean))];
            },

            filterRekeningsByHierarchy(source, program, kegiatan, subKegiatan) {
                return source.filter(r =>
                    (!program || r.program === program) &&
                    (!kegiatan || r.kegiatan === kegiatan) &&
                    (!subKegiatan || r.sub_kegiatan === subKegiatan)
                );
            },

            uniqueKegiatan(source) {
                return [...new Set(source.map(r => r.kegiatan).filter(Boolean))];
            },

            uniqueSubKegiatan(source, kegiatan) {
                return [...new Set(source.filter(r => !kegiatan || r.kegiatan === kegiatan).map(r => r.sub_kegiatan).filter(Boolean))];
            },

            filterRekenings(source, kegiatan, subKegiatan) {
                return source.filter(r =>
                    (!kegiatan || r.kegiatan === kegiatan) &&
                    (!subKegiatan || r.sub_kegiatan === subKegiatan)
                );
            },

            rebuildTransaksiIndex() {
                const map = new Map();
                for (const t of (this.transaksis || [])) {
                    const key = Number(t.rka_id);
                    let list = map.get(key);
                    if (!list) {
                        list = [];
                        map.set(key, list);
                    }
                    list.push(t);
                }
                this._trxMap = map;
            },

            getTransaksisForRka(rkaId) {
                if (!(this._trxMap instanceof Map)) {
                    this.rebuildTransaksiIndex();
                }
                return this._trxMap.get(Number(rkaId)) || [];
            },

            getPersenSerapan(rka) {
                const pagu = Number(rka.pagu || 0);
                if (pagu <= 0) return 0;
                const terserap = Math.max(0, pagu - Number(rka.sisa || 0));
                return Math.min(100, (terserap / pagu) * 100);
            },

            getGroupPersenSerapan(grp) {
                if (grp.totalPagu <= 0) return 0;
                return Math.min(100, (grp.totalTerserap / grp.totalPagu) * 100);
            },

            toggleExpand(id) {
                if (this.expandedRkaIds.includes(id)) {
                    this.expandedRkaIds = this.expandedRkaIds.filter(x => x !== id);
                } else {
                    this.expandedRkaIds.push(id);
                }
            },

            isExpanded(id) {
                return this.expandedRkaIds.includes(id);
            },

            resetDashFilters() {
                this.dashFilterTahun = '';
                this.dashFilterPeriode = '';
                this.dashFilterProgram = '';
                this.dashFilterKegiatan = '';
                this.dashFilterSubKegiatan = '';
                this.dashFilterRekening = '';
                this.dashSearch = '';
            },

            resetTrxHierarchy() {
                this.trxProgram = '';
                this.trxKegiatan = '';
                this.trxSubKegiatan = '';
                this.trxRekeningSearch = '';
                this.trxRkaId = '';
                this.trxSelectedItemIdx = '';
                this.trxItemVolume = 1;
                this.trxSshUsages = [];
                this.trxTemplateSpj = '';
            },

            detectSpjTemplateByRka(rka) {
                if (!rka) return '';
                const kode = String(rka.kode || '').trim().toLowerCase();
                const nama = String(rka.nama || '').toLowerCase();
                const sub = String(rka.sub_kegiatan || '').toLowerCase();

                // 1. Cek kode rekening eksak (14 kode rekening belanja RKA)
                if (kode.startsWith('5.1.02.01.001.00052')) {
                    return 'spj';
                }
                if (kode.startsWith('5.1.02.02.001.00003')) {
                    if ((nama.includes('moderator') || nama.includes('pembawa acara')) && !nama.includes('narasumber') && !nama.includes('pembahas')) {
                        return 'spj_moderator';
                    }
                    return 'spj_narasumber';
                }
                if (kode.startsWith('5.1.02.01.001.00026') || kode.startsWith('5.1.02.01.001.00035') || kode.startsWith('5.1.02.01.001.00064')) {
                    return 'spj_barang';
                }
                if (kode.startsWith('5.1.02.02.001.00029') || kode.startsWith('5.1.02.02.001.00015')) {
                    return 'spj_tenaga_ahli';
                }
                if (kode.startsWith('5.1.02.02.001.00026') || kode.startsWith('5.1.02.02.001.00030')) {
                    return 'spj_tenaga_pendukung';
                }
                if (kode.startsWith('5.1.02.02.001.00047') || kode.startsWith('5.1.02.02.001.00055')) {
                    return 'spj_event_publikasi';
                }
                if (kode.startsWith('5.1.02.02.001.00067')) {
                    return 'spj_hki';
                }
                if (kode.startsWith('5.1.02.02.001.00081')) {
                    return 'spj_honor_pbj';
                }
                if (kode.startsWith('5.1.02.05.001.00001')) {
                    return 'spj_hadiah_lomba';
                }

                // 2. Pencocokan kata kunci nama rekening belanja
                if (nama.includes('makanan dan minuman') || nama.includes('konsumsi')) {
                    return 'spj';
                }
                if (nama.includes('bahan cetak') || nama.includes('suvenir') || nama.includes('cendera mata') || nama.includes('pakaian dinas') || nama.includes('pdl')) {
                    return 'spj_barang';
                }
                if (nama.includes('tenaga ahli') || nama.includes('laboratorium')) {
                    return 'spj_tenaga_ahli';
                }
                if (nama.includes('tenaga administrasi') || nama.includes('tenaga kebersihan')) {
                    return 'spj_tenaga_pendukung';
                }
                if (nama.includes('penyelenggaraan acara') || nama.includes('iklan/reklame') || nama.includes('pemotretan') || nama.includes('publikasi')) {
                    return 'spj_event_publikasi';
                }
                if (nama.includes('pengadaan barang/jasa')) {
                    return 'spj_honor_pbj';
                }
                if (nama.includes('hadiah') || nama.includes('perlombaan')) {
                    return 'spj_hadiah_lomba';
                }
                if (nama.includes('narasumber') || nama.includes('pembahas')) {
                    return 'spj_narasumber';
                }
                if (nama.includes('moderator') || nama.includes('pembawa acara')) {
                    return 'spj_moderator';
                }
                if (
                    nama.includes('kekayaan intelektual') || nama.includes('hki') || nama.includes('pendaftaran merek') || nama.includes('hak cipta') || nama.includes('paten')
                    || sub.includes('kekayaan intelektual') || sub.includes('hki') || sub.includes('pendaftaran merek') || sub.includes('hak cipta') || sub.includes('paten')
                ) {
                    return 'spj_hki';
                }

                return '';
            },

            detectSpjTemplateBySshItem(rka, comp) {
                if (!rka || !comp) return '';
                const kode = String(rka.kode || '').trim().toLowerCase();
                const txt = `${comp.kelompok || ''} ${comp.uraian || ''} ${comp.spesifikasi || ''}`.toLowerCase();

                if (kode.startsWith('5.1.02.02.001.00003')) {
                    if ((txt.includes('moderator') || txt.includes('pembawa acara')) && !txt.includes('narasumber profesional')) {
                        return 'spj_moderator';
                    }
                    if (txt.includes('narasumber') || txt.includes('pembahas') || txt.includes('juri') || txt.includes('tim penilai')) {
                        return 'spj_narasumber';
                    }
                }

                if (kode.startsWith('5.1.02.05.001.00001')) {
                    if (txt.includes('trophy') || txt.includes('trofi') || txt.includes('piala') || txt.includes('plakat')) {
                        return 'spj_barang';
                    }
                    if (txt.includes('juara') || txt.includes('hadiah')) {
                        return 'spj_hadiah_lomba';
                    }
                }

                return '';
            },

            getSpjRouteUrl(templateKey, transaksiId, rkaId, spjDocId = null) {
                const routes = {
                    spj: @json(route('template.spj')),
                    spj_narasumber: @json(route('template.spj_narasumber')),
                    spj_moderator: @json(route('template.spj_moderator')),
                    spj_hki: @json(route('template.spj_hki')),
                    spj_barang: @json(route('template.spj_barang')),
                    spj_tenaga_ahli: @json(route('template.spj_tenaga_ahli')),
                    spj_tenaga_pendukung: @json(route('template.spj_tenaga_pendukung')),
                    spj_event_publikasi: @json(route('template.spj_event_publikasi')),
                    spj_honor_pbj: @json(route('template.spj_honor_pbj')),
                    spj_hadiah_lomba: @json(route('template.spj_hadiah_lomba')),
                };
                const base = routes[templateKey] || routes.spj;
                const params = new URLSearchParams();
                if (spjDocId) params.set('spj_id', spjDocId);
                if (transaksiId) params.set('transaksi_id', transaksiId);
                if (rkaId) params.set('rka_id', rkaId);
                const qs = params.toString();
                return qs ? `${base}?${qs}` : base;
            },

            onTrxRkaChanged() {
                this.trxSelectedItemIdx = '';
                this.trxItemVolume = 1;
                this.trxSshUsages = [];
                this.trxTemplateSpj = this.detectSpjTemplateByRka(this.selectedTrxRka);
            },

            clearTrxDraft() {
                this.trxUraian = '';
                this.trxJumlah = '';
                this.trxSelectedItemIdx = '';
                this.trxItemVolume = 1;
                this.trxSshUsages = [];
            },

            resetMasterFilters() {
                this.masterFilterProgram = '';
                this.masterFilterKegiatan = '';
                this.masterFilterSubKegiatan = '';
                this.masterFilterRekening = '';
                this.masterSearch = '';
            },

            quickInputTransaksi(rka) {
                this.trxProgram = rka.program || '';
                this.trxKegiatan = rka.kegiatan || '';
                this.trxSubKegiatan = rka.sub_kegiatan || '';
                this.trxRekeningSearch = '';
                this.trxRkaId = rka.id;
                this.onTrxRkaChanged();
                this.activeTab = 'transaksi';
            },

            quickPrintLaporan(rka) {
                this.lapMode = 'rekening';
                this.lapPeriode = this.dashFilterPeriode || '';
                this.lapTahun = rka.tahun_anggaran || '';
                this.lapProgram = rka.program || '';
                this.lapKegiatan = rka.kegiatan || '';
                this.lapSubKegiatan = rka.sub_kegiatan || '';
                this.lapRkaId = rka.id;
                this.activeTab = 'laporan';
            },

            formatSshLine(comp, vol, harga) {
                const prefixKel = comp.kelompok ? `[${comp.kelompok}] ` : '';
                const labelSpec = comp.spesifikasi ? ` (${comp.spesifikasi})` : '';
                return `${prefixKel}${comp.uraian}${labelSpec} - ${vol} ${comp.satuan || 'unit'} @ ${this.formatRupiah(harga)}`;
            },

            buildSshUsageEntry(comp, idx, vol) {
                const harga = Number(comp.harga_satuan || 0);
                const subtotal = Math.round(harga * vol * 100) / 100;
                return {
                    item_index: Number(idx),
                    kelompok: comp.kelompok || '',
                    uraian: comp.uraian || '',
                    spesifikasi: comp.spesifikasi || '',
                    satuan: comp.satuan || 'unit',
                    volume: vol,
                    harga_satuan: harga,
                    subtotal,
                };
            },

            onSshItemSelectChange() {
                if (!this.selectedTrxRka || this.trxSelectedItemIdx === '') {
                    this.trxItemVolume = '';
                    return;
                }
                const stats = this.getSshVolumeStats(this.selectedTrxRka, Number(this.trxSelectedItemIdx), true);
                this.trxItemVolume = stats.sisaVolume > 0 ? 1 : '';
            },

            applyRkaItemHelper() {
                const comp = this.selectedTrxSshItem;
                const vol = Number(this.trxItemVolume || 0);
                if (!comp || vol <= 0) return;
                const entry = this.buildSshUsageEntry(comp, this.trxSelectedItemIdx, vol);
                this.trxSshUsages = [entry];
                this.trxUraian = this.formatSshLine(comp, vol, entry.harga_satuan);
                this.trxJumlah = entry.subtotal;
                const smartTpl = this.detectSpjTemplateBySshItem(this.selectedTrxRka, comp);
                if (smartTpl) this.trxTemplateSpj = smartTpl;
                this.trxItemVolume = '';
            },

            appendRkaItemHelper() {
                const comp = this.selectedTrxSshItem;
                const vol = Number(this.trxItemVolume || 0);
                if (!comp || vol <= 0) return;
                const entry = this.buildSshUsageEntry(comp, this.trxSelectedItemIdx, vol);
                this.trxSshUsages = [...this.trxSshUsages, entry];
                const line = this.formatSshLine(comp, vol, entry.harga_satuan);
                const existingText = (this.trxUraian || '').trim();
                this.trxUraian = existingText ? `${existingText}\n${line}` : line;
                const currentAmount = Number(this.trxJumlah) || 0;
                this.trxJumlah = Math.round((currentAmount + entry.subtotal) * 100) / 100;
                const smartTpl = this.detectSpjTemplateBySshItem(this.selectedTrxRka, comp);
                if (smartTpl) this.trxTemplateSpj = smartTpl;
                this.trxItemVolume = '';
            },

            removeSshUsage(uIdx) {
                const removed = this.trxSshUsages[uIdx];
                if (!removed) return;
                this.trxSshUsages.splice(uIdx, 1);
                const currentAmount = Number(this.trxJumlah) || 0;
                const nextAmount = Math.max(0, Math.round((currentAmount - Number(removed.subtotal || 0)) * 100) / 100);
                this.trxJumlah = nextAmount > 0 ? nextAmount : '';
                if (this.trxSshUsages.length > 0) {
                    this.trxUraian = this.trxSshUsages
                        .map(u => this.formatSshLine(u, u.volume, u.harga_satuan))
                        .join('\n');
                }
            },

            useFullRemainingBalance() {
                if (!this.selectedTrxRka) return;
                this.trxJumlah = Math.max(0, Number(this.selectedTrxRka.sisa || 0));
            },

            syncRkaUpdate(updatedRka, updatedRkaTransaksis) {
                if (updatedRka) {
                    const idx = this.rkas.findIndex(r => Number(r.id) === Number(updatedRka.id));
                    if (idx !== -1) {
                        this.rkas.splice(idx, 1, updatedRka);
                    }
                    if (Array.isArray(updatedRkaTransaksis)) {
                        const otherTrx = this.transaksis.filter(t => Number(t.rka_id) !== Number(updatedRka.id));
                        this.transaksis = [...otherTrx, ...updatedRkaTransaksis];
                        this.rebuildTransaksiIndex();
                    }
                }
            },

            async submitTransaksi(keepContext = true, openSpjAfter = false) {
                if (!this.trxRkaId) {
                    this.notify('Pilih rekening RKA terlebih dahulu.', 'error');
                    return;
                }
                const rka = this.selectedTrxRka;
                if (rka && Number(this.trxJumlah) > Number(rka.sisa)) {
                    this.notify('Saldo tidak mencukupi! Sisa saldo: ' + this.formatRupiah(rka.sisa), 'error');
                    return;
                }

                const targetRkaId = Number(this.trxRkaId);
                const chosenTemplate = this.trxTemplateSpj || '';

                this.trxSubmitting = true;
                try {
                    const res = await fetch("{{ route('kartukendali.store') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            rka_id: targetRkaId,
                            kode: rka ? rka.kode : '',
                            tanggal: this.trxTanggal,
                            uraian: this.trxUraian,
                            ssh_usage: this.trxSshUsages.length > 0 ? this.trxSshUsages : null,
                            template_spj: chosenTemplate || null,
                            jumlah: Number(this.trxJumlah),
                        }),
                    });

                    const json = await res.json();
                    if (res.ok) {
                        this.syncRkaUpdate(json.rka, json.rka_transaksis);
                        this.trxUraian = '';
                        this.trxJumlah = '';
                        this.trxSelectedItemIdx = '';
                        this.trxItemVolume = 1;
                        this.trxSshUsages = [];
                        if (json.rka && !this.expandedRkaIds.includes(json.rka.id)) {
                            this.expandedRkaIds.push(json.rka.id);
                        }
                        if (openSpjAfter && json.data?.id) {
                            const redirectTpl = chosenTemplate || this.detectSpjTemplateByRka(rka) || 'spj';
                            window.location.href = this.getSpjRouteUrl(redirectTpl, json.data.id, targetRkaId);
                            return;
                        }
                        if (keepContext) {
                            this.notify('Transaksi berhasil disimpan. Silakan lanjutkan input transaksi berikutnya.');
                        } else {
                            this.notify('Transaksi berhasil disimpan.');
                            this.activeTab = 'dashboard';
                        }
                    } else {
                        this.notify(json.message || 'Gagal menyimpan transaksi.', 'error');
                    }
                } catch (err) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                } finally {
                    this.trxSubmitting = false;
                }
            },

            openEditModal(trx) {
                this.editForm = {
                    id: trx.id,
                    rka_id: trx.rka_id,
                    tanggal: trx.tanggal,
                    uraian: trx.uraian,
                    template_spj: trx.template_spj || '',
                    jumlah: Number(trx.jumlah),
                };
                this.editModalOpen = true;
            },

            async submitEditTransaksi(confirmRevisiSpj = false) {
                this.editSaving = true;
                try {
                    const res = await fetch(`/kartu-kendali/${this.editForm.id}`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            tanggal: this.editForm.tanggal,
                            uraian: this.editForm.uraian,
                            template_spj: this.editForm.template_spj || null,
                            jumlah: Number(this.editForm.jumlah),
                            confirm_revisi_spj: Boolean(confirmRevisiSpj),
                        }),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.status === 409 && json.requires_confirmation) {
                        this.editSaving = false;
                        if (confirm(json.message || 'Transaksi memiliki SPJ berstatus Selesai / Siap Serah. Ubah nominal dan set SPJ menjadi Perlu Perbaikan?')) {
                            return await this.submitEditTransaksi(true);
                        }
                        return;
                    }
                    if (res.ok) {
                        this.syncRkaUpdate(json.rka, json.rka_transaksis);
                        if (json.spj_document) {
                            this.spjDocsByTrx = {
                                ...this.spjDocsByTrx,
                                [String(this.editForm.id)]: json.spj_document,
                            };
                        }
                        this.editModalOpen = false;
                        this.notify(
                            json.spj_auto_revisi
                                ? 'Transaksi diperbarui & status SPJ terkait otomatis berubah menjadi Perlu Perbaikan.'
                                : 'Transaksi berhasil diperbarui.'
                        );
                    } else {
                        this.notify(json.message || 'Gagal memperbarui transaksi.', 'error');
                    }
                } catch (err) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                } finally {
                    this.editSaving = false;
                }
            },

            async deleteTransaksi(trx, confirmDeleteValidSpj = false) {
                if (!confirmDeleteValidSpj && !confirm('Hapus transaksi ini? Sisa saldo RKA akan otomatis dihitung ulang.')) return;
                try {
                    const delUrl = confirmDeleteValidSpj
                        ? `/kartu-kendali/${trx.id}?confirm_delete_valid_spj=1`
                        : `/kartu-kendali/${trx.id}`;
                    const res = await fetch(delUrl, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            confirm_delete_valid_spj: Boolean(confirmDeleteValidSpj),
                        }),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.status === 409 && json.requires_confirmation) {
                        if (confirm(json.message || 'Transaksi memiliki SPJ berstatus Selesai / Siap Serah. Yakin hapus?')) {
                            return await this.deleteTransaksi(trx, true);
                        }
                        return;
                    }
                    if (res.ok) {
                        const updatedDocs = { ...this.spjDocsByTrx };
                        delete updatedDocs[String(trx.id)];
                        delete updatedDocs[Number(trx.id)];
                        this.spjDocsByTrx = updatedDocs;
                        this.syncRkaUpdate(json.rka, json.rka_transaksis);
                        this.notify(json.message || 'Transaksi berhasil dihapus.');
                    } else {
                        this.notify(json.message || 'Gagal menghapus transaksi.', 'error');
                    }
                } catch (err) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                }
            },

            handlePdfDrop(event) {
                this.isDragging = false;
                const files = event.dataTransfer?.files;
                if (files && files.length > 0) {
                    this.uploadPdfPreview(files);
                }
            },

            handlePdfSelect(event) {
                const files = event.target?.files;
                if (files && files.length > 0) {
                    this.uploadPdfPreview(files);
                }
                event.target.value = '';
            },

            async uploadPdfPreview(fileList) {
                const formData = new FormData();
                let count = 0;
                for (const file of fileList) {
                    if (file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf')) {
                        formData.append('files[]', file);
                        count++;
                    }
                }

                if (count === 0) {
                    this.notify('Harap pilih file berekstensi .pdf.', 'error');
                    return;
                }

                this.pdfParsing = true;
                this.pdfImportError = '';
                try {
                    const res = await fetch("{{ route('kartukendali.rka.preview') }}", {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: formData,
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok) {
                        this.pdfPreviewDocs = json.documents || [];
                        this.pdfPreviewRecords = (json.records || []).map(r => ({ ...r, selected: true }));
                        this.notify(`Berhasil mengekstrak ${this.pdfPreviewRecords.length} rekening dari ${this.pdfPreviewDocs.length} file PDF.`);
                    } else {
                        this.notify(json.message || 'Gagal membaca file PDF SIPD.', 'error');
                    }
                } catch (err) {
                    this.notify('Terjadi kesalahan saat mengunggah PDF.', 'error');
                } finally {
                    this.pdfParsing = false;
                }
            },

            syncDocMetadata(doc, field) {
                if (!doc || !doc.file_name) return;
                const val = doc[field] ?? '';
                this.pdfPreviewRecords.forEach(rec => {
                    if (rec.source_file === doc.file_name) {
                        rec[field] = val;
                    }
                });
                this.pdfImportError = '';
            },

            isPreviewRecordIncomplete(rec) {
                if (!rec) return true;
                return ['program', 'kegiatan', 'sub_kegiatan', 'kode', 'nama']
                    .some(field => !String(rec[field] ?? '').trim());
            },

            toggleAllPreview(checked) {
                this.pdfPreviewRecords.forEach(r => { r.selected = checked; });
            },

            clearPdfPreview() {
                this.pdfPreviewDocs = [];
                this.pdfPreviewRecords = [];
                this.pdfImportError = '';
            },

            async commitPdfImport() {
                this.pdfImportError = '';
                const selectedRows = [];
                this.pdfPreviewRecords.forEach((rec, idx) => {
                    if (rec.selected) {
                        selectedRows.push({ rec, rowNumber: idx + 1 });
                    }
                });
                if (selectedRows.length === 0) return;

                const requiredFields = [
                    { key: 'program', label: 'Nama Program' },
                    { key: 'kegiatan', label: 'Nama Kegiatan' },
                    { key: 'sub_kegiatan', label: 'Nama Sub Kegiatan' },
                    { key: 'kode', label: 'Kode Rekening' },
                    { key: 'nama', label: 'Nama Rekening' },
                ];

                const validationIssues = [];
                for (const { rec, rowNumber } of selectedRows) {
                    const missingLabels = requiredFields
                        .filter(f => !String(rec[f.key] ?? '').trim())
                        .map(f => f.label);

                    if (missingLabels.length > 0) {
                        validationIssues.push(`Baris ${rowNumber}: ${missingLabels.join(', ')} wajib diisi.`);
                    }
                }

                if (validationIssues.length > 0) {
                    const detailMsg = validationIssues.slice(0, 6).join('\n')
                        + (validationIssues.length > 6 ? `\n...dan ${validationIssues.length - 6} baris lainnya.` : '');
                    this.pdfImportError = detailMsg;
                    this.notify(validationIssues.join(' | '), 'error');
                    return;
                }

                const selectedRecords = selectedRows.map(item => item.rec);

                this.pdfImporting = true;
                try {
                    const res = await fetch("{{ route('kartukendali.rka.import') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ records: selectedRecords }),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok) {
                        if (Array.isArray(json.rkas)) {
                            this.rkas = json.rkas;
                        }
                        this.clearPdfPreview();
                        this.notify(json.message || 'Data RKA berhasil diimpor ke database.');
                    } else {
                        let errorMsg = json.message || 'Gagal menyimpan hasil impor RKA.';
                        if (res.status === 422 && json.errors && typeof json.errors === 'object') {
                            const detailErrors = [...new Set(
                                Object.values(json.errors).flat().filter(Boolean)
                            )];
                            if (detailErrors.length > 0) {
                                errorMsg = detailErrors.join('\n');
                            }
                        }
                        this.pdfImportError = errorMsg;
                        this.notify(errorMsg.replace(/\n/g, ' | '), 'error');
                    }
                } catch (err) {
                    this.pdfImportError = 'Terjadi kesalahan jaringan saat menyimpan.';
                    this.notify('Terjadi kesalahan jaringan saat menyimpan.', 'error');
                } finally {
                    this.pdfImporting = false;
                }
            },

            async submitManualRka() {
                this.manualRkaSaving = true;
                try {
                    const res = await fetch("{{ route('kartukendali.rka.store') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify(this.manualRkaForm),
                    });
                    const json = await res.json();
                    if (res.ok) {
                        if (json.data) {
                            this.rkas.push(json.data);
                        }
                        this.manualRkaModalOpen = false;
                        this.manualRkaForm.kode = '';
                        this.manualRkaForm.nama = '';
                        this.manualRkaForm.pagu = 0;
                        this.notify(json.message || 'RKA manual berhasil ditambahkan.');
                    } else {
                        this.notify(json.message || 'Gagal menambah RKA manual.', 'error');
                    }
                } catch (err) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                } finally {
                    this.manualRkaSaving = false;
                }
            },

            openEditRkaModal(rka) {
                const totalRealisasi = Math.max(0, Number(rka.pagu || 0) - Number(rka.sisa || 0));
                this.editRkaForm = {
                    id: rka.id,
                    tahun_anggaran: rka.tahun_anggaran || '2026',
                    sumber_dana: rka.sumber_dana || '',
                    program: rka.program || '',
                    kegiatan: rka.kegiatan || '',
                    sub_kegiatan: rka.sub_kegiatan || '',
                    kode: rka.kode || '',
                    nama: rka.nama || '',
                    pagu: Number(rka.pagu || 0),
                    totalRealisasi,
                };
                this.editRkaModalOpen = true;
            },

            async submitEditRka() {
                if (Number(this.editRkaForm.pagu) < Number(this.editRkaForm.totalRealisasi)) {
                    this.notify('Pagu baru tidak boleh lebih kecil dari total realisasi yang sudah ada.', 'error');
                    return;
                }

                this.editRkaSaving = true;
                try {
                    const res = await fetch(`/kartu-kendali/rka/${this.editRkaForm.id}`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            tahun_anggaran: this.editRkaForm.tahun_anggaran,
                            sumber_dana: this.editRkaForm.sumber_dana,
                            program: this.editRkaForm.program,
                            kegiatan: this.editRkaForm.kegiatan,
                            sub_kegiatan: this.editRkaForm.sub_kegiatan,
                            kode: this.editRkaForm.kode,
                            nama: this.editRkaForm.nama,
                            pagu: Number(this.editRkaForm.pagu),
                        }),
                    });
                    const json = await res.json();
                    if (res.ok) {
                        this.syncRkaUpdate(json.data, json.rka_transaksis);
                        this.editRkaModalOpen = false;
                        this.notify(json.message || 'Data RKA berhasil diperbarui.');
                    } else {
                        this.notify(json.message || 'Gagal memperbarui data RKA.', 'error');
                    }
                } catch (err) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                } finally {
                    this.editRkaSaving = false;
                }
            },

            async deleteRka(rka) {
                const trxCount = this.getTransaksisForRka(rka.id).length;
                const confirmMsg = trxCount > 0
                    ? `PERINGATAN: Rekening ${rka.kode} - ${rka.nama} memiliki ${trxCount} transaksi realisasi.\n\nMenghapus RKA ini akan ikut menghapus seluruh ${trxCount} transaksi tersebut secara permanen. Lanjutkan?`
                    : `Hapus rekening ${rka.kode} - ${rka.nama}?`;

                if (!confirm(confirmMsg)) return;

                try {
                    const res = await fetch(`/kartu-kendali/rka/${rka.id}?force=${trxCount > 0 ? 1 : 0}`, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                    });
                    const json = await res.json();
                    if (res.ok) {
                        this.rkas = this.rkas.filter(x => Number(x.id) !== Number(rka.id));
                        this.transaksis = this.transaksis.filter(t => Number(t.rka_id) !== Number(rka.id));
                        this.rebuildTransaksiIndex();
                        this.expandedRkaIds = this.expandedRkaIds.filter(id => Number(id) !== Number(rka.id));
                        this.selectedMasterRkaIds = this.selectedMasterRkaIds.filter(id => Number(id) !== Number(rka.id));
                        this.notify(json.message || 'RKA berhasil dihapus.');
                    } else {
                        this.notify(json.message || 'Gagal menghapus RKA.', 'error');
                    }
                } catch (err) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                }
            },

            async deleteSelectedRka() {
                const ids = [...this.selectedMasterRkaIds];
                if (ids.length === 0) return;

                const relatedTrxCount = this.transaksis.filter(t => ids.includes(Number(t.rka_id))).length;
                const confirmMsg = relatedTrxCount > 0
                    ? `PERINGATAN: Anda akan menghapus ${ids.length} rekening RKA terpilih beserta ${relatedTrxCount} transaksi realisasi terkait secara permanen.\n\nTindakan ini tidak dapat dibatalkan. Lanjutkan?`
                    : `Hapus ${ids.length} rekening RKA terpilih dari Master RKA?`;

                if (!confirm(confirmMsg)) return;

                this.deletingSelectedRka = true;
                try {
                    const res = await fetch("{{ route('kartukendali.rka.destroySelected') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            ids,
                            force: relatedTrxCount > 0,
                        }),
                    });
                    const json = await res.json();
                    if (res.ok) {
                        const deletedSet = new Set((json.deleted_ids || ids).map(Number));
                        this.rkas = this.rkas.filter(r => !deletedSet.has(Number(r.id)));
                        this.transaksis = this.transaksis.filter(t => !deletedSet.has(Number(t.rka_id)));
                        this.rebuildTransaksiIndex();
                        this.expandedRkaIds = this.expandedRkaIds.filter(id => !deletedSet.has(Number(id)));
                        this.selectedMasterRkaIds = [];
                        this.notify(json.message || 'Data RKA terpilih berhasil dihapus.');
                    } else {
                        this.notify(json.message || 'Gagal menghapus RKA terpilih.', 'error');
                    }
                } catch (err) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                } finally {
                    this.deletingSelectedRka = false;
                }
            },

            async deleteAllRka() {
                const totalRka = this.rkas.length;
                const totalTrx = this.transaksis.length;
                if (totalRka === 0) return;

                const confirmMsg = `PERINGATAN KERAS: Anda akan menghapus SEMUA (${totalRka}) rekening RKA beserta seluruh (${totalTrx}) transaksi realisasi di database secara permanen.\n\nTindakan ini tidak dapat dibatalkan. Lanjutkan?`;
                if (!confirm(confirmMsg)) return;

                this.deletingAllRka = true;
                try {
                    const res = await fetch('/kartu-kendali/rka/destroy-all', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                    });
                    const json = await res.json();
                    if (res.ok) {
                        this.rkas = [];
                        this.transaksis = [];
                        this.rebuildTransaksiIndex();
                        this.expandedRkaIds = [];
                        this.selectedMasterRkaIds = [];
                        this.resetMasterFilters();
                        this.resetDashFilters();
                        this.notify(json.message || 'Semua RKA berhasil dihapus.');
                    } else {
                        this.notify(json.message || 'Gagal menghapus semua RKA.', 'error');
                    }
                } catch (err) {
                    this.notify('Terjadi kesalahan jaringan.', 'error');
                } finally {
                    this.deletingAllRka = false;
                }
            },
        };
    };
</script>
</x-app-layout>