<x-app-layout>
    <style>
        @page {
            size: A4 portrait;
            margin: 0mm;
        }
        @page a4-portrait {
            size: A4 portrait;
            margin: 0mm;
        }
        @page a4-landscape {
            size: A4 landscape;
            margin: 0mm;
        }

        .f4-portrait,
        .a4-container {
            width: 210mm;
            min-height: 297mm;
            background: white;
            padding: 6mm 8mm;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            margin: 0 auto;
            color: black;
            font-family: 'Arial', sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            box-sizing: border-box;
        }

        .f4-portrait.kuitansi-page {
            display: flex;
            flex-direction: column;
            min-height: 297mm;
        }

        .kuitansi-ttd-box {
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
        }

        .kuitansi-ttd-row {
            flex: 1 1 0%;
            display: flex;
        }

        .kuitansi-ttd-cell {
            min-height: 145px;
        }

        .f4-landscape {
            width: 297mm;
            min-height: 210mm;
            background: white;
            padding: 6mm 8mm;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            margin: 0 auto;
            color: black;
            font-family: 'Arial', sans-serif;
            font-size: 10pt;
            line-height: 1.35;
            box-sizing: border-box;
        }

        .lampiran-table {
            width: 100%;
            max-width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }
        .lampiran-table th,
        .lampiran-table td {
            overflow-wrap: break-word;
            word-wrap: break-word;
            box-sizing: border-box;
        }

        @media print {
            ::-webkit-scrollbar { display: none !important; }
            * { scrollbar-width: none !important; }

            html, body {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                height: auto !important;
                overflow: visible !important;
                background: white !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            /* Sembunyikan seluruh chrome layout, drawer mobile, & panel form tanpa merusak alur CSS Named Page */
            aside, header, nav, .no-print, body > div.fixed {
                display: none !important;
            }

            /* Lepaskan pembatas flex/scroll dari layouts/app.blade.php agar print multi-page & named page tidak terpotong */
            body > div:not(.fixed),
            body > div:not(.fixed) > div,
            main,
            main > div,
            main > div > div,
            main > div > div > div:not(.no-print),
            #print-area {
                display: block !important;
                position: static !important;
                width: auto !important;
                max-width: none !important;
                height: auto !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
                box-shadow: none !important;
                border: none !important;
                background: transparent !important;
            }

            .preview-zoom-wrap {
                display: block !important;
                zoom: 1 !important;
                transform: none !important;
                width: 100% !important;
                gap: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .f4-portrait,
            .a4-container {
                page: a4-portrait;
                box-shadow: none !important;
                margin: 0 !important;
                width: 210mm !important;
                max-width: 100% !important;
                min-height: auto !important;
                height: auto !important;
                padding: 5mm 8mm 6mm 8mm !important;
                box-sizing: border-box !important;
            }

            .f4-portrait.kuitansi-page {
                display: flex !important;
                flex-direction: column !important;
                min-height: 295mm !important;
                height: auto !important;
            }

            .kuitansi-ttd-box {
                flex: 1 1 auto !important;
                display: flex !important;
                flex-direction: column !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            .kuitansi-ttd-row {
                flex: 1 1 0% !important;
                display: flex !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            .kuitansi-ttd-cell {
                min-height: 145px !important;
            }

            .f4-landscape {
                page: a4-landscape;
                break-before: page !important;
                page-break-before: always !important;
                box-shadow: none !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                min-height: auto !important;
                height: auto !important;
                padding: 6mm 7mm 6mm 7mm !important;
                box-sizing: border-box !important;
            }

            .page-break {
                break-before: page !important;
                page-break-before: always !important;
            }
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
            'id' => 'preset_narasumber',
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
                Template SPJ Honorarium Narasumber / Pembahas
            </h2>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('template_keuangan.index') }}" wire:navigate
                   class="px-3.5 py-2 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">
                    &larr; Daftar Template
                </a>
                <a href="{{ route('template_keuangan.index', ['tab' => 'riwayat']) }}" wire:navigate
                   class="px-3.5 py-2 rounded-lg text-sm font-semibold border border-blue-200 dark:border-slate-700 bg-blue-50/70 dark:bg-slate-800 text-[#001F5B] dark:text-[#FFC000] hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">
                    Lihat Data Hasil SPJ
                </a>
                @php $isSpjLocked = (bool) ($selectedSpjDocument?->is_locked ?? false); @endphp
                <button type="button" id="btn-simpan-draft"
                        @if($isSpjLocked) disabled @endif
                        onclick="window.__activeSpjSaveDraft && window.__activeSpjSaveDraft()"
                        class="px-3.5 py-2 rounded-lg text-sm font-semibold border shadow-xs flex items-center gap-2 transition-colors {{ $isSpjLocked ? 'border-slate-300 dark:border-slate-700 bg-slate-200 dark:bg-slate-800 text-slate-500 dark:text-slate-400 cursor-not-allowed opacity-75' : 'border-emerald-600 dark:border-emerald-500 bg-emerald-600 hover:bg-emerald-700 text-white' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                    <span id="btn-simpan-draft-label">{{ $isSpjLocked ? 'Terkunci (Selesai)' : 'Simpan Draft SPJ' }}</span>
                </button>
                <button type="button" id="btn-cetak" onclick="window.__activeSpjCetak && window.__activeSpjCetak()"
                        class="bg-[#001F5B] hover:bg-[#001744] text-white dark:bg-[#FFC000] dark:hover:bg-[#e6ad00] dark:text-[#001F5B] px-4 py-2 rounded-lg shadow-xs text-sm font-semibold flex items-center gap-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak / Simpan PDF</span>
                </button>
            </div>
        </div>
    </x-slot>

    <script>
        window.spjNarasumberApp = function () {
            const rawRkas = @json($rkaList);
            const rawTransaksis = @json($transaksiList);
            const rawUsers = @json($userList);
            const presets = @json($presets);
            const fallbackPreset = @json($defaultPresetRka);
            const initialTrxId = @json($selectedTransaksi?->id);
            const initialTrxPayload = @json($selectedTransaksi?->spj_payload);
            const initialRkaId = @json($selectedRka?->id);
            const initialSpjDoc = @json($selectedSpjDocument ?? null);
            const saveSpjDocUrl = @json(route('spj_documents.save'));
            const trxPayloadUrlTpl = @json(route('spj_documents.transaksiPayload', ['transaksi' => '__ID__']));
            const rawRekananSpjs = @json($rekananSpjs ?? []);
            const rawPejabatSpjs = @json($pejabatSpjs ?? []);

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
                rekananSpjs: rawRekananSpjs,
                pejabatSpjs: rawPejabatSpjs,
                previewZoom: (() => {
                    try {
                        const saved = parseFloat(localStorage.getItem('sijantung_spj_zoom'));
                        if (!isNaN(saved) && saved >= 0.45 && saved <= 1.25) return saved;
                    } catch (e) {}
                    return 0.75;
                })(),
                setPreviewZoom(val) {
                    const clamped = Math.min(1.25, Math.max(0.45, Math.round(Number(val) * 100) / 100));
                    this.previewZoom = clamped;
                    try { localStorage.setItem('sijantung_spj_zoom', String(clamped)); } catch (e) {}
                },
                stepPreviewZoom(delta) {
                    this.setPreviewZoom((Number(this.previewZoom) || 1) + delta);
                },

                onlyRelevantTrx: false,
                selectedTransaksiId: initialTrxId ? String(initialTrxId) : '',

                selectedKegiatan: '',
                selectedSubKegiatan: '',
                selectedRkaId: '',

                program: fallbackPreset.program,
                rekBelanja: fallbackPreset.nama,
                kodeRekening: fallbackPreset.kode,

                jenisPeran: 'Narasumber',
                judulKegiatan: 'Focus Group Discussion (FGD) Penyusunan Dokumen Perencanaan Pembangunan Daerah Kabupaten Tapin Tahun {{ date("Y") }}',
                tglPelaksanaan: new Date().toISOString().split('T')[0],
                tempatPelaksanaan: 'Aula Bappelitbang Kabupaten Tapin, Rantau',
                noSuratTugas: '800.1.11.1/ 145 /ST/{{ date("Y") }}',
                tglSuratTugas: new Date().toISOString().split('T')[0],
                tglKuitansi: new Date().toISOString().split('T')[0],
                defaultTarifPph: 5,
                keperluan: 'Pembayaran Belanja Jasa Tenaga Ahli / Honorarium Narasumber Kegiatan FGD Penyusunan Dokumen Perencanaan Bappelitbang Kabupaten Tapin sesuai Daftar Nominatif terlampir',

                narasumbers: [
                    {
                        golongan: 'Eselon III ke bawah / Praktisi',
                        nama: 'Ahmad Fauzi, M.Si.',
                        instansi: 'Akademisi / Praktisi Perencanaan',
                        nipNik: '198003152008011009',
                        npwp: '45.678.901.2-731.000',
                        bank: 'Bank Kalsel',
                        noRek: '0060328009812',
                        volume: 2,
                        satuan: 'OJ',
                        honorSatuan: 900000,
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
                savingDraft: false,
                showRekeningInTandaTerima: false,
                showAllSignersInTandaTerima: false,
                draftStatus: '',
                draftStatusType: 'success',
                spjDocId: initialSpjDoc?.id || null,
                spjDocStatus: initialSpjDoc?.status || '',
                spjDocCatatanRevisi: initialSpjDoc?.catatan_revisi || '',
                spjDocVerifier: initialSpjDoc?.verifier?.name || '',
                isLocked: Boolean(initialSpjDoc?.is_locked),

                init() {
                    window.__activeSpjSaveDraft = () => this.simpanDraftSpj(false);
                    window.__activeSpjCetak = () => this.simpanDanCetak();
                    if (window.__activeSpjBeforePrint) {
                        window.removeEventListener('beforeprint', window.__activeSpjBeforePrint);
                    }
                    if (window.__activeSpjAfterPrint) {
                        window.removeEventListener('afterprint', window.__activeSpjAfterPrint);
                    }
                    this._savedZoomBeforePrint = null;
                    window.__activeSpjBeforePrint = () => {
                        this._savedZoomBeforePrint = this.previewZoom;
                        this.previewZoom = 1;
                    };
                    window.__activeSpjAfterPrint = () => {
                        if (this._savedZoomBeforePrint !== null) {
                            this.previewZoom = this._savedZoomBeforePrint;
                            this._savedZoomBeforePrint = null;
                        }
                    };
                    window.addEventListener('beforeprint', window.__activeSpjBeforePrint);
                    window.addEventListener('afterprint', window.__activeSpjAfterPrint);
                    this.syncLockButtonUi();

                    if (initialSpjDoc) {
                        if (initialSpjDoc.transaksi_id) {
                            this.selectedTransaksiId = String(initialSpjDoc.transaksi_id);
                        }
                        const docRka = this.rkas.find(r => Number(r.id) === Number(initialSpjDoc.rka_id))
                            || initialSpjDoc.rka
                            || initialSpjDoc.transaksi?.rka;
                        if (docRka) {
                            this.selectRkaRecord(docRka);
                        }
                        if (initialSpjDoc.payload && typeof initialSpjDoc.payload === 'object') {
                            this.hydrateDraftPayload(initialSpjDoc.payload);
                        }
                        this.draftStatus = `Dokumen SPJ #${initialSpjDoc.id} dimuat.`;
                        this.draftStatusType = 'success';
                        this.$nextTick(() => {
                            const sel = this.$el.querySelector('select[x-model="selectedTransaksiId"]');
                            if (sel && this.selectedTransaksiId) {
                                sel.value = String(this.selectedTransaksiId);
                            }
                        });
                        return;
                    }

                    if (initialTrxId) {
                        const trx = this.transaksis.find(t => Number(t.id) === Number(initialTrxId));
                        if (trx) {
                            this.applyTransaksi(trx);
                            if (!this.selectedTransaksiId) this.selectedTransaksiId = String(trx.id);
                            this.$nextTick(() => {
                                const sel = this.$el.querySelector('select[x-model="selectedTransaksiId"]');
                                if (sel && this.selectedTransaksiId) {
                                    sel.value = String(this.selectedTransaksiId);
                                }
                            });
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
                        String(r.kode || '').startsWith('5.1.02.02.001.00003')
                        || String(r.nama || '').toLowerCase().includes('narasumber')
                        || String(r.nama || '').toLowerCase().includes('pembahas')
                    ) || this.rkas[0];
                    if (preferred) {
                        this.selectRkaRecord(preferred);
                    }
                },

                get filteredTransaksis() {
                    if (!this.onlyRelevantTrx) return this.transaksis;
                    return this.transaksis.filter(t => {
                        if (t.template_spj === 'spj_narasumber') return true;
                        const k = String(t.kode || t.rka?.kode || '').toLowerCase();
                        const n = String(t.rka?.nama || t.uraian || '').toLowerCase();
                        return k.startsWith('5.1.02.02.001.00003') || n.includes('narasumber') || n.includes('pembahas') || n.includes('juri') || n.includes('penilai');
                    });
                },

                get nominatifTitle() {
                    if (this.jenisPeran === 'Juri / Tim Penilai') {
                        return 'DAFTAR NOMINATIF DAN TANDA TERIMA HONORARIUM JURI / TIM PENILAI';
                    }
                    if (this.jenisPeran === 'Pembahas') {
                        return 'DAFTAR NOMINATIF DAN TANDA TERIMA HONORARIUM PEMBAHAS';
                    }
                    return 'DAFTAR NOMINATIF DAN TANDA TERIMA HONORARIUM NARASUMBER';
                },

                get selectedTrxSshUsage() {
                    if (!this.selectedTransaksiId) return [];
                    const trx = this.transaksis.find(t => Number(t.id) === Number(this.selectedTransaksiId));
                    return Array.isArray(trx?.ssh_usage)
                        ? trx.ssh_usage.filter(u => u && (Number(u.volume) > 0 || Number(u.harga_satuan) > 0 || Number(u.subtotal) > 0))
                        : [];
                },

                detectJenisPeran(text) {
                    const lower = String(text || '').toLowerCase();
                    if (lower.includes('juri') || lower.includes('tim penilai') || lower.includes('penilai')) {
                        return 'Juri / Tim Penilai';
                    }
                    if (lower.includes('pembahas')) {
                        return 'Pembahas';
                    }
                    return 'Narasumber';
                },

                onJenisPeranChange() {
                    const peran = this.jenisPeran || 'Narasumber';
                    if (!this.selectedTransaksiId || !String(this.keperluan || '').trim() || /^Pembayaran (Belanja Jasa Tenaga Ahli \/ )?Honorarium (Narasumber|Pembahas|Juri \/ Tim Penilai)/i.test(this.keperluan)) {
                        this.keperluan = `Pembayaran Honorarium ${peran} Kegiatan ${this.judulKegiatan || 'Bappelitbang Kabupaten Tapin'} sesuai Daftar Nominatif terlampir`;
                    }
                },

                buildRowsFromSshUsage(trx, matchedRka) {
                    const sshUsage = Array.isArray(trx?.ssh_usage)
                        ? trx.ssh_usage.filter(u => u && (Number(u.volume) > 0 || Number(u.harga_satuan) > 0 || Number(u.subtotal) > 0))
                        : [];
                    if (sshUsage.length === 0) return [];
                    const rkaItems = Array.isArray(matchedRka?.rincian_items) ? matchedRka.rincian_items : [];
                    return sshUsage.map(u => {
                        const rkaComp = (u.item_index !== null && u.item_index !== undefined && u.item_index !== '')
                            ? rkaItems[Number(u.item_index)]
                            : null;
                        const labelText = `${u.kelompok || rkaComp?.kelompok || ''} ${u.uraian || rkaComp?.uraian || ''} ${u.spesifikasi || rkaComp?.spesifikasi || ''}`.toLowerCase();
                        let golongan = 'Eselon III ke bawah / Praktisi';
                        if (labelText.includes('eselon i') && !labelText.includes('eselon ii') && !labelText.includes('eselon iii')) {
                            golongan = 'Eselon I / Setara';
                        } else if (labelText.includes('eselon ii') && !labelText.includes('eselon iii')) {
                            golongan = 'Eselon II / Setara';
                        }
                        const vol = Number(u.volume) > 0 ? Number(u.volume) : 1;
                        const harga = Math.round(Number(u.harga_satuan) || (Number(u.subtotal) > 0 ? Number(u.subtotal) / vol : 0));
                        const rawSatuan = String(u.satuan || rkaComp?.satuan || 'OJ').trim();
                        return {
                            golongan,
                            nama: '',
                            instansi: '',
                            nipNik: '',
                            npwp: '',
                            bank: 'Bank Kalsel',
                            noRek: '',
                            volume: vol,
                            satuan: rawSatuan || 'OJ',
                            honorSatuan: harga,
                            tarifPph: this.defaultTarifPph,
                        };
                    });
                },

                applySelectedTrxSshUsage() {
                    const trx = this.transaksis.find(t => Number(t.id) === Number(this.selectedTransaksiId));
                    if (!trx) return;
                    const matchedRka = this.rkas.find(r => Number(r.id) === Number(trx.rka_id)) || trx.rka;
                    const rows = this.buildRowsFromSshUsage(trx, matchedRka);
                    if (rows.length > 0) {
                        this.narasumbers = rows;
                        this.draftStatus = `${rows.length} baris tarif ${this.jenisPeran} diisi otomatis dari SSH/SBU Kartu Kendali. Lengkapi Nama, Golongan/NPWP & Rekening.`;
                        this.draftStatusType = 'success';
                    }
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

                async onTransaksiSelectChange() {
                    if (!this.selectedTransaksiId) return;
                    const trx = this.transaksis.find(t => Number(t.id) === Number(this.selectedTransaksiId));
                    if (!trx) return;
                    if (trx.has_spj_payload && !trx.spj_payload) {
                        this.draftStatus = 'Memuat draft SPJ transaksi...';
                        this.draftStatusType = 'success';
                        try {
                            const res = await fetch(trxPayloadUrlTpl.replace('__ID__', String(trx.id)), {
                                headers: { 'Accept': 'application/json' },
                            });
                            const json = await res.json().catch(() => ({}));
                            if (res.ok && json) {
                                if (json.spj_payload && typeof json.spj_payload === 'object') {
                                    trx.spj_payload = json.spj_payload;
                                }
                                if (json.spj_document) {
                                    this.spjDocId = json.spj_document.id || null;
                                    this.spjDocStatus = json.spj_document.status || '';
                                    this.spjDocCatatanRevisi = json.spj_document.catatan_revisi || '';
                                    this.spjDocVerifier = json.spj_document.verifier?.name || '';
                                    this.isLocked = Boolean(json.spj_document.is_locked);
                                    this.syncLockButtonUi();
                                }
                            }
                        } catch (e) {}
                    }
                    this.applyTransaksi(trx);
                },

                applyTransaksi(trx) {
                    const matchedRka = this.rkas.find(r => Number(r.id) === Number(trx.rka_id)) || trx.rka;
                    if (matchedRka) this.selectRkaRecord(matchedRka);
                    if (trx.tanggal) {
                        this.tglKuitansi = trx.tanggal;
                        this.tglPelaksanaan = trx.tanggal;
                    }
                    if (trx.uraian) {
                        this.keperluan = trx.uraian;
                        this.judulKegiatan = trx.uraian.split('\n')[0];
                    }

                    const savedPayload = (trx.spj_payload && typeof trx.spj_payload === 'object' && Object.keys(trx.spj_payload).length > 0)
                        ? trx.spj_payload
                        : (Number(trx.id) === Number(initialTrxId) && initialTrxPayload && typeof initialTrxPayload === 'object' ? initialTrxPayload : null);

                    if (savedPayload) {
                        this.hydrateDraftPayload(savedPayload);
                        this.draftStatus = 'Draft SPJ tersimpan otomatis dimuat.';
                        this.draftStatusType = 'success';
                        return;
                    }

                    const sshUsage = Array.isArray(trx.ssh_usage) ? trx.ssh_usage : [];
                    const rkaItems = Array.isArray(matchedRka?.rincian_items) ? matchedRka.rincian_items : [];
                    const detectText = [
                        trx.uraian || '',
                        ...sshUsage.map(u => {
                            const comp = (u && u.item_index !== null && u.item_index !== undefined && u.item_index !== '') ? rkaItems[Number(u.item_index)] : null;
                            return `${u?.kelompok || comp?.kelompok || ''} ${u?.uraian || ''} ${u?.spesifikasi || ''}`;
                        }),
                    ].join(' ');
                    this.jenisPeran = this.detectJenisPeran(detectText);

                    const sshRows = this.buildRowsFromSshUsage(trx, matchedRka);
                    if (sshRows.length > 0) {
                        this.narasumbers = sshRows;
                        this.draftStatus = `${sshRows.length} baris tarif ${this.jenisPeran} diisi otomatis dari SSH/SBU Kartu Kendali. Lengkapi Nama, Golongan/NPWP & Rekening.`;
                        this.draftStatusType = 'success';
                        return;
                    }

                    const nominal = Math.round(Number(trx.jumlah) || 0);
                    if (nominal > 0) {
                        const base = this.narasumbers[0] || {
                            golongan: 'Eselon III ke bawah / Praktisi',
                            nama: 'Nama ' + this.jenisPeran,
                            instansi: '-',
                            nipNik: '-',
                            npwp: '-',
                            bank: 'Bank Kalsel',
                            noRek: '-',
                            satuan: 'OJ',
                            tarifPph: this.defaultTarifPph,
                        };
                        const hrg = Number(base.honorSatuan) || 0;
                        if (hrg > 0 && nominal % hrg === 0) {
                            this.narasumbers = [{ ...base, volume: Math.max(1, Math.round(nominal / hrg)), honorSatuan: hrg }];
                        } else {
                            this.narasumbers = [{ ...base, volume: 1, honorSatuan: nominal }];
                        }
                    }
                    this.draftStatus = '';
                },

                buildDraftPayload() {
                    return {
                        program: this.program,
                        selectedKegiatan: this.selectedKegiatan,
                        selectedSubKegiatan: this.selectedSubKegiatan,
                        selectedRkaId: this.selectedRkaId,
                        rekBelanja: this.rekBelanja,
                        kodeRekening: this.kodeRekening,
                        jenisPeran: this.jenisPeran,
                        judulKegiatan: this.judulKegiatan,
                        tglPelaksanaan: this.tglPelaksanaan,
                        tempatPelaksanaan: this.tempatPelaksanaan,
                        noSuratTugas: this.noSuratTugas,
                        tglSuratTugas: this.tglSuratTugas,
                        tglKuitansi: this.tglKuitansi,
                        defaultTarifPph: Number(this.defaultTarifPph) || 0,
                        keperluan: this.keperluan,
                        showRekeningInTandaTerima: Boolean(this.showRekeningInTandaTerima),
                        showAllSignersInTandaTerima: Boolean(this.showAllSignersInTandaTerima),
                        narasumbers: (this.narasumbers || []).map(row => ({ ...row })),
                        signers: { ...this.signers },
                    };
                },

                hydrateDraftPayload(p) {
                    if (!p || typeof p !== 'object') return;
                    const fields = [
                        'program', 'selectedKegiatan', 'selectedSubKegiatan', 'selectedRkaId',
                        'rekBelanja', 'kodeRekening', 'jenisPeran', 'judulKegiatan', 'tglPelaksanaan',
                        'tempatPelaksanaan', 'noSuratTugas', 'tglSuratTugas', 'tglKuitansi',
                        'defaultTarifPph', 'keperluan',
                    ];
                    fields.forEach(k => {
                        if (p[k] !== undefined && p[k] !== null) {
                            this[k] = p[k];
                        }
                    });
                    if (typeof p.showRekeningInTandaTerima === 'boolean') {
                        this.showRekeningInTandaTerima = p.showRekeningInTandaTerima;
                    }
                    if (typeof p.showAllSignersInTandaTerima === 'boolean') {
                        this.showAllSignersInTandaTerima = p.showAllSignersInTandaTerima;
                    }
                    if (Array.isArray(p.narasumbers) && p.narasumbers.length > 0) {
                        this.narasumbers = p.narasumbers.map(row => ({
                            golongan: row.golongan ?? 'Eselon III ke bawah / Praktisi',
                            nama: row.nama ?? '',
                            instansi: row.instansi ?? '',
                            nipNik: row.nipNik ?? '',
                            npwp: row.npwp ?? '',
                            bank: row.bank ?? 'Bank Kalsel',
                            noRek: row.noRek ?? '',
                            volume: Number(row.volume) || 1,
                            satuan: row.satuan ?? 'OJ',
                            honorSatuan: Number(row.honorSatuan) || 0,
                            tarifPph: Number(row.tarifPph) || 0,
                        }));
                    }
                    if (p.signers && typeof p.signers === 'object') {
                        this.signers = { ...this.signers, ...p.signers };
                    }
                },

                syncLockButtonUi() {
                    const btn = document.getElementById('btn-simpan-draft');
                    const lbl = document.getElementById('btn-simpan-draft-label');
                    if (!btn || !lbl) return;
                    if (this.isLocked) {
                        btn.disabled = true;
                        btn.className = 'px-3.5 py-2 rounded-lg text-sm font-semibold border border-slate-300 dark:border-slate-700 bg-slate-200 dark:bg-slate-800 text-slate-500 dark:text-slate-400 cursor-not-allowed opacity-75 shadow-xs flex items-center gap-2 transition-colors';
                        lbl.textContent = 'Terkunci (Selesai)';
                    } else {
                        btn.disabled = false;
                        btn.className = 'px-3.5 py-2 rounded-lg text-sm font-semibold border border-emerald-600 dark:border-emerald-500 bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs flex items-center gap-2 transition-colors';
                        lbl.textContent = 'Simpan Draft SPJ';
                    }
                },

                buildRincianPajak() {
                    return {
                        pph21: Math.round(Number(this.totalPajak) || 0),
                        pph22: 0,
                        pph23: 0,
                        ppn: 0,
                        pb1: 0,
                    };
                },

                async simpanDraftSpj(silent = false) {
                    if (this.isLocked) {
                        const lockMsg = 'Dokumen SPJ ini berstatus Selesai / Siap Serah dan terkunci. Buka kunci terlebih dahulu melalui Monitoring SPJ untuk memperbaikinya.';
                        this.draftStatus = lockMsg;
                        this.draftStatusType = 'error';
                        if (!silent) alert(lockMsg);
                        return false;
                    }
                    const btnLabel = document.getElementById('btn-simpan-draft-label');
                    this.savingDraft = true;
                    if (!silent && btnLabel) btnLabel.textContent = 'Menyimpan...';

                    try {
                        const rkaIdNumeric = this.selectedRkaId && !isNaN(Number(this.selectedRkaId)) ? Number(this.selectedRkaId) : null;
                        const penerimaNames = (this.narasumbers || []).map(r => r.nama).filter(Boolean).join(', ');
                        const res = await fetch(saveSpjDocUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({
                                spj_id: this.spjDocId || null,
                                transaksi_id: this.selectedTransaksiId ? Number(this.selectedTransaksiId) : null,
                                rka_id: rkaIdNumeric,
                                template_spj: 'spj_narasumber',
                                nomor_spj: this.noSuratTugas || null,
                                tanggal_spj: this.tglKuitansi || null,
                                kode_rekening: this.kodeRekening || null,
                                sub_kegiatan: this.selectedSubKegiatan || null,
                                perihal: this.keperluan || this.judulKegiatan || null,
                                nama_penerima: (penerimaNames || 'Narasumber').slice(0, 250),
                                total_bruto: Math.round(Number(this.totalBruto) || 0),
                                total_pajak: Math.round(Number(this.totalPajak) || 0),
                                rincian_pajak: this.buildRincianPajak(),
                                total_bersih: Math.round(Number(this.totalBersih) || 0),
                                payload: this.buildDraftPayload(),
                            }),
                        });
                        const json = await res.json().catch(() => ({}));

                        if (res.status === 423 || json.locked) {
                            this.isLocked = true;
                            this.syncLockButtonUi();
                            const lockMsg = json.message || 'Dokumen SPJ ini berstatus Selesai / Siap Serah dan terkunci.';
                            this.draftStatus = lockMsg;
                            this.draftStatusType = 'error';
                            if (!silent) alert(lockMsg);
                            return false;
                        }

                        if (res.ok && json.success && json.data) {
                            this.spjDocId = json.data.id;
                            this.spjDocStatus = json.data.status || 'draft';
                            this.spjDocCatatanRevisi = json.data.catatan_revisi || '';
                            this.spjDocVerifier = json.data.verifier?.name || '';
                            this.isLocked = Boolean(json.data.is_locked);
                            this.syncLockButtonUi();

                            try {
                                const url = new URL(window.location.href);
                                url.searchParams.set('spj_id', String(json.data.id));
                                window.history.replaceState({}, '', url.toString());
                            } catch (e) {}

                            if (this.selectedTransaksiId) {
                                const target = this.transaksis.find(t => Number(t.id) === Number(this.selectedTransaksiId));
                                if (target) {
                                    target.has_spj_payload = 1;
                                    target.spj_payload = json.data.payload;
                                    target.template_spj = json.data.template_spj;
                                }
                            }
                            const jam = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                            this.draftStatus = `Dokumen SPJ #${json.data.id} tersimpan (${jam}).`;
                            this.draftStatusType = 'success';
                            if (!silent && btnLabel) {
                                btnLabel.textContent = 'Draft Tersimpan';
                                setTimeout(() => { btnLabel.textContent = 'Simpan Draft SPJ'; }, 2200);
                            }
                            return true;
                        }

                        const errMsg = json.message || 'Gagal menyimpan dokumen SPJ.';
                        this.draftStatus = errMsg;
                        this.draftStatusType = 'error';
                        if (!silent) alert(errMsg);
                        if (!silent && btnLabel) btnLabel.textContent = 'Simpan Draft SPJ';
                        return false;
                    } catch (e) {
                        this.draftStatus = 'Terjadi kesalahan jaringan saat menyimpan dokumen SPJ.';
                        this.draftStatusType = 'error';
                        if (!silent) alert(this.draftStatus);
                        if (!silent && btnLabel) btnLabel.textContent = 'Simpan Draft SPJ';
                        return false;
                    } finally {
                        this.savingDraft = false;
                    }
                },

                onDefaultTarifChange() {
                    const tarif = Number(this.defaultTarifPph) || 0;
                    this.narasumbers.forEach(n => { n.tarifPph = tarif; });
                },

                addNarasumber() {
                    this.narasumbers.push({
                        golongan: 'Eselon III ke bawah / Praktisi',
                        nama: '',
                        instansi: '',
                        nipNik: '',
                        npwp: '',
                        bank: 'Bank Kalsel',
                        noRek: '',
                        volume: 1,
                        satuan: this.jenisPeran === 'Juri / Tim Penilai' ? 'Orang/Kegiatan' : 'OJ',
                        honorSatuan: 900000,
                        tarifPph: Number(this.defaultTarifPph) || 5,
                    });
                },

                removeNarasumber(idx) {
                    if (this.narasumbers.length <= 1) {
                        alert('Minimal harus ada 1 narasumber.');
                        return;
                    }
                    this.narasumbers.splice(idx, 1);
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
                    return this.narasumbers.reduce((sum, r) => sum + this.calcBruto(r), 0);
                },

                get totalPajak() {
                    return this.narasumbers.reduce((sum, r) => sum + this.calcPajak(r), 0);
                },

                get totalBersih() {
                    return this.narasumbers.reduce((sum, r) => sum + this.calcBersih(r), 0);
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

                pejabatByRole(role) {
                    return (this.pejabatSpjs || []).filter(p => p.peran === role);
                },

                calcPph21FromMaster(r) {
                    const gol = String(r.golongan || 'Non-ASN');
                    if (gol === 'Golongan I' || gol === 'Golongan II') return 0;
                    if (gol === 'Golongan III') return 5;
                    if (gol === 'Golongan IV') return 15;
                    return r.has_npwp ? 5 : 6;
                },

                applyMasterToRow(row, rekananId) {
                    const r = (this.rekananSpjs || []).find(x => String(x.id) === String(rekananId));
                    if (!r || !row) return;
                    row.nama = r.nama_pimpinan || r.nama_rekanan || row.nama;
                    row.instansi = r.jabatan_instansi || r.nama_rekanan || row.instansi;
                    row.nipNik = r.nik_nip || '';
                    row.npwp = r.has_npwp ? (r.npwp || '') : '-';
                    row.bank = r.nama_bank || 'Bank Kalsel';
                    row.noRek = r.nomor_rekening || '';
                    row.tarifPph = this.calcPph21FromMaster(r);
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
                    if (key.startsWith('pejabat:')) {
                        const pid = Number(key.replace('pejabat:', ''));
                        const pj = (this.pejabatSpjs || []).find(x => Number(x.id) === pid);
                        if (pj) {
                            this.signers[role + 'Nama'] = pj.nama || '';
                            this.signers[role + 'Nip'] = pj.nip || '';
                            if (role === 'pa') this.signers.paPangkat = pj.pangkat_golongan || '';
                        }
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

                formatRpDash(val) {
                    const n = Math.round(Number(val) || 0);
                    return n > 0 ? this.formatRupiah(n) : '-';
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
                    if (this.isLocked) {
                        const printArea = document.getElementById('print-area');
                        if (printArea) printArea.scrollLeft = 0;
                        window.scrollTo(0, 0);
                        setTimeout(() => window.print(), 100);
                        return;
                    }
                    if (!this.noSuratTugas || !this.tglKuitansi) {
                        alert('Mohon isi Nomor Surat Tugas / SK dan Tanggal Kuitansi sebelum mencetak!');
                        return;
                    }
                    this.printing = true;
                    document.title = 'SPJ Honorarium Narasumber - ' + this.noSuratTugas;

                    const resetScroll = () => {
                        const printArea = document.getElementById('print-area');
                        if (printArea) printArea.scrollLeft = 0;
                        window.scrollTo(0, 0);
                    };

                    try {
                        await this.simpanDraftSpj(true);

                        const response = await fetch("{{ route('surat.store') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({
                                nomor_surat: this.noSuratTugas,
                                perihal: 'SPJ Honorarium Narasumber: ' + String(this.judulKegiatan || this.keperluan || '').substring(0, 80),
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

    <div x-data="spjNarasumberApp()" x-init="init()"
         class="py-4 flex flex-col lg:flex-row gap-6 items-start max-w-full px-2 sm:px-4 lg:px-6">

        <!-- PANEL KIRI: PENGATURAN TERSTRUKTUR -->
        <div class="w-full lg:w-[40%] xl:w-[38%] bg-white dark:bg-[#0f172a] rounded-xl shadow-xs p-5 overflow-y-auto no-print border border-slate-200 dark:border-slate-800 space-y-5" style="max-height: 85vh;">

            <!-- Banner Dokumen Valid Terkunci -->
            <template x-if="isLocked">
                <div class="p-3.5 rounded-xl border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/40 text-amber-900 dark:text-amber-200 text-xs space-y-2">
                    <div class="flex items-start gap-2">
                        <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600 dark:text-[#FFC000]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <p class="leading-relaxed">
                            <strong>Dokumen SPJ ini berstatus Selesai / Siap Serah dan terkunci</strong> agar tidak berubah tidak sengaja. Gunakan tombol <strong>'Buka Kunci untuk Perbaikan'</strong> di Monitoring SPJ jika perlu perbaikan.
                        </p>
                    </div>
                    <div>
                        <a href="{{ route('template_keuangan.index', ['tab' => 'riwayat']) }}" wire:navigate
                           class="inline-flex items-center gap-1 font-bold text-[#001F5B] dark:text-[#FFC000] hover:underline">
                            Buka Monitoring SPJ &rarr;
                        </a>
                    </div>
                </div>
            </template>

            <!-- Status & Catatan Revisi Dokumen SPJ -->
            <template x-if="spjDocId">
                <div class="p-3.5 rounded-xl border text-xs space-y-1.5"
                     :class="spjDocStatus === 'revisi'
                        ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200'
                        : (spjDocStatus === 'valid'
                            ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200'
                            : 'bg-slate-50 dark:bg-slate-900/70 border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300')">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold uppercase tracking-wider" x-text="'Arsip SPJ #' + spjDocId"></span>
                        <span class="px-2 py-0.5 rounded font-bold uppercase text-[10px]"
                              :class="spjDocStatus === 'revisi' ? 'bg-rose-600 text-white' : (spjDocStatus === 'valid' ? 'bg-emerald-600 text-white' : 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]')"
                              x-text="spjDocStatus === 'revisi' ? 'Perlu Perbaikan' : (spjDocStatus === 'valid' ? 'Selesai / Siap Serah' : (spjDocStatus === 'menunggu_periksa' ? 'Cek Internal' : 'Draft'))"></span>
                    </div>
                    <template x-if="spjDocStatus === 'revisi' && spjDocCatatanRevisi">
                        <div class="pt-1 border-t border-rose-200 dark:border-rose-800/70">
                            <p class="font-semibold">Catatan Perbaikan<span x-show="spjDocVerifier" x-text="' (' + spjDocVerifier + ')'"></span>:</p>
                            <p class="mt-0.5 leading-relaxed whitespace-pre-line" x-text="spjDocCatatanRevisi"></p>
                        </div>
                    </template>
                </div>
            </template>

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
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    <option value="">-- Pilih Transaksi Kartu Kendali --</option>
                    <template x-for="trx in filteredTransaksis" :key="trx.id">
                        <option :value="String(trx.id)"
                                :selected="String(trx.id) === String(selectedTransaksiId)"
                                x-text="`${(trx.has_spj_payload || trx.spj_payload) ? '[Draft] ' : ''}[${trx.tanggal}] ${trx.kode || (trx.rka ? trx.rka.kode : '')} - ${(trx.uraian || '').slice(0, 48)} (Rp ${formatRupiah(trx.jumlah)})`"></option>
                    </template>
                </select>
                <template x-if="draftStatus">
                    <p class="text-xs font-medium"
                       :class="draftStatusType === 'error' ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400'"
                       x-text="draftStatus"></p>
                </template>
            </div>

            <!-- 2. Cascading Anggaran RKA -->
            <div class="space-y-3">
                <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Anggaran &amp; Rekening (RKA)</h4>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Kegiatan</label>
                    <select x-model="selectedKegiatan" @change="onKegiatanChange()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                        <template x-for="k in kegiatanOptions" :key="k">
                            <option :value="k" x-text="k"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Sub Kegiatan</label>
                    <select x-model="selectedSubKegiatan" @change="onSubKegiatanChange()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                        <template x-for="sk in subKegiatanOptions" :key="sk">
                            <option :value="sk" x-text="sk"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Rekening Belanja</label>
                    <select x-model="selectedRkaId" @change="onRekeningChange()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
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

            <!-- 3. Detail Kegiatan & Pajak -->
            <div class="space-y-3">
                <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Detail Kegiatan &amp; Dasar Penugasan</h4>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Jenis Peran</label>
                    <select x-model="jenisPeran" @change="onJenisPeranChange()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                        <option value="Narasumber">Narasumber</option>
                        <option value="Pembahas">Pembahas</option>
                        <option value="Juri / Tim Penilai">Juri / Tim Penilai</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Judul / Nama Kegiatan Rapat / FGD</label>
                    <textarea x-model="judulKegiatan" rows="2" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tanggal Pelaksanaan</label>
                        <input type="date" x-model="tglPelaksanaan" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tempat Pelaksanaan</label>
                        <input type="text" x-model="tempatPelaksanaan" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Nomor Surat Tugas / SK</label>
                        <input type="text" x-model="noSuratTugas" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tanggal Surat Tugas / SK</label>
                        <input type="date" x-model="tglSuratTugas" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tanggal Kuitansi</label>
                        <input type="date" x-model="tglKuitansi" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tarif Pajak PPh Pasal 21</label>
                        <select x-model.number="defaultTarifPph" @change="onDefaultTarifChange()"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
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

            <!-- 4. Daftar Dinamis Narasumber -->
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">
                        Daftar <span x-text="jenisPeran || 'Narasumber'"></span> (<span x-text="narasumbers.length"></span>)
                    </h4>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" x-show="selectedTrxSshUsage.length > 0" @click="applySelectedTrxSshUsage()"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-[#FFC000] border border-amber-300 dark:border-amber-800 hover:opacity-85 transition-opacity">
                            Terapkan Rincian SSH dari Kartu Kendali
                        </button>
                        <button type="button" @click="addNarasumber()"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90 transition-opacity">
                            + Tambah <span x-text="jenisPeran === 'Juri / Tim Penilai' ? 'Juri' : (jenisPeran || 'Narasumber')"></span>
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 px-3 py-2 rounded-lg bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 text-xs text-slate-600 dark:text-slate-300">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" x-model="showRekeningInTandaTerima" class="rounded border-slate-300 text-[#001F5B] focus:ring-0">
                        <span>Tampilkan kolom Rekening/Bank di Tanda Terima</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" x-model="showAllSignersInTandaTerima" class="rounded border-slate-300 text-[#001F5B] focus:ring-0">
                        <span>Tampilkan 3 Pejabat (PPTK, PA, Bendahara) di Hal. 2</span>
                    </label>
                </div>

                <div class="space-y-3">
                    <template x-for="(ns, idx) in narasumbers" :key="idx">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 space-y-2.5">
                            <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-slate-200 dark:border-slate-800">
                                <span class="text-xs font-bold text-[#001F5B] dark:text-[#FFC000]" x-text="(jenisPeran || 'Narasumber') + ' #' + (idx + 1)"></span>
                                <button type="button" @click="removeNarasumber(idx)" class="text-rose-500 hover:text-rose-700 text-xs font-semibold">Hapus</button>
                            </div>

                            <div>
                                <select @change="applyMasterToRow(ns, $event.target.value); $event.target.value = ''"
                                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100 py-1.5 pl-3.5 pr-10">
                                    <option value="">-- Ambil dari Master Penerima (Auto PPh 21) --</option>
                                    <template x-for="r in rekananSpjs" :key="'mr-ns-' + idx + '-' + r.id">
                                        <option :value="String(r.id)" x-text="r.nama_rekanan + ' [' + (r.golongan || 'Non-ASN') + ' · ' + (r.has_npwp ? 'Ber-NPWP' : 'Non-NPWP') + ']'"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Golongan / Jabatan</label>
                                <select x-model="ns.golongan"
                                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 pl-3.5 pr-10">
                                    <option value="Eselon I / Setara">Eselon I / Setara</option>
                                    <option value="Eselon II / Setara">Eselon II / Setara</option>
                                    <option value="Eselon III ke bawah / Praktisi">Eselon III ke bawah / Praktisi</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Nama &amp; Gelar</label>
                                    <input type="text" x-model="ns.nama" placeholder="Nama lengkap &amp; gelar"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Instansi / Asal</label>
                                    <input type="text" x-model="ns.instansi" placeholder="Instansi / Lembaga"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">NIP / NIK</label>
                                    <input type="text" x-model="ns.nipNik" placeholder="NIP / NIK"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">NPWP</label>
                                    <input type="text" x-model="ns.npwp" placeholder="NPWP"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Nama Bank</label>
                                    <input type="text" x-model="ns.bank" placeholder="Bank Kalsel / BRI"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Nomor Rekening</label>
                                    <input type="text" x-model="ns.noRek" placeholder="No. Rekening"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Volume</label>
                                    <input type="number" min="1" step="1" x-model.number="ns.volume"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Satuan</label>
                                    <input type="text" x-model="ns.satuan" placeholder="OJ / Orang/Kegiatan"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Honor / Satuan</label>
                                    <input type="number" min="0" step="10000" x-model.number="ns.honorSatuan"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">PPh 21</label>
                                    <select x-model.number="ns.tarifPph"
                                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 pl-3.5 pr-10">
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
                                    <div class="font-semibold text-slate-800 dark:text-slate-100" x-text="'Rp ' + formatRupiah(calcBruto(ns))"></div>
                                </div>
                                <div>
                                    <span class="text-slate-500 dark:text-slate-400">PPh 21:</span>
                                    <div class="font-semibold text-amber-600 dark:text-[#FFC000]" x-text="'Rp ' + formatRupiah(calcPajak(ns))"></div>
                                </div>
                                <div class="text-right">
                                    <span class="text-slate-500 dark:text-slate-400">Bersih:</span>
                                    <div class="font-bold text-emerald-600 dark:text-emerald-400" x-text="'Rp ' + formatRupiah(calcBersih(ns))"></div>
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
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                        <option value="preset">Default: {{ $presets['pptk']['nama'] }}</option>
                        <template x-for="pj in pejabatByRole('pptk')" :key="'pj-ns-pptk-' + pj.id">
                            <option :value="'pejabat:' + pj.id" x-text="pj.nama + (pj.is_default ? ' (Default)' : '')"></option>
                        </template>
                        <template x-for="u in users" :key="'ns-pptk-' + u.id">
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
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                        <option value="preset">Default: {{ $presets['pa']['nama'] }}</option>
                        <template x-for="pj in pejabatByRole('pa')" :key="'pj-ns-pa-' + pj.id">
                            <option :value="'pejabat:' + pj.id" x-text="pj.nama + (pj.is_default ? ' (Default)' : '')"></option>
                        </template>
                        <template x-for="u in users" :key="'ns-pa-' + u.id">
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
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                        <option value="preset">Default: {{ $presets['bendahara']['nama'] }}</option>
                        <template x-for="pj in pejabatByRole('bendahara')" :key="'pj-ns-bend-' + pj.id">
                            <option :value="'pejabat:' + pj.id" x-text="pj.nama + (pj.is_default ? ' (Default)' : '')"></option>
                        </template>
                        <template x-for="u in users" :key="'ns-bend-' + u.id">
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
        <div class="w-full lg:flex-1 min-w-0 flex flex-col items-center gap-4 pb-10 print:block print:gap-0 print:pb-0">
            <!-- Mini Zoom Toolbar (no-print) -->
            <div class="no-print w-full max-w-[297mm] flex flex-wrap items-center justify-between gap-2 px-4 py-2 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                    <span>Pratinjau Kertas A4</span>
                    <span class="px-2 py-0.5 rounded-md bg-blue-50 dark:bg-slate-800 text-[#001F5B] dark:text-[#FFC000] text-[11px] font-semibold">Hal. 1 A4 Portrait &bull; Lampiran A4 Landscape</span>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[#001F5B] dark:text-[#FFC000] font-bold" x-text="Math.round(previewZoom * 100) + '%'"></span>
                </div>
                <div class="inline-flex flex-wrap items-center gap-1">
                    <span class="text-xs text-slate-500 dark:text-slate-400 mr-1">Zoom:</span>
                    <button type="button" @click="stepPreviewZoom(-0.1)" title="Perkecil Pratinjau"
                            class="px-2 py-1 rounded-md text-xs font-bold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">&minus;</button>
                    <button type="button" @click="setPreviewZoom(0.5)"
                            :class="Math.abs(previewZoom - 0.5) < 0.01 ? 'border-transparent bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]' : 'border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000]'"
                            class="px-2.5 py-1 rounded-md text-xs font-semibold border transition-colors">50%</button>
                    <button type="button" @click="setPreviewZoom(0.6)"
                            :class="Math.abs(previewZoom - 0.6) < 0.01 ? 'border-transparent bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]' : 'border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000]'"
                            class="px-2.5 py-1 rounded-md text-xs font-semibold border transition-colors">60%</button>
                    <button type="button" @click="setPreviewZoom(0.75)"
                            :class="Math.abs(previewZoom - 0.75) < 0.01 ? 'border-transparent bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]' : 'border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000]'"
                            class="px-2.5 py-1 rounded-md text-xs font-semibold border transition-colors">75%</button>
                    <button type="button" @click="setPreviewZoom(0.9)"
                            :class="Math.abs(previewZoom - 0.9) < 0.01 ? 'border-transparent bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]' : 'border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000]'"
                            class="px-2.5 py-1 rounded-md text-xs font-semibold border transition-colors">90%</button>
                    <button type="button" @click="setPreviewZoom(1)"
                            :class="Math.abs(previewZoom - 1) < 0.01 ? 'border-transparent bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]' : 'border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000]'"
                            class="px-2.5 py-1 rounded-md text-xs font-semibold border transition-colors">100%</button>
                    <button type="button" @click="stepPreviewZoom(0.1)" title="Perbesar Pratinjau"
                            class="px-2 py-1 rounded-md text-xs font-bold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">+</button>
                </div>
            </div>

            <div class="w-full overflow-x-auto flex flex-col items-center gap-8 print:block print:gap-0 print:pb-0" id="print-area">
                <div class="preview-zoom-wrap flex flex-col items-center gap-8 print:block print:gap-0" :style="'zoom: ' + previewZoom">

            <!-- HALAMAN 1: KUITANSI UTAMA -->
            <div class="f4-portrait kuitansi-page relative text-[11pt]">
                <div class="flex items-center gap-2.5 border-b-[2px] border-black pb-2 mb-3">
                    <img src="{{ asset('images/logotapin.png') }}" alt="Logo" class="w-14 h-auto shrink-0">
                    <div class="text-center flex-1 min-w-0 leading-none">
                        <h1 class="font-bold uppercase text-[#212529]"
                            style="font-family: Arial, Helvetica, sans-serif; font-size: 11pt; letter-spacing: 2px; line-height: 1.2;">
                            PEMERINTAH KABUPATEN TAPIN
                        </h1>
                        <h2 class="font-bold uppercase text-[#212529] whitespace-nowrap"
                            style="font-family: 'Times New Roman', Times, serif; font-size: 11.8pt; display: inline-block; transform: scaleY(1.55); transform-origin: center; margin: 5px 0 6px 0; letter-spacing: -0.2px; line-height: 1;">
                            BADAN PERENCANAAN PEMBANGUNAN, PENELITIAN DAN PENGEMBANGAN
                        </h2>
                        <p class="font-bold text-[#212529]"
                           style="font-family: Arial, Helvetica, sans-serif; font-size: 8.5pt; line-height: 1.25;">
                            Jalan Datu Nuraya RT. 1 Kel. Rangda Malingkung, Kawasan Rantau Baru 71114
                        </p>
                    </div>
                </div>

                <table class="w-full text-[10pt] mb-2.5 leading-tight">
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

                <div class="text-center mb-3">
                    <h3 class="text-xl font-bold inline-block border-b-2 border-black tracking-widest uppercase">KUITANSI</h3>
                </div>

                <table class="w-full text-[10.5pt] mb-2.5 leading-snug">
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
                        <td class="align-top">
                            <div class="text-justify" x-text="keperluan || '-'"></div>
                            <template x-if="narasumbers && narasumbers.length > 0">
                                <table class="w-full mt-1 text-[10pt] leading-snug border-collapse">
                                    <tbody>
                                        <template x-for="(ns, idx) in narasumbers" :key="'kw-ns-' + idx">
                                            <tr :class="idx === narasumbers.length - 1 ? 'border-b border-black' : ''">
                                                <td class="w-3 align-top py-0.5">-</td>
                                                <td class="align-top py-0.5 pr-2">
                                                    <span x-text="(jenisPeran || 'Narasumber') + (narasumbers.length === 1 ? ' 1 orang' : (' ' + (idx + 1) + ' (' + (ns.nama || '-') + ')'))"></span>
                                                    <span x-text="' (' + formatRupiah(ns.honorSatuan) + '*' + (Number(ns.volume) || 0) + ' ' + (ns.satuan === 'OJ' || !ns.satuan ? 'jam' : ns.satuan) + ')'"></span>
                                                </td>
                                                <td class="w-32 align-top py-0.5 whitespace-nowrap">
                                                    <div class="flex justify-between gap-2">
                                                        <span>Rp</span>
                                                        <span class="text-right" x-text="formatRupiah(calcBruto(ns))"></span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="2" class="text-center pt-0.5">Jumlah</td>
                                            <td class="w-32 pt-0.5 whitespace-nowrap">
                                                <div class="flex justify-between gap-2">
                                                    <span>Rp</span>
                                                    <span class="text-right" x-text="formatRupiah(totalBruto)"></span>
                                                </div>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </template>
                        </td>
                    </tr>
                    <tr><td colspan="3" class="h-1"></td></tr>
                    <tr>
                        <td class="align-top">Nama Rekening</td>
                        <td class="align-top">:</td>
                        <td x-text="narasumbers.length === 1 ? (narasumbers[0].nama || '-') : (narasumbers.length + ' Orang ' + (jenisPeran || 'Narasumber') + ' (Daftar Nominatif Terlampir)')"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Nomor Rekening</td>
                        <td class="align-top">:</td>
                        <td x-text="narasumbers.length === 1 ? (narasumbers[0].noRek || '-') : 'Terlampir'"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Nama Bank</td>
                        <td class="align-top">:</td>
                        <td x-text="narasumbers.length === 1 ? (narasumbers[0].bank || '-') : 'Terlampir'"></td>
                    </tr>
                    <tr>
                        <td class="align-top">NPWP</td>
                        <td class="align-top">:</td>
                        <td x-text="narasumbers.length === 1 ? (narasumbers[0].npwp || '-') : 'Terlampir'"></td>
                    </tr>
                    <tr>
                        <td class="align-top">NIK</td>
                        <td class="align-top">:</td>
                        <td x-text="narasumbers.length === 1 ? (narasumbers[0].nipNik || '-') : 'Terlampir'"></td>
                    </tr>
                </table>

                <div class="flex justify-start">
                    <div class="flex items-center min-w-[250px] px-3 py-2.5"
                         style="background-color: #C5C6C6; border: 1px solid #000000; -webkit-print-color-adjust: exact; print-color-adjust: exact; color: #212529;">
                        <span class="italic mr-2" style="font-size: 13pt;">Terbilang</span>
                        <span class="italic font-bold mr-2" style="font-size: 13pt;">:</span>
                        <span class="italic font-bold mr-1.5" style="font-size: 13pt;">Rp.</span>
                        <span class="italic font-bold" style="font-size: 13pt;" x-text="formatRupiah(totalBruto)"></span>
                    </div>
                </div>

                <div class="flex justify-between items-end gap-4 mt-3 mb-4">
                    <div class="text-[10pt] leading-snug min-w-[270px]">
                        <p class="mb-1">Potongan Pajak :</p>
                        <table class="border-collapse text-[10pt] leading-snug">
                            <tbody>
                                <tr>
                                    <td class="w-4 text-center">*</td>
                                    <td class="w-32 pr-2">PPN</td>
                                    <td class="w-3 text-center">:</td>
                                    <td class="w-32 pl-2">
                                        <div class="flex justify-between gap-2">
                                            <span>Rp</span>
                                            <span class="text-right" x-text="formatRpDash(buildRincianPajak().ppn)"></span>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-center">*</td>
                                    <td class="pr-2">PPh Pasal 21</td>
                                    <td class="text-center">:</td>
                                    <td class="pl-2">
                                        <div class="flex justify-between gap-2">
                                            <span>Rp</span>
                                            <span class="text-right" x-text="formatRpDash(buildRincianPajak().pph21)"></span>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-center">*</td>
                                    <td class="pr-2">PPh Pasal 22</td>
                                    <td class="text-center">:</td>
                                    <td class="pl-2">
                                        <div class="flex justify-between gap-2">
                                            <span>Rp</span>
                                            <span class="text-right" x-text="formatRpDash(buildRincianPajak().pph22)"></span>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-center">*</td>
                                    <td class="pr-2">PPh Pasal 23</td>
                                    <td class="text-center">:</td>
                                    <td class="pl-2">
                                        <div class="flex justify-between gap-2">
                                            <span>Rp</span>
                                            <span class="text-right" x-text="formatRpDash(buildRincianPajak().pph23)"></span>
                                        </div>
                                    </td>
                                </tr>
                                <template x-if="Number(buildRincianPajak().pb1 || 0) > 0">
                                    <tr>
                                        <td class="text-center">*</td>
                                        <td class="pr-2">PB1 (Restoran)</td>
                                        <td class="text-center">:</td>
                                        <td class="pl-2">
                                            <div class="flex justify-between gap-2">
                                                <span>Rp</span>
                                                <span class="text-right" x-text="formatRpDash(buildRincianPajak().pb1)"></span>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                                <tr>
                                    <td colspan="2" class="pt-2 pr-2 font-bold uppercase">JUMLAH BERSIH</td>
                                    <td class="pt-2 text-center font-bold">:</td>
                                    <td class="pt-2 pl-2 font-bold">
                                        <div class="flex justify-between gap-2">
                                            <span>Rp</span>
                                            <span class="text-right font-bold" x-text="formatRupiah(totalBersih)"></span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="border border-black p-2.5 w-60 text-[9.5pt] text-center shrink-0">
                        <p class="mb-3">Telah diperiksa oleh PPK-SKPD</p>
                        <p class="text-left mb-5">Tanggal : .................................</p>
                        <p class="text-left">Paraf &nbsp; :</p>
                    </div>
                </div>

                <div class="kuitansi-ttd-box border border-black w-full text-center text-[10pt]">
                    <div class="kuitansi-ttd-row flex">
                        <div class="kuitansi-ttd-cell w-1/2 py-3 px-2 border-r border-black flex flex-col justify-between">
                            <div>
                                <p>Mengetahui</p>
                                <p>Pejabat Pelaksana Teknis Kegiatan,</p>
                            </div>
                            <div>
                                <p class="font-bold underline decoration-1 underline-offset-2" x-text="signers.pptkNama || '-'"></p>
                                <p x-text="formatNip(signers.pptkNip)"></p>
                            </div>
                        </div>
                        <div class="kuitansi-ttd-cell w-1/2 py-3 px-2 flex flex-col justify-between">
                            <div>
                                <p>Rantau, <span x-text="formatTanggal(tglKuitansi)"></span></p>
                                <p>Yang Menerima :</p>
                            </div>
                            <div>
                                <p class="font-bold underline decoration-1 underline-offset-2" x-text="narasumbers.length === 1 ? (narasumbers[0].nama || '-') : 'Daftar Penerima Terlampir'"></p>
                                <template x-if="narasumbers.length === 1 && narasumbers[0].nipNik">
                                    <p x-text="formatNip(narasumbers[0].nipNik)"></p>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div class="kuitansi-ttd-row flex border-t border-black">
                        <div class="kuitansi-ttd-cell w-1/2 py-3 px-1.5 border-r border-black flex flex-col justify-between">
                            <div>
                                <p>Mengetahui / Menyetujui :</p>
                                <p>Pengguna Anggaran,</p>
                            </div>
                            <div>
                                <p class="font-bold underline decoration-1 underline-offset-2 whitespace-nowrap" style="font-size: 9pt; letter-spacing: -0.15px; white-space: nowrap;" x-text="signers.paNama || '-'"></p>
                                <template x-if="signers.paPangkat">
                                    <p x-text="signers.paPangkat"></p>
                                </template>
                                <p x-text="formatNip(signers.paNip)"></p>
                            </div>
                        </div>
                        <div class="kuitansi-ttd-cell w-1/2 py-3 px-2 flex flex-col justify-between">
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

            <!-- HALAMAN 2: DAFTAR NOMINATIF & TANDA TERIMA HONORARIUM NARASUMBER -->
            <div class="f4-landscape relative mt-10 print:mt-0 page-break text-[9.5pt]">
                <div class="text-center font-bold mb-4 mt-0.5 leading-snug">
                    <div class="text-[10.5pt] uppercase">TANDA TERIMA BELANJA HONORARIUM NARASUMBER ATAU PEMBAHAS, MODERATOR, PEMBAWA ACARA, DAN PANITIA</div>
                    <div class="text-[10.5pt] uppercase" x-text="'UNTUK ' + (jenisPeran || 'NARASUMBER').toUpperCase()"></div>
                    <div class="text-[10pt] mt-0.5"
                         x-text="((judulKegiatan || selectedSubKegiatan || '-').trim().toLowerCase().startsWith('kegiatan ') ? (judulKegiatan || selectedSubKegiatan || '-') : ('Kegiatan ' + (judulKegiatan || selectedSubKegiatan || '-')))"></div>
                </div>

                <table class="lampiran-table border border-black mb-4"
                       :class="showRekeningInTandaTerima ? 'text-[8pt] leading-tight' : 'text-[8.5pt] leading-snug'">
                    <thead>
                        <tr class="text-center bg-white">
                            <th class="border border-black px-0.5 py-1.5 font-bold uppercase" :style="showRekeningInTandaTerima ? 'width: 3.5%;' : 'width: 3.5%;'">No.</th>
                            <th class="border border-black px-1 py-1.5 font-bold uppercase" :style="showRekeningInTandaTerima ? 'width: 11.5%;' : 'width: 17%;'">N A M A</th>
                            <th class="border border-black px-1 py-1.5 font-bold uppercase" :style="showRekeningInTandaTerima ? 'width: 11%;' : 'width: 17.5%;'">INSTANSI / JABATAN</th>
                            <th class="border border-black px-1 py-1.5 font-bold uppercase" :style="showRekeningInTandaTerima ? 'width: 9.5%;' : 'width: 10.5%;'">HONORARIUM</th>
                            <th class="border border-black px-1 py-1.5 font-bold uppercase" :style="showRekeningInTandaTerima ? 'width: 8.5%;' : 'width: 9.5%;'">HONOR PER JAM</th>
                            <th class="border border-black px-0.5 py-1.5 font-bold uppercase" :style="showRekeningInTandaTerima ? 'width: 7%;' : 'width: 7%;'">JUMLAH JAM</th>
                            <th class="border border-black px-1 py-1.5 font-bold uppercase" :style="showRekeningInTandaTerima ? 'width: 8.5%;' : 'width: 9.5%;'">JUMLAH</th>
                            <th class="border border-black px-1 py-1.5 font-bold uppercase" :style="showRekeningInTandaTerima ? 'width: 8%;' : 'width: 8.5%;'">PPh (21)</th>
                            <th class="border border-black px-1 py-1.5 font-bold uppercase" :style="showRekeningInTandaTerima ? 'width: 9%;' : 'width: 9.5%;'">JUMLAH DITERIMA</th>
                            <template x-if="showRekeningInTandaTerima">
                                <th class="border border-black px-1 py-1.5 font-bold uppercase" style="width: 16.5%;">NOMOR REKENING / NAMA BANK</th>
                            </template>
                            <th class="border border-black px-1 py-1.5 font-bold uppercase" :style="showRekeningInTandaTerima ? 'width: 7%;' : 'width: 7.5%;'">Tanda Tangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(ns, idx) in narasumbers" :key="'row-' + idx">
                            <tr>
                                <td class="border border-black px-1 py-1.5 text-center align-middle" x-text="(idx + 1) + '.'"></td>
                                <td class="border border-black px-1.5 py-1.5 align-middle break-words" x-text="ns.nama || '-'"></td>
                                <td class="border border-black px-1.5 py-1.5 text-center align-middle break-words" x-text="ns.instansi || '-'"></td>
                                <td class="border border-black px-1 py-1.5 text-center align-middle uppercase text-[8pt]" style="overflow-wrap: normal;" x-text="jenisPeran || 'NARASUMBER'"></td>
                                <td class="border border-black px-1 py-1.5 align-middle whitespace-nowrap">
                                    <div class="flex justify-between gap-0.5">
                                        <span>Rp</span>
                                        <span class="text-right" x-text="formatRupiah(ns.honorSatuan)"></span>
                                    </div>
                                </td>
                                <td class="border border-black px-1 py-1.5 text-center align-middle" x-text="Number(ns.volume) || 0"></td>
                                <td class="border border-black px-1 py-1.5 align-middle whitespace-nowrap">
                                    <div class="flex justify-between gap-0.5">
                                        <span>Rp</span>
                                        <span class="text-right" x-text="formatRupiah(calcBruto(ns))"></span>
                                    </div>
                                </td>
                                <td class="border border-black px-1 py-1.5 align-middle whitespace-nowrap">
                                    <div class="flex justify-between gap-0.5">
                                        <span>Rp</span>
                                        <span class="text-right" x-text="formatRpDash(calcPajak(ns))"></span>
                                    </div>
                                </td>
                                <td class="border border-black px-1 py-1.5 align-middle whitespace-nowrap">
                                    <div class="flex justify-between gap-0.5">
                                        <span>Rp</span>
                                        <span class="text-right" x-text="formatRupiah(calcBersih(ns))"></span>
                                    </div>
                                </td>
                                <template x-if="showRekeningInTandaTerima">
                                    <td class="border border-black px-1 py-1 align-top">
                                        <table class="w-full border-collapse text-[7.5pt] leading-tight">
                                            <tr><td class="w-11 align-top whitespace-nowrap">No. Rek</td><td class="w-2 align-top">:</td><td class="align-top break-all" x-text="ns.noRek || '-'"></td></tr>
                                            <tr><td class="align-top whitespace-nowrap">Bank</td><td class="align-top">:</td><td class="align-top break-words" x-text="ns.bank || '-'"></td></tr>
                                            <tr><td class="align-top whitespace-nowrap">a.n.</td><td class="align-top">:</td><td class="align-top break-words" x-text="ns.nama || '-'"></td></tr>
                                            <tr><td class="align-top whitespace-nowrap">NPWP</td><td class="align-top">:</td><td class="align-top break-all" x-text="ns.npwp || '-'"></td></tr>
                                            <tr><td class="align-top whitespace-nowrap">NIK</td><td class="align-top">:</td><td class="align-top break-all" x-text="ns.nipNik || '-'"></td></tr>
                                        </table>
                                    </td>
                                </template>
                                <td class="border border-black px-1.5 py-1.5 align-middle text-left" style="height: 54px; min-height: 54px;">
                                    <span x-text="(idx + 1) + '.'"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot>
                        <tr class="font-bold">
                            <td colspan="6" class="border border-black px-1.5 py-1.5 text-center uppercase">TOTAL</td>
                            <td class="border border-black px-1.5 py-1.5 whitespace-nowrap">
                                <div class="flex justify-between gap-1">
                                    <span>Rp</span>
                                    <span class="text-right" x-text="formatRupiah(totalBruto)"></span>
                                </div>
                            </td>
                            <td class="border border-black px-1.5 py-1.5 whitespace-nowrap">
                                <div class="flex justify-between gap-1">
                                    <span>Rp</span>
                                    <span class="text-right" x-text="formatRpDash(totalPajak)"></span>
                                </div>
                            </td>
                            <td class="border border-black px-1.5 py-1.5 whitespace-nowrap">
                                <div class="flex justify-between gap-1">
                                    <span>Rp</span>
                                    <span class="text-right" x-text="formatRupiah(totalBersih)"></span>
                                </div>
                            </td>
                            <td :colspan="showRekeningInTandaTerima ? 2 : 1" class="border border-black px-1 py-1.5"></td>
                        </tr>
                    </tfoot>
                </table>

                <template x-if="!showAllSignersInTandaTerima">
                    <div class="pt-4">
                        <div class="w-72 ml-16 text-center text-[10pt]">
                            <p>Mengetahui :</p>
                            <p class="mb-14">PPTK</p>
                            <p class="font-bold underline decoration-1 underline-offset-2 whitespace-nowrap" x-text="signers.pptkNama || '-'"></p>
                            <p x-text="formatNip(signers.pptkNip)"></p>
                        </div>
                    </div>
                </template>

                <template x-if="showAllSignersInTandaTerima">
                    <div class="grid gap-2 pt-4 text-center text-[9.5pt]" style="grid-template-columns: 1fr 1.55fr 1fr;">
                        <div>
                            <p>Mengetahui,</p>
                            <p class="mb-14">Pejabat Pelaksana Teknis Kegiatan,</p>
                            <p class="font-bold underline decoration-1 underline-offset-2 whitespace-nowrap" style="font-size: 9.5pt; white-space: nowrap;" x-text="signers.pptkNama || '-'"></p>
                            <p x-text="formatNip(signers.pptkNip)"></p>
                        </div>
                        <div>
                            <p>Menyetujui,</p>
                            <p class="mb-14">Pengguna Anggaran,</p>
                            <p class="font-bold underline decoration-1 underline-offset-2 whitespace-nowrap" style="font-size: 9.5pt; white-space: nowrap;" x-text="signers.paNama || '-'"></p>
                            <p x-text="formatNip(signers.paNip)"></p>
                        </div>
                        <div>
                            <p>Rantau, <span x-text="formatTanggal(tglKuitansi)"></span></p>
                            <p class="mb-14">Bendahara Pengeluaran,</p>
                            <p class="font-bold underline decoration-1 underline-offset-2 whitespace-nowrap" style="font-size: 9.5pt; white-space: nowrap;" x-text="signers.bendaharaNama || '-'"></p>
                            <p x-text="formatNip(signers.bendaharaNip)"></p>
                        </div>
                    </div>
                </template>
            </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
