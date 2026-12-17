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

            /* Sembunyikan seluruh chrome layout, drawer mobile, & panel form tanpa merusak alur cetak multi-halaman */
            aside, header, nav, .no-print, body > div.fixed {
                display: none !important;
            }

            /* Lepaskan pembatas flex/scroll dari layouts/app.blade.php agar print multi-page tidak terpotong */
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
            'id' => 'preset_makan_minum',
            'program' => '5.01.01 PENUNJANG URUSAN PEMERINTAHAN DAERAH KABUPATEN/KOTA',
            'kegiatan' => '5.01.01.2.06 Administrasi Umum Perangkat Daerah',
            'sub_kegiatan' => '5.01.01.2.06.0009 Penyelenggaraan Rapat Koordinasi dan Konsultasi SKPD',
            'nama' => 'Belanja Makanan dan Minuman Rapat',
            'kode' => '5.1.02.01.001.00052',
            'rincian_items' => [],
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3 no-print">
            <h2 class="text-base sm:text-lg font-bold text-[#001F5B] dark:text-[#FFC000]">
                Template Kuitansi SPJ Makan &amp; Minum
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
        window.spjMakanMinumApp = function () {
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
            const masterRekananStoreUrl = @json(route('master_spj.rekanan.store'));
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
                selectedMasterRekananId: '',
                masterRekananInfo: '',
                savingMasterRekanan: false,

                onlyRelevantTrx: false,
                selectedTransaksiId: initialTrxId ? String(initialTrxId) : '',

                selectedKegiatan: '',
                selectedSubKegiatan: '',
                selectedRkaId: '',

                program: fallbackPreset.program,
                rekBelanja: fallbackPreset.nama,
                kodeRekening: fallbackPreset.kode,

                namaPenyedia: 'RM. Selera Rasa',
                namaPemilik: 'Hj. Rusminah',
                namaBank: 'Bank Kalsel',
                nomorRek: '0060328002692',

                noNota: '001/NOTA/VII/{{ date("Y") }}',
                tglKuitansi: new Date().toISOString().split('T')[0],
                keperluan: 'Pembayaran Belanja Makanan dan Minuman Rapat Koordinasi pada Bappelitbang Kabupaten Tapin dengan rincian terlampir',

                items: [
                    { uraian: 'Nasi Kotak (Makan Siang Rapat)', volume: 40, satuan: 'Kotak', harga: 35000 },
                    { uraian: 'Kudapan / Snack Box', volume: 40, satuan: 'Kotak', harga: 15000 },
                ],

                taxMode: 'include',
                tarifPb1: 0,
                tarifPph23: 2,
                tarifPpn: 0,
                tarifPph22: 0,

                spjImages: [],
                imageGridCols: 2,
                judulLampiranFoto: 'DOKUMENTASI KEGIATAN',
                photoLayout: '2_col_4',
                photoFitMode: 'cover',
                isDraggingPhoto: false,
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
                        String(r.kode || '').startsWith('5.1.02.01.001.00052')
                        || String(r.nama || '').toLowerCase().includes('makanan dan minuman')
                    ) || this.rkas[0];
                    if (preferred) {
                        this.selectRkaRecord(preferred);
                    }
                },

                get filteredTransaksis() {
                    if (!this.onlyRelevantTrx) return this.transaksis;
                    return this.transaksis.filter(t => {
                        if (t.template_spj === 'spj') return true;
                        const k = String(t.kode || t.rka?.kode || '').toLowerCase();
                        const n = String(t.rka?.nama || t.uraian || '').toLowerCase();
                        return k.startsWith('5.1.02.01.001.00052') || n.includes('makanan dan minuman') || n.includes('konsumsi');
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
                    if (reks[0]) {
                        this.selectRkaRecord(reks[0]);
                    }
                },

                onSubKegiatanChange() {
                    const reks = this.rekeningOptions;
                    if (reks[0]) {
                        this.selectRkaRecord(reks[0]);
                    }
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
                    if (matchedRka) {
                        this.selectRkaRecord(matchedRka);
                    }
                    if (trx.tanggal) {
                        this.tglKuitansi = trx.tanggal;
                    }
                    if (trx.uraian) {
                        this.keperluan = trx.uraian;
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

                    const sshUsage = Array.isArray(trx.ssh_usage) ? trx.ssh_usage.filter(u => u && (Number(u.volume) > 0 || Number(u.harga_satuan) > 0 || Number(u.subtotal) > 0)) : [];
                    const rkaItems = Array.isArray(matchedRka?.rincian_items) ? matchedRka.rincian_items : [];

                    if (sshUsage.length > 0) {
                        this.items = sshUsage.map(u => {
                            const rkaComp = (u.item_index !== null && u.item_index !== undefined && u.item_index !== '')
                                ? rkaItems[Number(u.item_index)]
                                : null;
                            const kelompok = String(u.kelompok || rkaComp?.kelompok || '').trim();
                            const baseUraian = String(u.uraian || rkaComp?.uraian || '').trim();
                            const spec = String(u.spesifikasi || rkaComp?.spesifikasi || '').trim();
                            let label = baseUraian || spec || 'Belanja Makan & Minum';
                            if (baseUraian && spec && !baseUraian.toLowerCase().includes(spec.toLowerCase())) {
                                label = `${baseUraian} - ${spec}`;
                            }
                            if (kelompok) {
                                label = `[${kelompok}] ${label}`;
                            }
                            const vol = Number(u.volume) > 0 ? Number(u.volume) : 1;
                            const harga = Math.round(Number(u.harga_satuan) || (Number(u.subtotal) > 0 ? Number(u.subtotal) / vol : 0));
                            return {
                                uraian: label,
                                volume: vol,
                                satuan: u.satuan || rkaComp?.satuan || 'Kotak',
                                harga,
                            };
                        });
                        this.draftStatus = `${this.items.length} rincian item diisi otomatis dari SSH/SBU Kartu Kendali.`;
                        this.draftStatusType = 'success';
                        return;
                    }

                    const nominal = Math.round(Number(trx.jumlah) || 0);
                    if (nominal > 0) {
                        const firstMatchedSsh = rkaItems.find(it => Number(it.harga_satuan) > 0 && nominal % Math.round(Number(it.harga_satuan)) === 0);
                        if (firstMatchedSsh) {
                            const hrg = Math.round(Number(firstMatchedSsh.harga_satuan));
                            const grp = String(firstMatchedSsh.kelompok || '').trim();
                            const baseLabel = firstMatchedSsh.spesifikasi || firstMatchedSsh.uraian || trx.uraian || 'Belanja Makan & Minum';
                            this.items = [{
                                uraian: grp ? `[${grp}] ${baseLabel}` : baseLabel,
                                volume: Math.max(1, Math.round(nominal / hrg)),
                                satuan: firstMatchedSsh.satuan || 'Kotak',
                                harga: hrg,
                            }];
                        } else {
                            this.items = [{
                                uraian: (trx.uraian || 'Belanja Makanan dan Minuman').split('\n')[0].slice(0, 140),
                                volume: 1,
                                satuan: 'Paket',
                                harga: nominal,
                            }];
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
                        namaPenyedia: this.namaPenyedia,
                        namaPemilik: this.namaPemilik,
                        namaBank: this.namaBank,
                        nomorRek: this.nomorRek,
                        noNota: this.noNota,
                        tglKuitansi: this.tglKuitansi,
                        keperluan: this.keperluan,
                        items: (this.items || []).map(it => ({
                            uraian: it.uraian ?? '',
                            volume: Number(it.volume) || 1,
                            satuan: it.satuan ?? 'Kotak',
                            harga: Number(it.harga) || 0,
                        })),
                        taxMode: this.taxMode,
                        tarifPb1: Number(this.tarifPb1) || 0,
                        tarifPph23: Number(this.tarifPph23) || 0,
                        tarifPpn: Number(this.tarifPpn) || 0,
                        tarifPph22: Number(this.tarifPph22) || 0,
                        imageGridCols: Number(this.imageGridCols) || 2,
                        judulLampiranFoto: this.judulLampiranFoto || 'DOKUMENTASI KEGIATAN',
                        photoLayout: this.photoLayout || '2_col_4',
                        photoFitMode: this.photoFitMode || 'cover',
                        signers: { ...this.signers },
                    };
                },

                hydrateDraftPayload(p) {
                    if (!p || typeof p !== 'object') return;
                    const fields = [
                        'program', 'selectedKegiatan', 'selectedSubKegiatan', 'selectedRkaId',
                        'rekBelanja', 'kodeRekening', 'namaPenyedia', 'namaPemilik', 'namaBank',
                        'nomorRek', 'noNota', 'tglKuitansi', 'keperluan', 'taxMode',
                        'tarifPb1', 'tarifPph23', 'tarifPpn', 'tarifPph22', 'imageGridCols',
                        'judulLampiranFoto', 'photoLayout', 'photoFitMode',
                    ];
                    fields.forEach(k => {
                        if (p[k] !== undefined && p[k] !== null) {
                            this[k] = p[k];
                        }
                    });
                    if (Array.isArray(p.items) && p.items.length > 0) {
                        this.items = p.items.map(it => ({
                            uraian: it.uraian ?? '',
                            volume: Number(it.volume) || 1,
                            satuan: it.satuan ?? 'Kotak',
                            harga: Number(it.harga) || 0,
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
                        pph21: 0,
                        pph22: Math.round(Number(this.nilaiPph22) || 0),
                        pph23: Math.round(Number(this.nilaiPph23) || 0),
                        ppn: Math.round(Number(this.nilaiPpn) || 0),
                        pb1: Math.round(Number(this.nilaiPb1) || 0),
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
                                template_spj: 'spj',
                                nomor_spj: this.noNota || null,
                                tanggal_spj: this.tglKuitansi || null,
                                kode_rekening: this.kodeRekening || null,
                                sub_kegiatan: this.selectedSubKegiatan || null,
                                perihal: this.keperluan || null,
                                nama_penerima: this.namaPenyedia || this.namaPemilik || null,
                                total_bruto: Math.round(Number(this.totalBruto) || 0),
                                total_pajak: Math.round(Number(this.totalPajakDipungut) || 0),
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

                pejabatByRole(role) {
                    return (this.pejabatSpjs || []).filter(p => p.peran === role);
                },

                applyMasterRekanan() {
                    const r = (this.rekananSpjs || []).find(x => String(x.id) === String(this.selectedMasterRekananId));
                    if (!r) { this.masterRekananInfo = ''; return; }
                    this.namaPenyedia = r.nama_rekanan || this.namaPenyedia;
                    this.namaPemilik = r.nama_pimpinan || r.nama_rekanan || this.namaPemilik;
                    this.namaBank = r.nama_bank || 'Bank Kalsel';
                    this.nomorRek = r.nomor_rekening || '';
                    if (Number(this.tarifPph23) > 0) {
                        this.tarifPph23 = r.has_npwp ? 2 : 4;
                    }
                    if (Number(this.tarifPph22) > 0) {
                        this.tarifPph22 = r.has_npwp ? 1.5 : 3;
                    }
                    this.masterRekananInfo = r.has_npwp
                        ? `Ber-NPWP (${r.npwp || '-'}) — tarif PPh otomatis disesuaikan (PPh 23 2%).`
                        : 'Non-NPWP — tarif PPh otomatis disesuaikan (PPh 23 4%).';
                },

                async simpanKeMasterRekanan() {
                    const nama = String(this.namaPenyedia || '').trim();
                    if (!nama) { alert('Isi Nama Penyedia terlebih dahulu.'); return; }
                    this.savingMasterRekanan = true;
                    try {
                        const res = await fetch(masterRekananStoreUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({
                                kategori: 'Catering / Konsumsi',
                                nama_rekanan: nama,
                                nama_pimpinan: this.namaPemilik || null,
                                golongan: 'Non-ASN',
                                has_npwp: Number(this.tarifPph23) !== 4,
                                nama_bank: this.namaBank || 'Bank Kalsel',
                                nomor_rekening: this.nomorRek || null,
                            }),
                        });
                        const json = await res.json().catch(() => ({}));
                        if (res.ok && json.success && json.data) {
                            this.rekananSpjs.push(json.data);
                            this.selectedMasterRekananId = String(json.data.id);
                            this.masterRekananInfo = `"${json.data.nama_rekanan}" berhasil disimpan ke Master Rekanan.`;
                        } else {
                            alert(json.message || 'Gagal menyimpan ke Master Rekanan.');
                        }
                    } catch (e) {
                        alert('Terjadi kesalahan jaringan.');
                    } finally {
                        this.savingMasterRekanan = false;
                    }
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

                addItem() {
                    this.items.push({ uraian: '', volume: 1, satuan: 'Kotak', harga: 0 });
                },

                removeItem(index) {
                    if (this.items.length <= 1) {
                        alert('Minimal harus ada 1 item belanja.');
                        return;
                    }
                    this.items.splice(index, 1);
                },

                processImageFiles(files) {
                    if (!files || !files.length) return;
                    Array.from(files).forEach(file => {
                        if (!file.type || !file.type.startsWith('image/')) return;
                        const reader = new FileReader();
                        reader.onload = (e) => {
                            this.spjImages.push({
                                id: 'img_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7),
                                url: e.target.result,
                                caption: file.name.replace(/\.[^/.]+$/, '') || 'Dokumentasi Kegiatan',
                            });
                        };
                        reader.readAsDataURL(file);
                    });
                },

                handleImageUpload(event) {
                    this.processImageFiles(event.target?.files);
                    if (event.target) event.target.value = '';
                },

                handleImageDrop(event) {
                    this.isDraggingPhoto = false;
                    this.processImageFiles(event.dataTransfer?.files);
                },

                moveImage(index, delta) {
                    const target = index + delta;
                    if (target < 0 || target >= this.spjImages.length) return;
                    const list = [...this.spjImages];
                    const [moved] = list.splice(index, 1);
                    list.splice(target, 0, moved);
                    this.spjImages = list;
                },

                removeImage(id) {
                    this.spjImages = this.spjImages.filter(img => img.id !== id);
                },

                clearAllImages() {
                    if (this.spjImages.length === 0) return;
                    if (!confirm('Hapus semua foto dokumentasi yang sudah diunggah?')) return;
                    this.spjImages = [];
                },

                get photoPages() {
                    const imgs = this.spjImages || [];
                    if (imgs.length === 0) return [];
                    const perPage = this.photoLayout === '1_col_2' ? 2 : (this.photoLayout === '2_col_6' ? 6 : 4);
                    const pages = [];
                    for (let i = 0; i < imgs.length; i += perPage) {
                        pages.push(imgs.slice(i, i + perPage));
                    }
                    return pages;
                },

                applyTaxPreset(preset) {
                    if (preset === 'katering_npwp') {
                        this.tarifPb1 = 0; this.tarifPph23 = 2; this.tarifPpn = 0; this.tarifPph22 = 0;
                    } else if (preset === 'katering_non_npwp') {
                        this.tarifPb1 = 0; this.tarifPph23 = 4; this.tarifPpn = 0; this.tarifPph22 = 0;
                    } else if (preset === 'restoran_pb1') {
                        this.tarifPb1 = 10; this.tarifPph23 = 0; this.tarifPpn = 0; this.tarifPph22 = 0;
                    } else if (preset === 'bebas') {
                        this.tarifPb1 = 0; this.tarifPph23 = 0; this.tarifPpn = 0; this.tarifPph22 = 0;
                    }
                },

                get subtotalItems() {
                    return this.items.reduce((sum, it) => sum + ((Number(it.volume) || 0) * (Number(it.harga) || 0)), 0);
                },

                get nilaiDpp() {
                    const sub = Math.round(this.subtotalItems);
                    if (this.taxMode === 'exclude') return sub;
                    const addRate = (Number(this.tarifPb1) || 0) + (Number(this.tarifPpn) || 0);
                    return addRate > 0 ? Math.round(sub / (1 + addRate / 100)) : sub;
                },

                get nilaiPb1() {
                    const r = Number(this.tarifPb1) || 0;
                    if (r <= 0) return 0;
                    const sub = Math.round(this.subtotalItems);
                    if (this.taxMode === 'include' && (Number(this.tarifPpn) || 0) <= 0) {
                        return Math.max(0, sub - this.nilaiDpp);
                    }
                    return Math.round(this.nilaiDpp * (r / 100));
                },

                get nilaiPpn() {
                    const r = Number(this.tarifPpn) || 0;
                    if (r <= 0) return 0;
                    const sub = Math.round(this.subtotalItems);
                    if (this.taxMode === 'include') {
                        return Math.max(0, sub - this.nilaiDpp - this.nilaiPb1);
                    }
                    return Math.round(this.nilaiDpp * (r / 100));
                },

                get nilaiPph23() {
                    const r = Number(this.tarifPph23) || 0;
                    return r > 0 ? Math.round(this.nilaiDpp * (r / 100)) : 0;
                },

                get nilaiPph22() {
                    const r = Number(this.tarifPph22) || 0;
                    return r > 0 ? Math.round(this.nilaiDpp * (r / 100)) : 0;
                },

                get totalPajakDipungut() {
                    return this.nilaiPb1 + this.nilaiPpn + this.nilaiPph23 + this.nilaiPph22;
                },

                get totalBruto() {
                    if (this.taxMode === 'include') return Math.round(this.subtotalItems);
                    return this.nilaiDpp + this.nilaiPb1 + this.nilaiPpn;
                },

                get totalBersih() {
                    return Math.max(0, this.nilaiDpp - this.nilaiPph23 - this.nilaiPph22);
                },

                get totalBrutoTerbilang() {
                    const t = Math.round(this.totalBruto);
                    return t > 0 ? (terbilang(t).trim() + ' Rupiah') : '-';
                },

                get totalBelanja() {
                    return this.totalBruto;
                },

                get totalTerbilang() {
                    return this.totalBrutoTerbilang;
                },

                get bkuSubKegCode() {
                    const txt = String(this.selectedSubKegiatan || '').trim();
                    if (!txt) return '06.0009';
                    const parts = txt.split(' ')[0].split('.');
                    return parts.length >= 2 ? parts.slice(-2).join('.') : (parts[0] || '06.0009');
                },

                formatRupiah(angka) {
                    return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(Number(angka) || 0);
                },

                formatRpDash(val) {
                    const n = Math.round(Number(val) || 0);
                    return n > 0 ? this.formatRupiah(n) : '-';
                },

                formatNip(val) {
                    const clean = String(val || '-').trim();
                    return clean.toUpperCase().startsWith('NIP') ? clean : ('NIP ' + clean);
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
                    if (!this.noNota || !this.tglKuitansi) {
                        alert('Mohon isi Nomor Nota/Kwitansi dan Tanggal Kwitansi sebelum mencetak!');
                        return;
                    }
                    this.printing = true;
                    document.title = 'Kwitansi SPJ Makan & Minum - ' + this.noNota;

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
                                nomor_surat: this.noNota,
                                perihal: 'Kwitansi SPJ Makan & Minum: ' + String(this.keperluan || '').substring(0, 80),
                                tanggal_surat: this.tglKuitansi,
                                pengirim: this.signers.bendaharaNama || 'Bendahara Pengeluaran',
                                status: 'Keluar',
                            }),
                        });

                        if (!response.ok) {
                            alert('Data surat tidak tersimpan (kemungkinan Nomor Nota sudah tercatat), melanjutkan proses cetak.');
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

    <div x-data="spjMakanMinumApp()" x-init="init()"
         class="py-4 flex flex-col lg:flex-row gap-6 items-start max-w-full px-2 sm:px-4 lg:px-6">

        <!-- PANEL KIRI: FORM INPUT TERSTRUKTUR -->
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

            <!-- 1. Sumber Data Otomatis (Kartu Kendali) -->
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
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <template x-for="k in kegiatanOptions" :key="k">
                            <option :value="k" x-text="k"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Sub Kegiatan</label>
                    <select x-model="selectedSubKegiatan" @change="onSubKegiatanChange()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <template x-for="sk in subKegiatanOptions" :key="sk">
                            <option :value="sk" x-text="sk"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Rekening Belanja</label>
                    <select x-model="selectedRkaId" @change="onRekeningChange()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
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

            <!-- 3. Penyedia / Rekening Penerima -->
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Penyedia / Rekening Penerima</h4>
                    <button type="button" @click="simpanKeMasterRekanan()" :disabled="savingMasterRekanan"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 hover:opacity-85 disabled:opacity-50">
                        <span x-text="savingMasterRekanan ? 'Menyimpan...' : '+ Simpan ke Master Rekanan'"></span>
                    </button>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Ambil dari Master Rekanan / Penerima</label>
                    <select x-model="selectedMasterRekananId" @change="applyMasterRekanan()"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                        <option value="">-- Pilih Rekanan dari Master (Opsional) --</option>
                        <template x-for="r in rekananSpjs" :key="'rek-' + r.id">
                            <option :value="String(r.id)" x-text="r.nama_rekanan + ' [' + r.kategori + ' · ' + (r.has_npwp ? 'Ber-NPWP' : 'Non-NPWP') + ']'"></option>
                        </template>
                    </select>
                    <p x-show="masterRekananInfo" x-text="masterRekananInfo" class="mt-1 text-[11px] font-medium text-emerald-700 dark:text-emerald-400"></p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Nama Penyedia / Catering</label>
                        <input type="text" x-model="namaPenyedia" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Nama Pimpinan / Pemilik</label>
                        <input type="text" x-model="namaPemilik" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Nama Bank</label>
                        <input type="text" x-model="namaBank" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Nomor Rekening</label>
                        <input type="text" x-model="nomorRek" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                </div>
            </div>

            <hr class="border-slate-200 dark:border-slate-800">

            <!-- 4. Detail Kwitansi & Keperluan -->
            <div class="space-y-3">
                <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Detail Kwitansi &amp; Keperluan</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Nomor Nota / Kwitansi</label>
                        <input type="text" x-model="noNota" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tanggal Kwitansi</label>
                        <input type="date" x-model="tglKuitansi" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Keperluan Konsumsi Kegiatan</label>
                    <textarea x-model="keperluan" rows="2" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 px-3"></textarea>
                </div>
            </div>

            <hr class="border-slate-200 dark:border-slate-800">

            <!-- 5. Item Belanja Konsumsi -->
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Item Belanja Konsumsi</h4>
                    <button type="button" @click="addItem()"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90 transition-opacity">
                        + Tambah Item
                    </button>
                </div>
                <div class="space-y-2.5">
                    <template x-for="(item, idx) in items" :key="idx">
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 space-y-2.5">
                            <div class="flex items-center gap-2">
                                <input type="text" x-model="item.uraian" placeholder="Uraian Belanja (mis. Nasi Kotak)"
                                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-3">
                                <button type="button" @click="removeItem(idx)" class="text-rose-500 hover:text-rose-700 p-1 shrink-0" title="Hapus Item">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1">Volume</label>
                                    <input type="number" min="1" x-model.number="item.volume"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1">Satuan</label>
                                    <input type="text" x-model="item.satuan"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                                <div>
                                    <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1">Harga (Rp)</label>
                                    <input type="number" min="0" step="500" x-model.number="item.harga"
                                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                                </div>
                            </div>
                            <div class="text-right text-xs font-semibold text-[#001F5B] dark:text-[#FFC000]">
                                Subtotal: Rp <span x-text="formatRupiah((Number(item.volume) || 0) * (Number(item.harga) || 0))"></span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <hr class="border-slate-200 dark:border-slate-800">

            <!-- 5b. Pengaturan Pajak Konsumsi -->
            <div class="space-y-3">
                <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Pengaturan Pajak Konsumsi</h4>

                <div class="grid grid-cols-2 gap-1.5">
                    <button type="button" @click="applyTaxPreset('katering_npwp')"
                            :class="tarifPb1 === 0 && tarifPph23 === 2 && tarifPpn === 0 && tarifPph22 === 0 ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] border-transparent' : 'bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700'"
                            class="px-2.5 py-1.5 rounded-lg border text-xs font-semibold text-left transition-colors">
                        Katering Non-PKP (PPh 23 2%)
                    </button>
                    <button type="button" @click="applyTaxPreset('katering_non_npwp')"
                            :class="tarifPb1 === 0 && tarifPph23 === 4 && tarifPpn === 0 && tarifPph22 === 0 ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] border-transparent' : 'bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700'"
                            class="px-2.5 py-1.5 rounded-lg border text-xs font-semibold text-left transition-colors">
                        Katering Non-NPWP (PPh 23 4%)
                    </button>
                    <button type="button" @click="applyTaxPreset('restoran_pb1')"
                            :class="tarifPb1 === 10 && tarifPph23 === 0 && tarifPpn === 0 && tarifPph22 === 0 ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] border-transparent' : 'bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700'"
                            class="px-2.5 py-1.5 rounded-lg border text-xs font-semibold text-left transition-colors">
                        Restoran / RM (PB1 10%)
                    </button>
                    <button type="button" @click="applyTaxPreset('bebas')"
                            :class="tarifPb1 === 0 && tarifPph23 === 0 && tarifPpn === 0 && tarifPph22 === 0 ? 'bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] border-transparent' : 'bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700'"
                            class="px-2.5 py-1.5 rounded-lg border text-xs font-semibold text-left transition-colors">
                        Bebas Pajak (0%)
                    </button>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Mode Perhitungan Harga Item</label>
                    <select x-model="taxMode"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                        <option value="include">Include Pajak (Harga Item = Pagu Bruto Kuitansi)</option>
                        <option value="exclude">Exclude Pajak (Harga Item = DPP Sebelum Pajak)</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Pajak Daerah / PB1</label>
                        <select x-model.number="tarifPb1"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                            <option value="0">0% (Tidak Ada PB1)</option>
                            <option value="10">10% (Restoran / PB1)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">PPh Ps. 23 (Katering)</label>
                        <select x-model.number="tarifPph23"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                            <option value="0">0% (Tidak Dipotong)</option>
                            <option value="2">2% (Ber-NPWP)</option>
                            <option value="4">4% (Non-NPWP)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">PPN</label>
                        <select x-model.number="tarifPpn"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                            <option value="0">0% (Non-PKP / Bebas)</option>
                            <option value="11">11% (PKP)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">PPh Ps. 22</label>
                        <select x-model.number="tarifPph22"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                            <option value="0">0% (Tidak Dipungut)</option>
                            <option value="1.5">1,5% (Pembelian Barang)</option>
                            <option value="3">3% (Non-NPWP)</option>
                        </select>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 text-xs space-y-1">
                    <div class="flex justify-between text-slate-600 dark:text-slate-300">
                        <span>Dasar Pengenaan Pajak (DPP)</span>
                        <span class="font-semibold">Rp <span x-text="formatRupiah(nilaiDpp)"></span></span>
                    </div>
                    <div class="flex justify-between text-slate-600 dark:text-slate-300">
                        <span>Total Pajak Dipungut</span>
                        <span class="font-semibold text-amber-600 dark:text-[#FFC000]">Rp <span x-text="formatRupiah(totalPajakDipungut)"></span></span>
                    </div>
                    <div class="flex justify-between text-slate-800 dark:text-white font-bold pt-1 border-t border-slate-200 dark:border-slate-800">
                        <span>Total Bruto (Kuitansi)</span>
                        <span>Rp <span x-text="formatRupiah(totalBruto)"></span></span>
                    </div>
                    <div class="flex justify-between text-emerald-700 dark:text-emerald-400 font-bold">
                        <span>Diterima Bersih Penyedia</span>
                        <span>Rp <span x-text="formatRupiah(totalBersih)"></span></span>
                    </div>
                </div>
            </div>

            <hr class="border-slate-200 dark:border-slate-800">

            <!-- 6. Pejabat Penandatangan -->
            <div class="space-y-3">
                <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Pejabat Penandatangan</h4>

                <!-- PPTK -->
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 space-y-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">PPTK (Pejabat Pelaksana Teknis Kegiatan)</label>
                    <select x-model="signers.pptkPreset" @change="onSignerPresetChange('pptk')"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                        <option value="preset">Default: {{ $presets['pptk']['nama'] }}</option>
                        <template x-for="pj in pejabatByRole('pptk')" :key="'pj-pptk-' + pj.id">
                            <option :value="'pejabat:' + pj.id" x-text="pj.nama + (pj.is_default ? ' (Default)' : '')"></option>
                        </template>
                        <template x-for="u in users" :key="'pptk-' + u.id">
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

                <!-- Pengguna Anggaran -->
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 space-y-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Pengguna Anggaran</label>
                    <select x-model="signers.paPreset" @change="onSignerPresetChange('pa')"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                        <option value="preset">Default: {{ $presets['pa']['nama'] }}</option>
                        <template x-for="pj in pejabatByRole('pa')" :key="'pj-pa-' + pj.id">
                            <option :value="'pejabat:' + pj.id" x-text="pj.nama + (pj.is_default ? ' (Default)' : '')"></option>
                        </template>
                        <template x-for="u in users" :key="'pa-' + u.id">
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

                <!-- Bendahara Pengeluaran -->
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 space-y-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Bendahara Pengeluaran</label>
                    <select x-model="signers.bendaharaPreset" @change="onSignerPresetChange('bendahara')"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10">
                        <option value="preset">Default: {{ $presets['bendahara']['nama'] }}</option>
                        <template x-for="pj in pejabatByRole('bendahara')" :key="'pj-bend-' + pj.id">
                            <option :value="'pejabat:' + pj.id" x-text="pj.nama + (pj.is_default ? ' (Default)' : '')"></option>
                        </template>
                        <template x-for="u in users" :key="'bend-' + u.id">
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

            <hr class="border-slate-200 dark:border-slate-800">

            <!-- 7. Foto Lampiran SPJ -->
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h4 class="font-bold text-xs text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Foto Dokumentasi Kegiatan (Halaman Cetak Lampiran)</h4>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300"
                          x-text="spjImages.length + ' Foto'"></span>
                </div>

                <div class="space-y-2.5">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Judul Lembar Foto</label>
                        <input type="text" x-model="judulLampiranFoto" placeholder="DOKUMENTASI KEGIATAN"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Tata Letak Cetak (A4 Portrait)</label>
                            <select x-model="photoLayout"
                                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100 py-1.5 pl-3.5 pr-10">
                                <option value="2_col_4">2 Kolom (4 Foto / Hal)</option>
                                <option value="2_col_6">2 Kolom (6 Foto / Hal)</option>
                                <option value="1_col_2">1 Kolom Besar (2 Foto / Hal)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Mode Bingkai Foto</label>
                            <select x-model="photoFitMode"
                                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100 py-1.5 pl-3.5 pr-10">
                                <option value="cover">Penuh Rapi (Crop)</option>
                                <option value="contain">Utuh Tanpa Terpotong</option>
                            </select>
                        </div>
                    </div>
                </div>

                <input type="file" x-ref="imgUpload" accept="image/*" multiple class="hidden" @change="handleImageUpload($event)">
                <div @click="$refs.imgUpload.click()"
                     @dragover.prevent="isDraggingPhoto = true"
                     @dragleave.prevent="isDraggingPhoto = false"
                     @drop.prevent="handleImageDrop($event)"
                     :class="isDraggingPhoto ? 'border-[#001F5B] dark:border-[#FFC000] bg-blue-50/80 dark:bg-slate-800' : 'border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/70 hover:bg-slate-100 dark:hover:bg-slate-800/80'"
                     class="w-full py-3 px-3 rounded-xl border-2 border-dashed cursor-pointer text-center transition-colors">
                    <div class="flex flex-col items-center justify-center gap-1 text-[#001F5B] dark:text-[#FFC000]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span class="text-xs font-semibold">+ Pilih atau Tarik Foto Kegiatan ke Sini</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Mendukung banyak foto sekaligus (otomatis dibagi per lembar A4 Portrait)</span>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between" x-show="spjImages.length > 0">
                        <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400"
                              x-text="photoPages.length + ' halaman lampiran foto siap cetak'"></span>
                        <button type="button" @click="clearAllImages()"
                                class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 hover:underline">
                            Hapus Semua Foto
                        </button>
                    </div>
                    <template x-if="spjImages.length === 0">
                        <p class="text-xs text-slate-400 dark:text-slate-500 italic">Belum ada foto kegiatan diunggah. Jika kosong, cetak PDF hanya 1 lembar Kuitansi.</p>
                    </template>
                    <template x-for="(img, idx) in spjImages" :key="img.id">
                        <div class="flex items-center gap-2 p-2 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                            <img :src="img.url" class="w-10 h-10 object-cover rounded shrink-0 border border-slate-300 dark:border-slate-700" alt="Preview">
                            <input type="text" x-model="img.caption" placeholder="Keterangan foto"
                                   class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100 py-1 px-2">
                            <div class="flex flex-col gap-0.5 shrink-0">
                                <button type="button" @click="moveImage(idx, -1)" :disabled="idx === 0" title="Geser ke atas"
                                        class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-300 dark:hover:bg-slate-700 disabled:opacity-35 disabled:cursor-not-allowed">&#9650;</button>
                                <button type="button" @click="moveImage(idx, 1)" :disabled="idx === spjImages.length - 1" title="Geser ke bawah"
                                        class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-300 dark:hover:bg-slate-700 disabled:opacity-35 disabled:cursor-not-allowed">&#9660;</button>
                            </div>
                            <button type="button" @click="removeImage(img.id)" title="Hapus foto" class="text-rose-500 hover:text-rose-700 p-1 shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- PANEL KANAN: PRATINJAU A4 SIAP CETAK -->
        <div class="w-full lg:flex-1 min-w-0 flex flex-col items-center gap-4 pb-10 print:block print:gap-0 print:pb-0">
            <!-- Mini Zoom Toolbar (no-print) -->
            <div class="no-print w-full max-w-[210mm] flex flex-wrap items-center justify-between gap-2 px-4 py-2 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                    <span>Pratinjau Kertas A4</span>
                    <span class="px-2 py-0.5 rounded-md bg-blue-50 dark:bg-slate-800 text-[#001F5B] dark:text-[#FFC000] text-[11px] font-semibold">A4 Portrait (210 &times; 297 mm)</span>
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

                <table class="w-full text-[10.5pt] mb-3 leading-normal">
                    <tr>
                        <td class="w-36 align-top">Sudah terima dari</td>
                        <td class="w-3 align-top">:</td>
                        <td>Bendahara Pengeluaran Bappelitbang Kabupaten Tapin</td>
                    </tr>
                    <tr>
                        <td class="align-top">Uang sejumlah</td>
                        <td class="align-top">:</td>
                        <td class="font-bold italic" x-text="totalTerbilang"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Untuk keperluan</td>
                        <td class="align-top">:</td>
                        <td class="align-top">
                            <div class="text-justify" x-text="keperluan || '-'"></div>
                            <template x-if="items && items.length > 0">
                                <table class="w-full mt-1.5 text-[9.5pt] leading-snug border-collapse">
                                    <tbody>
                                        <template x-for="(item, idx) in items" :key="'kw-item-' + idx">
                                            <tr :class="idx === items.length - 1 ? 'border-b border-black' : ''">
                                                <td class="w-3 align-top py-0.5">-</td>
                                                <td class="align-top py-0.5 pr-2">
                                                    <span x-text="item.uraian || '-'"></span>
                                                    <span x-text="' (' + (Number(item.volume) || 0) + ' x @Rp.' + formatRupiah(item.harga) + ',-)'"></span>
                                                </td>
                                                <td class="w-32 align-top py-0.5 whitespace-nowrap">
                                                    <div class="flex justify-between gap-2">
                                                        <span>Rp</span>
                                                        <span class="text-right" x-text="formatRupiah((Number(item.volume) || 0) * (Number(item.harga) || 0))"></span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="2" class="text-center font-medium pt-0.5">Jumlah</td>
                                            <td class="w-32 pt-0.5 font-medium whitespace-nowrap">
                                                <div class="flex justify-between gap-2">
                                                    <span>Rp</span>
                                                    <span class="text-right" x-text="formatRupiah(subtotalItems)"></span>
                                                </div>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </template>
                        </td>
                    </tr>
                    <tr><td colspan="3" class="h-1.5"></td></tr>
                    <tr>
                        <td class="align-top">Nama Rekening</td>
                        <td class="align-top">:</td>
                        <td x-text="namaPenyedia || '-'"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Nomor Rekening</td>
                        <td class="align-top">:</td>
                        <td x-text="nomorRek || '-'"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Nama Bank</td>
                        <td class="align-top">:</td>
                        <td x-text="namaBank || '-'"></td>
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
                                    <td colspan="2" class="pt-2 pr-2 font-semibold uppercase">JUMLAH BERSIH</td>
                                    <td class="pt-2 text-center font-semibold">:</td>
                                    <td class="pt-2 pl-2 font-semibold">
                                        <div class="flex justify-between gap-2">
                                            <span>Rp</span>
                                            <span class="text-right" x-text="formatRupiah(totalBersih)"></span>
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
                                <p class="font-semibold" x-text="namaPenyedia || '-'"></p>
                            </div>
                            <div>
                                <p class="font-bold underline decoration-1 underline-offset-2" x-text="namaPemilik || '-'"></p>
                                <p>Penyedia / Rekanan</p>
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

            <!-- HALAMAN LAMPIRAN: DOKUMENTASI FOTO KEGIATAN DINAMIS (A4 PORTRAIT) -->
            <template x-for="(pagePhotos, pIdx) in photoPages" :key="'photo-page-' + pIdx">
                <div class="f4-portrait relative mt-10 print:mt-0 page-break text-[10pt] flex flex-col">
                    <div class="text-center border-b-2 border-black pb-2 mb-3">
                        <h3 class="text-sm font-bold uppercase tracking-wider" x-text="judulLampiranFoto || 'DOKUMENTASI KEGIATAN'"></h3>
                        <p class="text-[9.5pt] mt-0.5 font-medium" x-text="keperluan || selectedSubKegiatan || '-'"></p>
                        <p class="text-[8.5pt] text-gray-700 mt-0.5">
                            Tanggal: <span x-text="formatTanggal(tglKuitansi)"></span>
                            <template x-if="photoPages.length > 1">
                                <span> &bull; Halaman Foto <span x-text="pIdx + 1"></span> dari <span x-text="photoPages.length"></span></span>
                            </template>
                        </p>
                    </div>

                    <div class="flex-1 grid gap-3 content-start"
                         :class="photoLayout === '1_col_2' ? 'grid-cols-1' : 'grid-cols-2'">
                        <template x-for="(img, iIdx) in pagePhotos" :key="img.id">
                            <div class="border border-black bg-white flex flex-col overflow-hidden" style="break-inside: avoid;">
                                <div class="w-full bg-white flex items-center justify-center overflow-hidden p-1.5"
                                     :style="photoLayout === '1_col_2' ? 'height: 98mm;' : (photoLayout === '2_col_6' ? 'height: 62mm;' : 'height: 95mm;')">
                                    <img :src="img.url"
                                         :class="photoFitMode === 'contain' ? 'w-full h-full object-contain' : 'w-full h-full object-cover'"
                                         alt="Dokumentasi Kegiatan">
                                </div>
                                <div class="border-t border-black px-2 py-1.5 text-center bg-gray-50"
                                     style="-webkit-print-color-adjust: exact; print-color-adjust: exact;">
                                    <p class="text-[9pt] font-semibold text-black leading-snug"
                                       x-text="img.caption || ('Dokumentasi ' + (pIdx * (photoLayout === '1_col_2' ? 2 : (photoLayout === '2_col_6' ? 6 : 4)) + iIdx + 1))"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
                </div>
            </div>

            <template x-if="spjImages.length === 0">
                <div class="no-print w-full max-w-[210mm] rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-white/80 dark:bg-slate-900/60 px-4 py-3 text-center text-xs text-slate-500 dark:text-slate-400">
                    Unggah foto kegiatan melalui panel kiri jika ingin melampirkan halaman Dokumentasi Foto siap cetak (A4 Portrait).
                </div>
            </template>
        </div>
    </div>
</x-app-layout>
