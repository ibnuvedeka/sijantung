<x-app-layout>
    <style>
        @media print {
            ::-webkit-scrollbar { display: none !important; }
            * { scrollbar-width: none !important; }
            body * { visibility: hidden; }
            #print-area, #print-area * { visibility: visible; }
            #print-area {
                position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 0; box-shadow: none;
                display: block !important;
            }
            .no-print { display: none !important; }
            @page { size: A4 portrait; margin: 10mm 12mm; }
            body {
                margin: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .a4-container {
                box-shadow: none !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 210mm !important;
                min-height: auto !important;
                height: auto !important;
                padding: 0 !important;
            }
            .page-break {
                page-break-before: always;
                break-before: page;
            }
        }

        .a4-container {
            width: 210mm;
            min-height: 297mm;
            background: white;
            padding: 12mm 14mm;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            margin: 0 auto;
            color: black;
            font-family: 'Arial', sans-serif;
            font-size: 11pt;
            line-height: 1.4;
        }
    </style>

    @php
        $rkaList = ($rkas ?? \App\Models\Rka::orderBy('tahun_anggaran', 'desc')->orderBy('kegiatan')->orderBy('sub_kegiatan')->orderBy('kode')->get())->values();
        $transaksiList = ($transaksis ?? \App\Models\TransaksiKartuKendali::with('rka')->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->get())->values();
        $userList = ($users ?? \App\Models\User::orderBy('name')->get(['id', 'name', 'username', 'role']))->values();
        $presets = $pejabatPresets ?? [
            'pa' => ['nama' => 'Dr. H. MEIDY HARRIS PRAYOGA, S.E., M.E., CGRE.', 'pangkat' => 'Pembina Tingkat I / IV/b', 'nip' => '198405222008031001'],
            'pptk' => ['nama' => 'SITI NUR AZIZAH, S.Kom.', 'pangkat' => '', 'nip' => '198501122009042004'],
            'bendahara' => ['nama' => 'MUHAMMAD SYAHDANI, S.Ak.', 'pangkat' => '', 'nip' => '197509012009011006'],
        ];
        $defaultPresetRka = [
            'id' => 'preset_moderator',
            'program' => '5.01.01 PENUNJANG URUSAN PEMERINTAHAN DAERAH KABUPATEN/KOTA',
            'kegiatan' => '5.01.01.2.06 Administrasi Umum Perangkat Daerah',
            'sub_kegiatan' => '5.01.01.2.06.0009 Penyelenggaraan Rapat Koordinasi dan Konsultasi SKPD',
            'nama' => 'Honorarium Narasumber atau Pembahas, Moderator, Pembawa Acara, dan Panitia',
            'kode' => '5.1.02.02.001.00003',
            'rincian_items' => [],
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3 no-print">
            <h2 class="text-base sm:text-lg font-bold text-[#001F5B] dark:text-[#FFC000]">
                Template SPJ Honorarium Moderator / Pembawa Acara
            </h2>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('template_keuangan.index') }}" wire:navigate
                   class="px-3.5 py-2 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">
                    &larr; Daftar Template
                </a>
                <button type="button" id="btn-cetak" onclick="window.__activeSpjCetak && window.__activeSpjCetak()"
                        class="bg-[#001F5B] hover:bg-[#001744] text-white dark:bg-[#FFC000] dark:hover:bg-[#e6ad00] dark:text-[#001F5B] px-4 py-2 rounded-lg shadow-xs text-sm font-semibold flex items-center gap-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak / Simpan PDF</span>
                </button>
            </div>
        </div>
    </x-slot>

    <script>
        window.spjModeratorApp = function () {
            const rawRkas = @json($rkaList);
            const rawTransaksis = @json($transaksiList);
            const rawUsers = @json($userList);
            const presets = @json($presets);
            const fallbackPreset = @json($defaultPresetRka);
            const initialTrxId = @json($selectedTransaksi?->id);
            const initialRkaId = @json($selectedRka?->id);

            const allRkas = rawRkas.length > 0 ? rawRkas : [fallbackPreset];

            function terbilang(angka) {
                const n = Math.floor(Math.abs(Number(angka) || 0));
                const bil = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
                if (n === 0) return '';
                if (n < 12) return ' ' + bil[n];
                if (n < 20) return terbilang(n - 10) + ' Belas';
                if (n < 100) return terbilang(Math.floor(n / 10)) + ' Puluh' + terbilang(n % 10);
                if (n < 200) return ' Seratus' + terbilang(n - 100);
                if (n < 1000) return terbilang(Math.floor(n / 100)) + ' Ratus' + terbilang(n % 100);
                if (n < 2000) return ' Seribu' + terbilang(n - 1000);
                if (n < 1000000) return terbilang(Math.floor(n / 1000)) + ' Ribu' + terbilang(n % 1000);
                if (n < 1000000000) return terbilang(Math.floor(n / 1000000)) + ' Juta' + terbilang(n % 1000000);
                if (n < 1000000000000) return terbilang(Math.floor(n / 1000000000)) + ' Milyar' + terbilang(n % 1000000000);
                return terbilang(Math.floor(n / 1000000000000)) + ' Trilyun' + terbilang(n % 1000000000000);
            }

            return {
                rkas: allRkas,
                transaksis: rawTransaksis,
                users: rawUsers,
                presets,

                onlyRelevantTrx: false,
                selectedTransaksiId: initialTrxId ? String(initialTrxId) : '',

                selectedKegiatan: '',
                selectedSubKegiatan: '',
                selectedRkaId: '',

                program: fallbackPreset.program,
                rekBelanja: fallbackPreset.nama,
                kodeRekening: fallbackPreset.kode,

                namaAcara: 'Rapat Koordinasi dan Sosialisasi Program Prioritas Bappelitbang Kabupaten Tapin Tahun {{ date("Y") }}',
                tglAcara: new Date().toISOString().split('T')[0],
                tempatAcara: 'Aula Bappelitbang Kabupaten Tapin, Rantau',
                noSuratTugas: '800.1.11.1/ 152 /ST/{{ date("Y") }}',
                tglSuratTugas: new Date().toISOString().split('T')[0],
                tglKuitansi: new Date().toISOString().split('T')[0],
                defaultTarifPph: 5,
                keperluan: 'Pembayaran Honorarium Moderator / Pembawa Acara Kegiatan Rapat Koordinasi dan Sosialisasi pada Bappelitbang Kabupaten Tapin sesuai Daftar Tanda Terima terlampir',

                penerimas: [
                    {
                        peran: 'Moderator',
                        nama: 'Rina Kusuma, S.Sos., M.A.',
                        instansi: 'Bappelitbang Kabupaten Tapin',
                        nipNik: '198807122014032002',
                        bank: 'Bank Kalsel',
                        noRek: '0060328011223',
                        volume: 1,
                        honorSatuan: 700000,
                        tarifPph: 5,
                    },
                ],

                signers: {
                    pptkPreset: 'preset',
                    pptkNama: presets.pptk.nama,
                    pptkNip: presets.pptk.nip,
                    paPreset: 'preset',
                    paNama: presets.pa.nama,
                    paPangkat: presets.pa.pangkat,
                    paNip: presets.pa.nip,
                    bendaharaPreset: 'preset',
                    bendaharaNama: presets.bendahara.nama,
                    bendaharaNip: presets.bendahara.nip,
                },

                printing: false,

                init() {
                    window.__activeSpjCetak = () => this.simpanDanCetak();

                    if (initialTrxId) {
                        const trx = this.transaksis.find(t => Number(t.id) === Number(initialTrxId));
                        if (trx) {
                            this.applyTransaksi(trx);
                            return;
                        }
                    }

                    if (initialRkaId) {
                        const rka = this.rkas.find(r => Number(r.id) === Number(initialRkaId));
                        if (rka) {
                            this.selectRkaRecord(rka);
                            return;
                        }
                    }

                    const preferred = this.rkas.find(r =>
                        String(r.nama || '').toLowerCase().includes('moderator')
                        || String(r.nama || '').toLowerCase().includes('pembawa acara')
                        || String(r.kode || '').startsWith('5.1.02.02.001.00003')
                    ) || this.rkas[0];
                    if (preferred) {
                        this.selectRkaRecord(preferred);
                    }
                },

                get filteredTransaksis() {
                    if (!this.onlyRelevantTrx) return this.transaksis;
                    return this.transaksis.filter(t => {
                        if (t.template_spj === 'spj_moderator') return true;
                        const k = String(t.kode || t.rka?.kode || '').toLowerCase();
                        const n = String(t.rka?.nama || t.uraian || '').toLowerCase();
                        return n.includes('moderator') || n.includes('pembawa acara') || k.startsWith('5.1.02.02.001.00003');
                    });
                },

                get kegiatanOptions() {
                    return [...new Set(this.rkas.map(r => r.kegiatan).filter(Boolean))];
                },

                get subKegiatanOptions() {
                    return [...new Set(this.rkas.filter(r => !this.selectedKegiatan || r.kegiatan === this.selectedKegiatan).map(r => r.sub_kegiatan).filter(Boolean))];
                },

                get rekeningOptions() {
                    return this.rkas.filter(r =>
                        (!this.selectedKegiatan || r.kegiatan === this.selectedKegiatan)
                        && (!this.selectedSubKegiatan || r.sub_kegiatan === this.selectedSubKegiatan)
                    );
                },

                selectRkaRecord(rka) {
                    if (!rka) return;
                    this.selectedKegiatan = rka.kegiatan || '';
                    this.selectedSubKegiatan = rka.sub_kegiatan || '';
                    this.selectedRkaId = String(rka.id);
                    this.program = rka.program || fallbackPreset.program;
                    this.rekBelanja = rka.nama || fallbackPreset.nama;
                    this.kodeRekening = rka.kode || fallbackPreset.kode;
                },

                onKegiatanChange() {
                    const subs = this.subKegiatanOptions;
                    this.selectedSubKegiatan = subs[0] || '';
                    const reks = this.rekeningOptions;
                    if (reks[0]) this.selectRkaRecord(reks[0]);
                },

                onSubKegiatanChange() {
                    const reks = this.rekeningOptions;
                    if (reks[0]) this.selectRkaRecord(reks[0]);
                },

                onRekeningChange() {
                    const rka = this.rkas.find(r => String(r.id) === String(this.selectedRkaId));
                    if (rka) {
                        this.program = rka.program || this.program;
                        this.rekBelanja = rka.nama || this.rekBelanja;
                        this.kodeRekening = rka.kode || this.kodeRekening;
                    }
                },

                onTransaksiSelectChange() {
                    if (!this.selectedTransaksiId) return;
                    const trx = this.transaksis.find(t => Number(t.id) === Number(this.selectedTransaksiId));
                    if (trx) this.applyTransaksi(trx);
                },

                applyTransaksi(trx) {
                    const matchedRka = this.rkas.find(r => Number(r.id) === Number(trx.rka_id)) || trx.rka;
                    if (matchedRka) this.selectRkaRecord(matchedRka);
                    if (trx.tanggal) {
                        this.tglKuitansi = trx.tanggal;
                        this.tglAcara = trx.tanggal;
                    }
                    if (trx.uraian) {
                        this.keperluan = trx.uraian;
                        this.namaAcara = trx.uraian.split('\n')[0];
                    }
                    const nominal = Math.round(Number(trx.jumlah) || 0);
                    if (nominal > 0) {
                        const base = this.penerimas[0] || {
                            peran: 'Moderator',
                            nama: 'Nama Moderator',
                            instansi: '-',
                            nipNik: '-',
                            bank: 'Bank Kalsel',
                            noRek: '-',
                            tarifPph: this.defaultTarifPph,
                        };
                        const hrg = Number(base.honorSatuan) || 0;
                        if (hrg > 0 && nominal % hrg === 0) {
                            this.penerimas = [{ ...base, volume: Math.max(1, Math.round(nominal / hrg)), honorSatuan: hrg }];
                        } else {
                            this.penerimas = [{ ...base, volume: 1, honorSatuan: nominal }];
                        }
                    }
                },

                onDefaultTarifChange() {
                    const tarif = Number(this.defaultTarifPph) || 0;
                    this.penerimas.forEach(p => { p.tarifPph = tarif; });
                },

                addPenerima() {
                    this.penerimas.push({
                        peran: 'Pembawa Acara (MC)',
                        nama: '',
                        instansi: '',
                        nipNik: '',
                        bank: 'Bank Kalsel',
                        noRek: '',
                        volume: 1,
                        honorSatuan: 400000,
                        tarifPph: Number(this.defaultTarifPph) || 5,
                    });
                },

                removePenerima(idx) {
                    if (this.penerimas.length <= 1) {
                        alert('Minimal harus ada 1 penerima honorarium.');
                        return;
                    }
                    this.penerimas.splice(idx, 1);
                },

                calcBruto(row) {
                    return Math.round((Number(row.volume) || 0) * (Number(row.honorSatuan) || 0));
                },

                calcPajak(row) {
                    return Math.round(this.calcBruto(row) * ((Number(row.tarifPph) || 0) / 100));
                },

                calcBersih(row) {
                    return Math.max(0, this.calcBruto(row) - this.calcPajak(row));
                },

                get totalBruto() {
                    return this.penerimas.reduce((sum, r) => sum + this.calcBruto(r), 0);
                },

                get totalPajak() {
                    return this.penerimas.reduce((sum, r) => sum + this.calcPajak(r), 0);
                },

                get totalBersih() {
                    return this.penerimas.reduce((sum, r) => sum + this.calcBersih(r), 0);
                },

                get totalBrutoTerbilang() {
                    return this.totalBruto > 0 ? (terbilang(this.totalBruto).trim() + ' Rupiah') : '-';
                },

                get bkuSubKegCode() {
                    const txt = String(this.selectedSubKegiatan || '').trim();
                    if (!txt) return '06.0009';
                    const parts = txt.split(' ')[0].split('.');
                    return parts.length >= 2 ? parts.slice(-2).join('.') : (parts[0] || '06.0009');
                },

                onSignerPresetChange(role) {
                    const key = this.signers[role + 'Preset'];
                    if (key === '__manual__') return;
                    if (key === 'preset') {
                        const p = this.presets[role] || {};
                        this.signers[role + 'Nama'] = p.nama || '';
                        this.signers[role + 'Nip'] = p.nip || '';
                        if (role === 'pa') this.signers.paPangkat = p.pangkat || '';
                        return;
                    }
                    if (key.startsWith('user:')) {
                        const uid = Number(key.replace('user:', ''));
                        const u = this.users.find(x => Number(x.id) === uid);
                        if (u) {
                            this.signers[role + 'Nama'] = u.name;
                            this.signers[role + 'Nip'] = '..............................';
                            if (role === 'pa') this.signers.paPangkat = '';
                        }
                    }
                },

                formatNip(val) {
                    const clean = String(val || '-').trim();
                    return clean.toUpperCase().startsWith('NIP') ? clean : ('NIP ' + clean);
                },

                formatRupiah(angka) {
                    return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(Number(angka) || 0);
                },

                formatTanggal(dateStr) {
                    if (!dateStr) return '..........................';
                    const bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                    const parts = String(dateStr).split('-');
                    if (parts.length === 3) {
                        const y = parseInt(parts[0], 10);
                        const m = parseInt(parts[1], 10) - 1;
                        const d = parseInt(parts[2], 10);
                        if (!isNaN(y) && !isNaN(m) && !isNaN(d) && bulan[m]) {
                            return `${d} ${bulan[m]} ${y}`;
                        }
                    }
                    return dateStr;
                },

                async simpanDanCetak() {
                    if (!this.noSuratTugas || !this.tglKuitansi) {
                        alert('Mohon isi Nomor Surat Tugas / Penunjukan dan Tanggal Kuitansi sebelum mencetak!');
                        return;
                    }
                    this.printing = true;
                    document.title = 'SPJ Honorarium Moderator - ' + this.noSuratTugas;

                    const resetScroll = () => {
                        const printArea = document.getElementById('print-area');
                        if (printArea) printArea.scrollLeft = 0;
                        window.scrollTo(0, 0);
                    };

                    try {
                        const response = await fetch("{{ route('surat.store') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({
                                nomor_surat: this.noSuratTugas,
                                perihal: 'SPJ Honorarium Moderator/MC: ' + String(this.namaAcara || this.keperluan || '').substring(0, 80),
                                tanggal_surat: this.tglKuitansi,
                                pengirim: this.signers.bendaharaNama || 'Bendahara Pengeluaran',
                                status: 'Keluar',
                            }),
                        });

                        if (!response.ok) {
                            alert('Data surat tidak tersimpan (kemungkinan Nomor Surat sudah tercatat), melanjutkan proses cetak.');
                        }
                    } catch (e) {
                        alert('Terjadi kesalahan jaringan saat mencatat surat, melanjutkan proses cetak.');
                    } finally {
                        this.printing = false;
                        resetScroll();
                        setTimeout(() => window.print(), 100);
                    }
                },
            };
        };
    </script>

    <div x-data="spjModeratorApp()" x-init="init()"
         class="py-4 flex flex-col lg:flex-row gap-6 items-start max-w-full px-2 sm:px-4 lg:px-6">

        <!-- PANEL KIRI: FORM INPUT TERSTRUKTUR -->
        <div class="w-full lg:w-[40%] xl:w-[38%] bg-white dark:bg-[#0f172a] rounded-xl shadow-xs p-5 overflow-y-auto no-print border border-slate-200 dark:border-slate-800 space-y-5" style="max-height: 85vh;">

            <!-- 1. Ambil dari Transaksi Kartu Kendali -->
            <div class="p-4 rounded-xl bg-blue-50/60 dark:bg-slate-900/70 border border-blue-200/80 dark:border-[#FFC000]/30 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">
                        Ambil dari Transaksi Kartu Kendali (Opsional)
                    </h4>
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" x-model="onlyRelevantTrx" class="rounded border-slate-300 text-[#001F5B] focus:ring-0">
                        <span>Khusus SPJ ini</span>
                    </label>
                </div>
                <select x-model="selectedTransaksiId" @change="onTransaksiSelectChange()"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    <option value="">-- Pilih Transaksi Kartu Kendali --</option>
                    <template x-for="trx in filteredTransaksis" :key="trx.id">
                        <option :value="String(trx.id)"
                                x-text="`[${trx.tanggal}] ${trx.kode || (trx.rka ? trx.rka.kode : '')} - ${(trx.uraian || '').slice(0, 48)} (Rp ${formatRupiah(trx.jumlah)})`"></option>
                    </template>
                </select>
            </div>

            <!-- 2. Cascading Anggaran RKA -->
            <div class="space-y-3">
                <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Anggaran &amp; Rekening (RKA)</h4>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Kegiatan</label>
                    <select x-model="selectedKegiatan" @change="onKegiatanChange()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3 pr-10">
                        <template x-for="k in kegiatanOptions" :key="k">
                            <option :value="k" x-text="k"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Sub Kegiatan</label>
                    <select x-model="selectedSubKegiatan" @change="onSubKegiatanChange()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3 pr-10">
                        <template x-for="sk in subKegiatanOptions" :key="sk">
                            <option :value="sk" x-text="sk"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Rekening Belanja</label>
                    <select x-model="selectedRkaId" @change="onRekeningChange()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3 pr-10">
                        <template x-for="r in rekeningOptions" :key="r.id">
                            <option :value="String(r.id)" x-text="r.kode + ' - ' + r.nama"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Program</label>
                    <input type="text" x-model="program" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Nama Rek. Belanja</label>
                        <input type="text" x-model="rekBelanja" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Kode Rekening</label>
                        <input type="text" x-model="kodeRekening" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm font-mono text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                </div>
            </div>

            <hr class="border-slate-200 dark:border-slate-800">

            <!-- 3. Detail Acara & Penugasan -->
            <div class="space-y-3">
                <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Detail Acara &amp; Penugasan</h4>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Nama Acara / Kegiatan</label>
                    <textarea x-model="namaAcara" rows="2" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tanggal Acara</label>
                        <input type="date" x-model="tglAcara" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tempat Acara</label>
                        <input type="text" x-model="tempatAcara" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">No. Surat Tugas / Penunjukan</label>
                        <input type="text" x-model="noSuratTugas" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tanggal Surat Tugas</label>
                        <input type="date" x-model="tglSuratTugas" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tanggal Kuitansi</label>
                        <input type="date" x-model="tglKuitansi" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tarif Pajak PPh Pasal 21</label>
                        <select x-model.number="defaultTarifPph" @change="onDefaultTarifChange()"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3 pr-10">
                            <option value="0">0% (Tidak Dipotong)</option>
                            <option value="5">5% (Ber-NPWP / Gol. III)</option>
                            <option value="6">6% (Non-NPWP)</option>
                            <option value="15">15% (Pejabat / Gol. IV)</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Keperluan Pembayaran (Kuitansi)</label>
                    <textarea x-model="keperluan" rows="2" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3"></textarea>
                </div>
            </div>

            <hr class="border-slate-200 dark:border-slate-800">

            <!-- 4. Daftar Dinamis Moderator / MC -->
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">
                        Daftar Moderator / MC (<span x-text="penerimas.length"></span>)
                    </h4>
                    <button type="button" @click="addPenerima()"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90 transition-opacity">
                        + Tambah Penerima
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(p, idx) in penerimas" :key="idx">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 space-y-2.5">
                            <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-slate-200 dark:border-slate-800">
                                <span class="text-xs font-bold text-[#001F5B] dark:text-[#FFC000]" x-text="'Penerima #' + (idx + 1)"></span>
                                <button type="button" @click="removePenerima(idx)" class="text-rose-500 hover:text-rose-700 text-xs font-semibold">Hapus</button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Peran / Jabatan</label>
                                    <select x-model="p.peran"
                                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 pl-3 pr-10">
                                        <option value="Moderator">Moderator</option>
                                        <option value="Pembawa Acara (MC)">Pembawa Acara (MC)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Nama &amp; Gelar</label>
                                    <input type="text" x-model="p.nama" placeholder="Nama lengkap &amp; gelar"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Instansi</label>
                                    <input type="text" x-model="p.instansi" placeholder="Instansi / Unit Kerja"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">NIP / NIK</label>
                                    <input type="text" x-model="p.nipNik" placeholder="NIP / NIK"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Nama Bank</label>
                                    <input type="text" x-model="p.bank" placeholder="Bank Kalsel"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Nomor Rekening</label>
                                    <input type="text" x-model="p.noRek" placeholder="No. Rekening"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Vol (OK)</label>
                                    <input type="number" min="1" step="1" x-model.number="p.volume"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Honor / Kali</label>
                                    <input type="number" min="0" step="10000" x-model.number="p.honorSatuan"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">PPh 21</label>
                                    <select x-model.number="p.tarifPph"
                                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 pl-2.5 pr-10">
                                        <option value="0">0%</option>
                                        <option value="5">5%</option>
                                        <option value="6">6%</option>
                                        <option value="15">15%</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2 pt-1.5 text-xs border-t border-slate-200 dark:border-slate-800">
                                <div>
                                    <span class="text-slate-500 dark:text-slate-400">Bruto:</span>
                                    <div class="font-semibold text-slate-800 dark:text-slate-100" x-text="'Rp ' + formatRupiah(calcBruto(p))"></div>
                                </div>
                                <div>
                                    <span class="text-slate-500 dark:text-slate-400">PPh 21:</span>
                                    <div class="font-semibold text-amber-600 dark:text-[#FFC000]" x-text="'Rp ' + formatRupiah(calcPajak(p))"></div>
                                </div>
                                <div class="text-right">
                                    <span class="text-slate-500 dark:text-slate-400">Bersih:</span>
                                    <div class="font-bold text-emerald-600 dark:text-emerald-400" x-text="'Rp ' + formatRupiah(calcBersih(p))"></div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <hr class="border-slate-200 dark:border-slate-800">

            <!-- 5. Pejabat Penandatangan -->
            <div class="space-y-3">
                <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Pejabat Penandatangan</h4>

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 space-y-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">PPTK</label>
                    <select x-model="signers.pptkPreset" @change="onSignerPresetChange('pptk')"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3 pr-10">
                        <option value="preset">Preset: {{ $presets['pptk']['nama'] }}</option>
                        <template x-for="u in users" :key="'mod-pptk-' + u.id">
                            <option :value="'user:' + u.id" x-text="u.name + ' (' + (u.role || 'User') + ')'"></option>
                        </template>
                        <option value="__manual__">Input Manual...</option>
                    </select>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <input type="text" x-model="signers.pptkNama" placeholder="Nama &amp; Gelar PPTK"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                        <input type="text" x-model="signers.pptkNip" placeholder="NIP PPTK"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 space-y-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Pengguna Anggaran</label>
                    <select x-model="signers.paPreset" @change="onSignerPresetChange('pa')"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3 pr-10">
                        <option value="preset">Preset: {{ $presets['pa']['nama'] }}</option>
                        <template x-for="u in users" :key="'mod-pa-' + u.id">
                            <option :value="'user:' + u.id" x-text="u.name + ' (' + (u.role || 'User') + ')'"></option>
                        </template>
                        <option value="__manual__">Input Manual...</option>
                    </select>
                    <input type="text" x-model="signers.paNama" placeholder="Nama &amp; Gelar PA"
                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <input type="text" x-model="signers.paPangkat" placeholder="Pangkat / Golongan"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                        <input type="text" x-model="signers.paNip" placeholder="NIP PA"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 space-y-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Bendahara Pengeluaran</label>
                    <select x-model="signers.bendaharaPreset" @change="onSignerPresetChange('bendahara')"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3 pr-10">
                        <option value="preset">Preset: {{ $presets['bendahara']['nama'] }}</option>
                        <template x-for="u in users" :key="'mod-bend-' + u.id">
                            <option :value="'user:' + u.id" x-text="u.name + ' (' + (u.role || 'User') + ')'"></option>
                        </template>
                        <option value="__manual__">Input Manual...</option>
                    </select>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <input type="text" x-model="signers.bendaharaNama" placeholder="Nama &amp; Gelar Bendahara"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                        <input type="text" x-model="signers.bendaharaNip" placeholder="NIP Bendahara"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                    </div>
                </div>
            </div>
        </div>

        <!-- PANEL KANAN: PRATINJAU A4 SIAP CETAK -->
        <div class="w-full lg:flex-1 overflow-x-auto flex flex-col items-center gap-8 pb-10 print:block print:gap-0 print:pb-0" id="print-area">

            <!-- HALAMAN 1: KUITANSI UTAMA -->
            <div class="a4-container relative text-[11pt]">
                <div class="flex items-center justify-between border-b-[3px] border-black pb-2 mb-1">
                    <img src="{{ asset('images/logotapin.png') }}" alt="Logo" class="w-16 h-auto">
                    <div class="text-center flex-1">
                        <h1 class="text-lg font-bold tracking-wide">PEMERINTAH KABUPATEN TAPIN</h1>
                        <h2 class="text-xl font-bold uppercase leading-tight">BADAN PERENCANAAN PEMBANGUNAN, PENELITIAN DAN PENGEMBANGAN</h2>
                        <p class="text-[9.5pt]">Jalan Datu Nuraya RT. 1 Kel. Rangda Malingkung, Kawasan Rantau Baru 71114</p>
                    </div>
                    <div class="w-16"></div>
                </div>
                <div class="border-b-[1.5px] border-black mb-4"></div>

                <table class="w-full text-[10pt] mb-4 leading-tight">
                    <tr>
                        <td class="w-28 align-top">Program</td>
                        <td class="w-3 align-top">:</td>
                        <td x-text="program || '-'"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Kegiatan</td>
                        <td class="align-top">:</td>
                        <td x-text="selectedKegiatan || '-'"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Sub Kegiatan</td>
                        <td class="align-top">:</td>
                        <td x-text="selectedSubKegiatan || '-'"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Rek. Belanja</td>
                        <td class="align-top">:</td>
                        <td x-text="rekBelanja || '-'"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Kode Rekening</td>
                        <td class="align-top">:</td>
                        <td x-text="kodeRekening || '-'"></td>
                    </tr>
                    <tr>
                        <td class="align-top">No. BKU</td>
                        <td class="align-top">:</td>
                        <td><span class="w-20 inline-block border-b border-black"></span> / BK / <span x-text="bkuSubKegCode"></span> /BAPPELITBANG/{{ date('Y') }}</td>
                    </tr>
                </table>

                <div class="text-center mb-5">
                    <h3 class="text-xl font-bold inline-block border-b-2 border-black tracking-widest uppercase">KUITANSI</h3>
                </div>

                <table class="w-full text-[10.5pt] mb-5 leading-normal">
                    <tr>
                        <td class="w-40 align-top">Sudah terima dari</td>
                        <td class="w-3 align-top">:</td>
                        <td>Bendahara Pengeluaran Bappelitbang Kabupaten Tapin</td>
                    </tr>
                    <tr>
                        <td class="align-top">Uang sejumlah</td>
                        <td class="align-top">:</td>
                        <td class="font-bold italic" x-text="totalBrutoTerbilang"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Untuk keperluan</td>
                        <td class="align-top">:</td>
                        <td class="text-justify" x-text="keperluan || '-'"></td>
                    </tr>
                    <tr><td colspan="3" class="h-2"></td></tr>
                    <tr>
                        <td class="align-top">Nama Penerima</td>
                        <td class="align-top">:</td>
                        <td x-text="penerimas.length === 1 ? (penerimas[0].nama || '-') : (penerimas.length + ' Orang (Daftar Tanda Terima Terlampir)')"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Nomor Rekening</td>
                        <td class="align-top">:</td>
                        <td x-text="penerimas.length === 1 ? ((penerimas[0].noRek || '-') + ' (' + (penerimas[0].bank || '-') + ')') : 'Sesuai Daftar Tanda Terima Terlampir'"></td>
                    </tr>
                    <template x-if="totalPajak > 0">
                        <tr>
                            <td class="align-top">Rincian Pajak</td>
                            <td class="align-top">:</td>
                            <td class="text-[9.5pt]">
                                Bruto Rp. <span x-text="formatRupiah(totalBruto)"></span> &bull;
                                Pot. PPh Ps. 21 Rp. <span x-text="formatRupiah(totalPajak)"></span> &bull;
                                Dibayar Bersih Rp. <span class="font-semibold" x-text="formatRupiah(totalBersih)"></span>
                            </td>
                        </tr>
                    </template>
                </table>

                <div class="flex justify-between items-end mb-6">
                    <div class="border-[2px] border-black bg-gray-100/70 p-2.5 flex items-center min-w-[240px]">
                        <span class="italic font-bold text-base mr-3">Terbilang</span>
                        <span class="font-bold text-base italic">: Rp.</span>
                        <span class="font-bold text-base ml-4" x-text="formatRupiah(totalBruto)"></span>
                    </div>

                    <div class="border border-black p-2.5 w-60 text-xs text-center">
                        <p class="mb-3 font-medium">Telah diperiksa oleh PPK-SKPD</p>
                        <p class="text-left mb-5">Tanggal : .................................</p>
                        <p class="text-left">Paraf &nbsp; :</p>
                    </div>
                </div>

                <div class="border border-black w-full text-center text-[10pt]">
                    <div class="flex">
                        <div class="w-1/2 p-3 border-r border-black flex flex-col justify-between" style="min-height: 155px;">
                            <div>
                                <p>Mengetahui</p>
                                <p>Pejabat Pelaksana Teknis Kegiatan,</p>
                            </div>
                            <div>
                                <p class="font-bold underline decoration-1 underline-offset-2" x-text="signers.pptkNama || '-'"></p>
                                <p x-text="formatNip(signers.pptkNip)"></p>
                            </div>
                        </div>
                        <div class="w-1/2 p-3 flex flex-col justify-between" style="min-height: 155px;">
                            <div>
                                <p>Rantau, <span x-text="formatTanggal(tglKuitansi)"></span></p>
                                <p>Yang Menerima :</p>
                                <p class="text-[9pt]" x-text="penerimas.length === 1 ? (penerimas[0].peran || 'Moderator / MC') : 'Daftar Penerima Terlampir'"></p>
                            </div>
                            <div>
                                <p class="font-bold underline decoration-1 underline-offset-2" x-text="penerimas.length === 1 ? (penerimas[0].nama || '-') : 'Daftar Penerima Terlampir'"></p>
                                <template x-if="penerimas.length === 1 && penerimas[0].nipNik">
                                    <p x-text="formatNip(penerimas[0].nipNik)"></p>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div class="flex border-t border-black">
                        <div class="w-1/2 p-3 border-r border-black flex flex-col justify-between" style="min-height: 155px;">
                            <div>
                                <p>Mengetahui / Menyetujui :</p>
                                <p>Pengguna Anggaran,</p>
                            </div>
                            <div>
                                <p class="font-bold underline decoration-1 underline-offset-2" x-text="signers.paNama || '-'"></p>
                                <template x-if="signers.paPangkat">
                                    <p x-text="signers.paPangkat"></p>
                                </template>
                                <p x-text="formatNip(signers.paNip)"></p>
                            </div>
                        </div>
                        <div class="w-1/2 p-3 flex flex-col justify-between" style="min-height: 155px;">
                            <div>
                                <p>Lunas Dibayar Tanggal : ............................ {{ date('Y') }}</p>
                                <p>Bendahara Pengeluaran</p>
                                <p>BAPPELITBANG KAB. TAPIN,</p>
                            </div>
                            <div>
                                <p class="font-bold underline decoration-1 underline-offset-2" x-text="signers.bendaharaNama || '-'"></p>
                                <p x-text="formatNip(signers.bendaharaNip)"></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- HALAMAN 2: DAFTAR TANDA TERIMA HONORARIUM MODERATOR / MC -->
            <div class="a4-container relative mt-10 print:mt-0 page-break text-[9.5pt]">
                <div class="text-center font-bold underline underline-offset-2 mb-4 mt-1 text-sm uppercase tracking-wide">
                    DAFTAR TANDA TERIMA HONORARIUM MODERATOR / PEMBAWA ACARA
                </div>

                <table class="w-full mb-3 text-[9pt] leading-tight">
                    <tr>
                        <td class="w-36 align-top font-semibold">Nama Acara / Kegiatan</td>
                        <td class="w-3 align-top">:</td>
                        <td colspan="4" class="align-top" x-text="namaAcara || '-'"></td>
                    </tr>
                    <tr>
                        <td class="align-top font-semibold">Tanggal Pelaksanaan</td>
                        <td class="align-top">:</td>
                        <td class="align-top" x-text="formatTanggal(tglAcara)"></td>
                        <td class="w-28 align-top font-semibold">Tempat</td>
                        <td class="w-3 align-top">:</td>
                        <td class="align-top" x-text="tempatAcara || '-'"></td>
                    </tr>
                    <tr>
                        <td class="align-top font-semibold">Surat Tugas / Penunjukan</td>
                        <td class="align-top">:</td>
                        <td colspan="4" class="align-top">
                            Nomor <span class="font-medium" x-text="noSuratTugas || '-'"></span>,
                            Tanggal <span x-text="formatTanggal(tglSuratTugas)"></span>
                        </td>
                    </tr>
                    <tr>
                        <td class="align-top font-semibold">Sub Kegiatan</td>
                        <td class="align-top">:</td>
                        <td colspan="4" class="align-top" x-text="selectedSubKegiatan || '-'"></td>
                    </tr>
                    <tr>
                        <td class="align-top font-semibold">Kode Rekening</td>
                        <td class="align-top">:</td>
                        <td colspan="4" class="align-top" x-text="kodeRekening + ' - ' + rekBelanja"></td>
                    </tr>
                </table>

                <table class="w-full border-collapse border border-black mb-4 text-[8.5pt]">
                    <thead>
                        <tr class="bg-gray-100/70 text-center">
                            <th class="border border-black p-1.5 w-7">No</th>
                            <th class="border border-black p-1.5">Nama &amp; Gelar / NIP-NIK</th>
                            <th class="border border-black p-1.5 w-28">Peran &amp; Instansi</th>
                            <th class="border border-black p-1.5 w-28">Bank &amp; No. Rekening</th>
                            <th class="border border-black p-1.5 w-20">Vol (OK) &amp; Satuan</th>
                            <th class="border border-black p-1.5 w-22">Jumlah Bruto (Rp)</th>
                            <th class="border border-black p-1.5 w-20">PPh Ps. 21</th>
                            <th class="border border-black p-1.5 w-22">Jumlah Bersih (Rp)</th>
                            <th class="border border-black p-1.5 w-20">Tanda Tangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(p, idx) in penerimas" :key="'mod-row-' + idx">
                            <tr>
                                <td class="border border-black p-1.5 text-center align-top" x-text="(idx + 1) + '.'"></td>
                                <td class="border border-black p-1.5 align-top leading-snug">
                                    <div class="font-bold" x-text="p.nama || '-'"></div>
                                    <div class="text-[8pt]" x-text="'NIP/NIK: ' + (p.nipNik || '-')"></div>
                                </td>
                                <td class="border border-black p-1.5 align-top leading-snug">
                                    <div class="font-semibold" x-text="p.peran || 'Moderator'"></div>
                                    <div class="text-[8pt]" x-text="p.instansi || '-'"></div>
                                </td>
                                <td class="border border-black p-1.5 align-top leading-snug">
                                    <div class="font-medium" x-text="p.bank || '-'"></div>
                                    <div x-text="p.noRek || '-'"></div>
                                </td>
                                <td class="border border-black p-1.5 text-center align-top leading-snug">
                                    <div x-text="(Number(p.volume) || 0) + ' OK'"></div>
                                    <div class="text-[8pt]" x-text="'@ Rp ' + formatRupiah(p.honorSatuan)"></div>
                                </td>
                                <td class="border border-black p-1.5 text-right align-top font-medium whitespace-nowrap" x-text="formatRupiah(calcBruto(p))"></td>
                                <td class="border border-black p-1.5 text-right align-top leading-snug whitespace-nowrap">
                                    <div x-text="formatRupiah(calcPajak(p))"></div>
                                    <div class="text-[7.5pt]" x-text="'(' + (Number(p.tarifPph) || 0) + '%)'"></div>
                                </td>
                                <td class="border border-black p-1.5 text-right align-top font-bold whitespace-nowrap" x-text="formatRupiah(calcBersih(p))"></td>
                                <td class="border border-black p-1.5 align-bottom text-[8pt]" style="height: 48px;">
                                    <span x-text="(idx + 1) + '. ................'"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot>
                        <tr class="font-bold bg-gray-100/70">
                            <td colspan="5" class="border border-black p-1.5 text-right uppercase">TOTAL</td>
                            <td class="border border-black p-1.5 text-right whitespace-nowrap" x-text="formatRupiah(totalBruto)"></td>
                            <td class="border border-black p-1.5 text-right whitespace-nowrap" x-text="formatRupiah(totalPajak)"></td>
                            <td class="border border-black p-1.5 text-right whitespace-nowrap" x-text="formatRupiah(totalBersih)"></td>
                            <td class="border border-black p-1.5"></td>
                        </tr>
                        <tr>
                            <td colspan="9" class="border border-black p-1.5 text-left italic">
                                Terbilang (Bruto) : <span class="font-semibold" x-text="totalBrutoTerbilang"></span>
                            </td>
                        </tr>
                    </tfoot>
                </table>

                <div class="grid grid-cols-3 gap-4 pt-4 text-center text-[9pt]">
                    <div>
                        <p>Mengetahui,</p>
                        <p class="mb-14">Pejabat Pelaksana Teknis Kegiatan,</p>
                        <p class="font-bold underline decoration-1 underline-offset-2" x-text="signers.pptkNama || '-'"></p>
                        <p x-text="formatNip(signers.pptkNip)"></p>
                    </div>
                    <div>
                        <p>Menyetujui,</p>
                        <p class="mb-14">Pengguna Anggaran,</p>
                        <p class="font-bold underline decoration-1 underline-offset-2" x-text="signers.paNama || '-'"></p>
                        <p x-text="formatNip(signers.paNip)"></p>
                    </div>
                    <div>
                        <p>Rantau, <span x-text="formatTanggal(tglKuitansi)"></span></p>
                        <p class="mb-14">Bendahara Pengeluaran,</p>
                        <p class="font-bold underline decoration-1 underline-offset-2" x-text="signers.bendaharaNama || '-'"></p>
                        <p x-text="formatNip(signers.bendaharaNip)"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
