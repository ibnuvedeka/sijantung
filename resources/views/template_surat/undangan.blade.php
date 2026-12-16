<x-app-layout>
    <style>
        @media print {
            /* KUNCI ANTI-ROLL GESER: Hilangkan wujud scrollbar saat masuk ke mode PDF */
            ::-webkit-scrollbar {
                display: none !important;
            }
            * {
                scrollbar-width: none !important;
            }

            body * { visibility: hidden; }
            #print-area, #print-area * { visibility: visible; }

            #print-area {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                display: block !important;
            }
            .no-print { display: none !important; }

            .preview-zoom-wrap {
                transform: none !important;
                zoom: 1 !important;
                width: 100% !important;
            }

            @page { size: A4; margin: 0mm; }

            body {
                margin: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .a4-paper {
                box-shadow: none !important;
                margin: 0 !important;
                width: 210mm !important;
                min-height: auto !important;
                height: auto !important;
            }
        }

        /* Tampilan layar monitor (Tetap menggunakan 297mm agar preview terlihat presisi) */
        .a4-paper {
            width: 210mm;
            min-height: 297mm;
            background: white;
            padding: 7mm;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            margin: 0 auto;
            font-family: 'Arial', Times, serif;
            color: black;
            font-size: 12pt;
            line-height: 1.5;
        }

        #box_qr_draggable::-webkit-resizer {
            display: none;
        }
    </style>

    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3 no-print">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-[#001F5B] dark:text-[#FFC000] leading-tight">
                    Template Surat Undangan
                </h2>
                <p id="autosave-status" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Autosave lokal aktif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" id="btn-reset" onclick="resetFormUndangan()"
                        class="px-3.5 py-2 rounded-lg text-sm font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-rose-400 hover:text-rose-600 dark:hover:text-rose-400 transition-colors flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Reset Form</span>
                </button>
                <button type="button" id="btn-export-word" onclick="exportKeWord()"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg shadow-xs flex items-center gap-2 text-sm font-semibold transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M6 20h12a2 2 0 002-2V8.828a2 2 0 00-.586-1.414l-4.828-4.828A2 2 0 0013.172 2H6a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Export Word (.docx)</span>
                </button>
                <button type="button" id="btn-cetak" onclick="simpanDanCetak()"
                        class="bg-[#001F5B] hover:bg-[#001744] text-white dark:bg-[#FFC000] dark:hover:bg-[#e6ad00] dark:text-[#001F5B] px-4 py-2 rounded-lg shadow-xs flex items-center gap-2 text-sm font-semibold transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak / Simpan PDF</span>
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-4 flex flex-col lg:flex-row gap-6 items-start max-w-full px-2 sm:px-4 lg:px-6">

        <!-- PANEL KIRI: ACCORDION TERSTRUKTUR -->
        <div class="w-full lg:w-[40%] xl:w-[38%] bg-white dark:bg-[#0f172a] rounded-xl shadow-xs p-4 overflow-y-auto no-print border border-slate-200 dark:border-slate-800 space-y-3" style="max-height: 85vh;">

            <!-- SEKSI 1: IDENTITAS & PENOMORAN SURAT -->
            <details open class="group rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/50 overflow-hidden">
                <summary class="flex items-center justify-between px-4 py-3 cursor-pointer select-none bg-white dark:bg-slate-900/80 border-b border-slate-200/80 dark:border-slate-800">
                    <span class="font-bold text-xs uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">1. Identitas &amp; Penomoran Surat</span>
                    <svg class="w-4 h-4 text-slate-400 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </summary>
                <div class="p-4 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Penerbit Surat</label>
                            <select id="in_instansi" onchange="onInstansiChange()"
                                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                <option value="setda">Sekretariat Daerah</option>
                                <option value="bappelitbang">Bappelitbang</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Sifat Surat</label>
                            <select id="in_sifat" onchange="updatePreview()"
                                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                <option value="Biasa">Biasa</option>
                                <option value="Penting">Penting</option>
                                <option value="Segera">Segera</option>
                                <option value="Rahasia">Rahasia</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Kode Klasifikasi</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <select id="in_klasifikasi_select" onchange="onKlasifikasiSelectChange()"
                                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                <option value="000.9.2">000.9.2 (Litbang / Inovasi)</option>
                                <option value="__manual__">Ketik Manual...</option>
                            </select>
                            <input type="text" id="in_klasifikasi_manual" value="000.9.2" oninput="updatePreview()" placeholder="mis. 000.9.2"
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm font-mono text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300">Nomor Urut &amp; Suffix</label>
                            <button type="button" id="btn-nomor-auto" onclick="ambilNomorOtomatis()"
                                    class="px-2.5 py-1 rounded-md text-xs font-semibold bg-blue-50 dark:bg-[#FFC000]/15 text-[#001F5B] dark:text-[#FFC000] border border-blue-200 dark:border-[#FFC000]/30 hover:opacity-85 transition-opacity">
                                Nomor Otomatis
                            </button>
                        </div>
                        <div class="grid grid-cols-12 gap-2">
                            <input type="text" id="in_nomor" oninput="updatePreview()" placeholder="001"
                                   class="col-span-4 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm font-mono text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <input type="text" id="in_suffix" oninput="updatePreview()" value="-Litbang/Bappelitbang/{{ date('Y') }}"
                                   class="col-span-8 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                        <p id="hint_nomor_auto" class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 hidden"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Tanggal Pembuatan Surat</label>
                        <input type="date" id="in_tgl_surat" value="{{ date('Y-m-d') }}" onchange="updatePreview()"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                </div>
            </details>

            <!-- SEKSI 2: TUJUAN & ISI SURAT -->
            <details open class="group rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/50 overflow-hidden">
                <summary class="flex items-center justify-between px-4 py-3 cursor-pointer select-none bg-white dark:bg-slate-900/80 border-b border-slate-200/80 dark:border-slate-800">
                    <span class="font-bold text-xs uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">2. Tujuan &amp; Isi Surat</span>
                    <svg class="w-4 h-4 text-slate-400 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </summary>
                <div class="p-4 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Perihal</label>
                        <input type="text" id="in_perihal" oninput="updatePreview()" value="Undangan Rapat Koordinasi"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Yth.</label>
                            <textarea id="in_tujuan" oninput="updatePreview()" rows="2"
                                      class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">Bapak/Ibu</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Di (Tempat)</label>
                            <input type="text" id="in_tempat_tujuan" oninput="updatePreview()" value="Rantau"
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <span class="block text-xs font-semibold text-slate-600 dark:text-slate-300">Preset Frasa Cepat</span>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" onclick="applyFrasaPreset('rakor')"
                                    class="px-2.5 py-1 rounded-md text-xs font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">
                                Rapat Koordinasi
                            </button>
                            <button type="button" onclick="applyFrasaPreset('fgd')"
                                    class="px-2.5 py-1 rounded-md text-xs font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">
                                FGD / Sosialisasi
                            </button>
                            <button type="button" onclick="applyFrasaPreset('permintaan_data')"
                                    class="px-2.5 py-1 rounded-md text-xs font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000] transition-colors">
                                Pemberitahuan / Permintaan Data
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Isi Paragraf Pembuka</label>
                        <textarea id="in_pembuka" oninput="updatePreview()" rows="3"
                                  class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">Sehubungan dengan pelaksanaan program kerja Bappelitbang Kabupaten Tapin, bersama ini kami mengharapkan kehadiran Bapak/Ibu/Saudara pada kegiatan yang akan dilaksanakan pada:</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Isi Paragraf Penutup</label>
                        <textarea id="in_penutup" oninput="updatePreview()" rows="3"
                                  class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">Demikian surat undangan ini kami sampaikan. Atas perhatian dan kehadirannya kami ucapkan terima kasih.</textarea>
                    </div>
                </div>
            </details>

            <!-- SEKSI 3: JADWAL PELAKSANAAN -->
            <details open class="group rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/50 overflow-hidden">
                <summary class="flex items-center justify-between px-4 py-3 cursor-pointer select-none bg-white dark:bg-slate-900/80 border-b border-slate-200/80 dark:border-slate-800">
                    <span class="font-bold text-xs uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">3. Jadwal Pelaksanaan</span>
                    <svg class="w-4 h-4 text-slate-400 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </summary>
                <div class="p-4 space-y-3">
                    <div wire:ignore>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Tanggal Acara (Bisa Pilih Rentang)</label>
                        <input type="text" id="in_tgl_acara" placeholder="Pilih tanggal atau rentang tanggal..."
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Waktu Pelaksanaan</label>
                        <input type="text" id="in_waktu" oninput="updatePreview()" value="09.00 WITA s.d Selesai"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <div class="flex flex-wrap gap-1.5 mt-1.5">
                            <button type="button" onclick="setQuickValue('in_waktu', '08.30 WITA s.d Selesai')"
                                    class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-200/70 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-[#001F5B] hover:text-white dark:hover:bg-[#FFC000] dark:hover:text-[#001F5B] transition-colors">
                                08.30 WITA s.d Selesai
                            </button>
                            <button type="button" onclick="setQuickValue('in_waktu', '09.00 WITA s.d Selesai')"
                                    class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-200/70 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-[#001F5B] hover:text-white dark:hover:bg-[#FFC000] dark:hover:text-[#001F5B] transition-colors">
                                09.00 WITA s.d Selesai
                            </button>
                            <button type="button" onclick="setQuickValue('in_waktu', '10.00 WITA s.d 12.00 WITA')"
                                    class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-200/70 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-[#001F5B] hover:text-white dark:hover:bg-[#FFC000] dark:hover:text-[#001F5B] transition-colors">
                                10.00 WITA s.d 12.00 WITA
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Tempat Acara</label>
                        <input type="text" id="in_tempat_acara" oninput="updatePreview()" value="Aula Perencanaan Bappelitbang Lt. 2"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <div class="flex flex-wrap gap-1.5 mt-1.5">
                            <button type="button" onclick="setQuickValue('in_tempat_acara', 'Aula Perencanaan Bappelitbang Lt. 2')"
                                    class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-200/70 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-[#001F5B] hover:text-white dark:hover:bg-[#FFC000] dark:hover:text-[#001F5B] transition-colors">
                                Aula Perencanaan Lt. 2
                            </button>
                            <button type="button" onclick="setQuickValue('in_tempat_acara', 'Ruang Rapat Bidang Litbang')"
                                    class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-200/70 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-[#001F5B] hover:text-white dark:hover:bg-[#FFC000] dark:hover:text-[#001F5B] transition-colors">
                                Ruang Rapat Bidang Litbang
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Acara</label>
                        <input type="text" id="in_acara" oninput="updatePreview()" value="Rapat Koordinasi"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                    </div>
                </div>
            </details>

            <!-- SEKSI 4: TANDA TANGAN (TTE / BASAH) & TEMBUSAN -->
            <details class="group rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/50 overflow-hidden">
                <summary class="flex items-center justify-between px-4 py-3 cursor-pointer select-none bg-white dark:bg-slate-900/80 border-b border-slate-200/80 dark:border-slate-800">
                    <span class="font-bold text-xs uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">4. Tanda Tangan (Kosong / TTE / Basah) &amp; Tembusan</span>
                    <svg class="w-4 h-4 text-slate-400 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </summary>
                <div class="p-4 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Mode Tanda Tangan</label>
                        <div class="grid grid-cols-3 gap-1.5">
                            <button type="button" id="btn_mode_kosong" onclick="setTtdMode('kosong')"
                                    class="py-2 px-2 rounded-lg text-[11px] font-semibold border transition-colors">
                                Kosong / Tanpa TTD
                            </button>
                            <button type="button" id="btn_mode_tte" onclick="setTtdMode('tte')"
                                    class="py-2 px-2 rounded-lg text-[11px] font-semibold border transition-colors">
                                TTE Elektronik
                            </button>
                            <button type="button" id="btn_mode_basah" onclick="setTtdMode('basah')"
                                    class="py-2 px-2 rounded-lg text-[11px] font-semibold border transition-colors">
                                Tanda Tangan Basah
                            </button>
                        </div>
                        <input type="hidden" id="in_ttd_mode" value="kosong">
                        <p id="info_ttd_kosong" class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                            Area tanda tangan dikosongkan untuk TTD manual atau TTE terpisah (bawaan Sekretariat Daerah).
                        </p>
                    </div>

                    <div id="panel_ttd_basah" class="p-3 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Preset Pejabat Penandatangan</label>
                            <select id="in_pejabat_preset" onchange="applyPejabatPreset()"
                                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                <option value="sekda">Sekretaris Daerah Kabupaten Tapin</option>
                                <option value="kaban">Kepala Bappelitbang Kabupaten Tapin</option>
                                <option value="__manual__">Edit Manual</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Jabatan Penandatangan</label>
                            <input type="text" id="in_ttd_jabatan" oninput="updatePreview()" value="SEKRETARIS DAERAH,"
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Nama Lengkap &amp; Gelar</label>
                            <input type="text" id="in_ttd_nama" oninput="updatePreview()" value="UNDA ABSORI, S.H., M.H."
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Pangkat / Golongan</label>
                                <input type="text" id="in_ttd_pangkat" oninput="updatePreview()" value="Pembina Utama Muda (IV/c)"
                                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">NIP</label>
                                <input type="text" id="in_ttd_nip" oninput="updatePreview()" value="NIP. 1197007222005011013"
                                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5">
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300">Upload QR Code TTE (Bisa Drag &amp; Resize)</label>
                        <input type="file" id="in_qr_code" accept="image/png, image/jpeg" onchange="previewQRCode(event)"
                               class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#001F5B] file:text-white dark:file:bg-[#FFC000] dark:file:text-[#001F5B] border border-slate-300 dark:border-slate-700 rounded-lg">
                        <div class="flex flex-wrap gap-2 pt-1">
                            <button type="button" onclick="resetPosisiQR()"
                                    class="px-2.5 py-1 rounded-md text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#001F5B] dark:hover:border-[#FFC000]">
                                Reset Posisi QR
                            </button>
                            <button type="button" onclick="hapusQR()"
                                    class="px-2.5 py-1 rounded-md text-xs font-semibold border border-rose-300 dark:border-rose-800 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30">
                                Hapus QR
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Tembusan (1 baris per penerima, kosongkan jika tanpa tembusan)</label>
                        <textarea id="in_tembusan" oninput="onTembusanManualInput()" rows="3" placeholder="Bupati Tapin&#10;Wakil Bupati Tapin"
                                  class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">Bupati Tapin
Wakil Bupati Tapin.</textarea>
                    </div>
                </div>
            </details>

            <!-- SEKSI 5: LAMPIRAN DAFTAR TUJUAN (SKPD / UNDANGAN) -->
            <details class="group rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/50 overflow-hidden">
                <summary class="flex items-center justify-between px-4 py-3 cursor-pointer select-none bg-white dark:bg-slate-900/80 border-b border-slate-200/80 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-xs uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">5. Lampiran Daftar Undangan</span>
                        <span id="badge_selected_count" class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-100 dark:bg-[#FFC000]/20 text-[#001F5B] dark:text-[#FFC000]">0 dipilih</span>
                    </div>
                    <svg class="w-4 h-4 text-slate-400 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </summary>
                <div class="p-4 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Gunakan Lampiran?</label>
                        <select id="in_lampiran" onchange="updatePreview()"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <option value="ya">Ya, Gunakan Lampiran</option>
                            <option value="tidak">Tidak, Hapus Lampiran</option>
                        </select>
                    </div>

                    <div id="box_daftar_undangan" class="space-y-3">
                        <div class="p-2.5 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Format Tampilan Daftar Lampiran</label>
                            <div class="grid grid-cols-2 gap-1.5">
                                <button type="button" id="btn_fmt_jabatan" onclick="setFormatLampiran('dengan_jabatan')"
                                        class="py-1.5 px-2.5 rounded-lg text-xs font-semibold border border-transparent bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] transition-colors">
                                    Dengan Jabatan / Kepala &amp; Plt.
                                </button>
                                <button type="button" id="btn_fmt_instansi" onclick="setFormatLampiran('instansi_saja')"
                                        class="py-1.5 px-2.5 rounded-lg text-xs font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 transition-colors">
                                    Nama Dinas / Instansi Saja
                                </button>
                            </div>
                            <input type="hidden" id="in_format_lampiran" value="dengan_jabatan">
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <input type="text" id="in_search_skpd" oninput="filterSkpdList()" placeholder="Cari SKPD / instansi..."
                                   class="flex-1 min-w-[140px] rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <button type="button" onclick="pilihSemuaSkpd()"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] hover:opacity-90">
                                Pilih Semua
                            </button>
                            <button type="button" onclick="bersihkanSkpd()"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                                Bersihkan
                            </button>
                            <button type="button" onclick="bukaModalKelolaSkpd()"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-[#001F5B] dark:border-[#FFC000] text-[#001F5B] dark:text-[#FFC000] bg-blue-50/70 dark:bg-[#FFC000]/10 hover:opacity-90">
                                Kelola Daftar SKPD
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5" id="kategori_filter_pills">
                            @foreach(['Semua', 'Dinas', 'Badan', 'Bagian Setda', 'Kecamatan'] as $kat)
                                <button type="button" data-kat="{{ $kat }}" onclick="setKategoriFilter('{{ $kat }}')"
                                        class="kat-pill px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-colors {{ $kat === 'Semua' ? 'border-transparent bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300' }}">
                                    {{ $kat }}
                                </button>
                            @endforeach
                        </div>

                        <div class="flex items-center gap-2">
                            <input type="text" id="in_custom_undangan" placeholder="Tambah undangan kustom (instansi/perorangan)..."
                                   onkeydown="if(event.key==='Enter'){event.preventDefault();tambahUndanganKustom();}"
                                   class="flex-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            <button type="button" onclick="tambahUndanganKustom()"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white whitespace-nowrap">
                                + Tambah
                            </button>
                        </div>

                        <div id="custom_undangan_list" class="flex flex-wrap gap-1.5"></div>

                        <div class="border border-slate-200 dark:border-slate-800 rounded-xl p-3 bg-white dark:bg-slate-950 h-72 overflow-y-auto">
                            <div id="checkbox_container" class="space-y-1.5 text-sm"></div>
                        </div>
                    </div>
                </div>
            </details>
        </div>

        <!-- PANEL KANAN: PRATINJAU A4 + TOOLBAR ZOOM -->
        <div class="w-full lg:flex-1 flex flex-col items-center gap-4 pb-10">
            <!-- Mini Zoom Toolbar (no-print) -->
            <div class="no-print w-full max-w-[210mm] flex flex-wrap items-center justify-between gap-2 px-4 py-2 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-xs">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Pratinjau Dokumen A4 (Siap Cetak)</span>
                <div class="inline-flex items-center gap-1">
                    <span class="text-xs text-slate-500 dark:text-slate-400 mr-1">Zoom:</span>
                    <button type="button" data-zoom="0.75" onclick="setPreviewZoom(0.75)" class="zoom-btn px-2.5 py-1 rounded-md text-xs font-semibold border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200">75%</button>
                    <button type="button" data-zoom="0.9" onclick="setPreviewZoom(0.9)" class="zoom-btn px-2.5 py-1 rounded-md text-xs font-semibold border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200">90%</button>
                    <button type="button" data-zoom="1" onclick="setPreviewZoom(1)" class="zoom-btn px-2.5 py-1 rounded-md text-xs font-semibold border border-transparent bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]">100%</button>
                </div>
            </div>

            <div class="w-full overflow-x-auto flex flex-col items-center gap-8 print:block print:gap-0 print:pb-0 text-black dark:text-black" id="print-area">
                <div id="preview-zoom-wrap" class="preview-zoom-wrap flex flex-col items-center gap-8 print:block print:gap-0" style="transform-origin: top center;">

                    <div class="a4-paper relative text-black dark:text-black">
                        <div class="flex items-center justify-between pb-2">
                            <div class="w-24 flex-shrink-0 flex items-center justify-center">
                                <img src="{{ asset('images/logotapin.png') }}" class="h-24 w-auto block" alt="Logo Tapin">
                            </div>

                            <div class="text-center flex-1 pl-4 leading-tight w-full">
                                <h1 class="text-[14pt] font-bold uppercase tracking-wider -mt-3">Pemerintah Kabupaten Tapin</h1>
                                <h2 id="out_instansi_nama" class="text-[14pt] font-bold uppercase mt-1 leading-tight m-0">SEKRETARIAT DAERAH</h2>
                                <p id="out_instansi_alamat" class="text-[11pt] mt-0 m-0 tracking-wide w-full" style="text-align: justify; text-align-last: justify;">Jalan Datu Nuraya RT 1 Rangda Malingkung, Kawasan Rantau Baru Rantau, Tapin 71114</p>
                            </div>
                        </div>

                        <div class="w-full border-t-[1px] border-black mb-[2px]"></div>
                        <div class="w-full border-t-[4px] border-black mb-5"></div>

                        <div class="text-right mb-1 text-[12pt]">
                            Rantau, <span id="out_tgl_surat">..........................</span>
                        </div>

                        <div class="mb-6 text-[12pt] w-full">
                            <table class="table-auto w-full">
                                <tr>
                                    <td class="w-24 align-top">Nomor</td>
                                    <td class="w-4 align-top text-center">:</td>
                                    <td class="align-top whitespace-nowrap"><span id="out_klasifikasi">000.9.2</span>/<span id="out_nomor">...</span><span id="out_suffix"></span></td>
                                </tr>
                                <tr>
                                    <td class="w-24 align-top">Sifat</td>
                                    <td class="w-4 align-top text-center">:</td>
                                    <td class="align-top" id="out_sifat">Biasa</td>
                                </tr>
                                <tr id="row_lampiran_header">
                                    <td class="w-24 align-top">Lampiran</td>
                                    <td class="w-4 align-top text-center">:</td>
                                    <td class="align-top">satu lampiran</td>
                                </tr>
                                <tr>
                                    <td class="w-24 align-top">Hal</td>
                                    <td class="w-4 align-top text-center">:</td>
                                    <td class="font-normal align-top text-justify pr-4" id="out_perihal"></td>
                                </tr>
                            </table>

                            <div class="mt-4 mb-6 text-[12pt]">
                                <table class="w-full border-collapse table-fixed leading-snug" style="border: none;">
                                    <tr>
                                        <td class="align-top p-0" style="width: 3rem;">Yth.</td>
                                        <td class="align-top p-0">
                                            <div id="out_tujuan"></div>
                                            <div id="out_teks_terlampir" style="display: none;">(Daftar Terlampir)</div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="2" class="align-top p-0" style="padding-left: 3rem; padding-top: 1rem;">di</td>
                                    </tr>
                                    <tr>
                                        <td colspan="2" class="align-top p-0" style="padding-left: 5rem; padding-top: 0.15rem;">
                                            <span id="out_tempat_tujuan"></span>
                                        </td>
                                    </tr>
                                </table>
                            </div>

                            <div class="text-justify text-[12pt] leading-normal mb-6">
                                <div class="mb-3" style="text-indent: 3rem; text-align: justify;" id="out_pembuka"></div>
                                <table class="table-fixed mb-3" style="margin-left: 3rem; width: calc(100% - 3rem);">
                                    <tr><td class="w-32 py-1 align-top">hari, tanggal</td><td class="w-4 align-top">:</td><td class="align-top font-normal" id="out_hari_tanggal">...........................</td></tr>
                                    <tr><td class="w-32 py-1 align-top">waktu</td><td class="w-4 align-top">:</td><td class="align-top" id="out_waktu"></td></tr>
                                    <tr><td class="w-32 py-1 align-top">tempat</td><td class="w-4 align-top">:</td><td class="align-top font-normal" id="out_tempat_acara"></td></tr>
                                    <tr><td class="w-32 py-1 align-top">acara</td><td class="w-4 align-top">:</td><td class="align-top" id="out_acara"></td></tr>
                                </table>
                                <div class="mb-3 text-justify" id="out_penutup"></div>
                            </div>

                            <div class="w-full mt-10" style="page-break-inside: avoid; break-inside: avoid;">
                                <div class="w-full flex justify-end relative min-h-[120px]">
                                    <div id="box_ttd_text" class="w-80 text-center leading-snug text-[11.5pt]" style="display: none;"></div>
                                    <div id="box_ttd_tte" class="w-[36rem] -mr-32" style="display: none;">
                                        <img src="{{ asset('images/ttebox_kaban.png') }}" class="w-full h-auto block" alt="TTE Bappelitbang">
                                    </div>
                                    <div id="box_qr_draggable" class="absolute z-50 p-1 cursor-move hidden bg-transparent border border-transparent hover:border-dashed hover:border-slate-500 transition-colors"
                                         style="width: 112px; height: 112px; resize: both; overflow: hidden; bottom: 0; right: 0;">
                                        <img id="out_img_qr" src="" class="w-full h-full object-contain pointer-events-none" alt="QR Code Upload">
                                    </div>
                                </div>
                                <div id="box_tembusan_wrap" class="w-full text-left mt-4 text-[12pt]">
                                    <p class="mb-1">Tembusan:</p>
                                    <ol class="list-decimal pl-5 m-0" id="out_tembusan"></ol>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="halaman_lampiran" class="a4-paper relative mt-8 print:mt-0 text-black dark:text-black" style="page-break-before: always; break-before: page; margin-top: 0 !important;">
                        <div class="w-1/2 ml-auto text-[11pt] mb-8 leading-tight">
                            <table class="w-full">
                                <tr><td class="w-20 align-top">Lampiran I</td><td class="w-4 align-top"></td><td class="align-top" id="out_judul_lampiran">Surat Sekretaris Daerah</td></tr>
                                <tr><td class="align-top">Nomor</td><td class="align-top">:</td><td class="align-top"><span id="out_klasifikasi_lamp">000.9.2</span>/<span id="out_nomor_lamp">...</span><span id="out_suffix_lamp"></span></td></tr>
                                <tr><td class="align-top">Tanggal</td><td class="align-top">:</td><td class="align-top" id="out_tgl_lamp">...</td></tr>
                            </table>
                        </div>

                        <h3 class="text-center font-bold text-[12pt] uppercase mb-6 underline">Daftar Undangan</h3>

                        <div class="px-10 text-[12pt]">
                            <table class="w-full" id="tabel_undangan_lampiran"></table>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- MODAL CRUD KELOLA MASTER DAFTAR TUJUAN / SKPD -->
    <div id="modal_kelola_skpd" class="no-print fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-3 sm:p-6">
        <div class="w-full max-w-5xl max-h-[90vh] flex flex-col rounded-2xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
            <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/70">
                <div>
                    <h3 class="text-base font-bold text-[#001F5B] dark:text-[#FFC000]">Kelola Master Daftar Tujuan / SKPD</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Tambah, ubah, hapus, atau ganti status Plt. &harr; Definitif secara langsung untuk seluruh template surat.</p>
                </div>
                <button type="button" onclick="tutupModalKelolaSkpd()"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-800 dark:hover:text-white hover:bg-slate-200/70 dark:hover:bg-slate-800 text-xl leading-none">&times;</button>
            </div>

            <div class="p-5 overflow-y-auto space-y-4">
                <!-- FORM TAMBAH / EDIT -->
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h4 id="crud_form_title" class="text-xs font-bold uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Tambah Tujuan / SKPD Baru</h4>
                        <button type="button" id="btn_crud_batal" onclick="resetFormCrudSkpd()" class="hidden text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline">Batal Edit</button>
                    </div>
                    <input type="hidden" id="crud_id" value="">

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-4">
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Kategori</label>
                            <select id="crud_kategori" onchange="updateCrudPreview()"
                                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 pl-3.5 pr-10 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                                @foreach(\App\Models\TujuanSurat::KATEGORI_LIST as $katOpt)
                                    <option value="{{ $katOpt }}">{{ $katOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Jabatan (Opsional)</label>
                            <input type="text" id="crud_jabatan" oninput="updateCrudPreview()" placeholder="Kepala / Camat / Direktur / kosongkan"
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Urutan</label>
                            <input type="number" id="crud_urutan" min="0" placeholder="Auto"
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                        <div class="sm:col-span-2 flex items-end pb-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" id="crud_is_plt" onchange="updateCrudPreview()"
                                       class="w-4 h-4 rounded text-[#001F5B] border-slate-300 dark:border-slate-600 focus:ring-[#001F5B]">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Status Plt.</span>
                            </label>
                        </div>
                        <div class="sm:col-span-9">
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Instansi / Dinas (Murni tanpa Kepala / Plt.)</label>
                            <input type="text" id="crud_nama_instansi" oninput="updateCrudPreview()" placeholder="mis. Dinas Kesehatan Kabupaten Tapin"
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-2 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        </div>
                        <div class="sm:col-span-3 flex items-end">
                            <button type="button" id="btn_crud_simpan" onclick="simpanCrudSkpd()"
                                    class="w-full py-2 px-4 rounded-lg text-sm font-semibold bg-[#001F5B] hover:bg-[#001744] text-white dark:bg-[#FFC000] dark:hover:bg-[#e6ad00] dark:text-[#001F5B] transition-colors">
                                Simpan Data
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1 text-xs">
                        <div class="rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 px-3 py-2">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Pratinjau Mode Dengan Jabatan</span>
                            <span id="crud_preview_jabatan" class="font-semibold text-slate-800 dark:text-slate-100">-</span>
                        </div>
                        <div class="rounded-lg bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 px-3 py-2">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Pratinjau Mode Instansi Saja</span>
                            <span id="crud_preview_instansi" class="font-semibold text-slate-800 dark:text-slate-100">-</span>
                        </div>
                    </div>
                </div>

                <!-- PENCARIAN & TABEL MASTER -->
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <input type="text" id="modal_search_skpd" oninput="renderModalSkpdTable()" placeholder="Cari di tabel master SKPD..."
                               class="w-full sm:w-80 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 py-1.5 px-3 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                        <span id="modal_skpd_count" class="text-xs font-semibold text-slate-500 dark:text-slate-400">0 data</span>
                    </div>

                    <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 uppercase tracking-wider text-[11px]">
                                <tr>
                                    <th class="px-3 py-2.5 w-14">Urut</th>
                                    <th class="px-3 py-2.5 w-36">Kategori</th>
                                    <th class="px-3 py-2.5">Label Lengkap (Jabatan)</th>
                                    <th class="px-3 py-2.5">Nama Instansi Saja</th>
                                    <th class="px-3 py-2.5 text-right w-52">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="modal_skpd_tbody" class="divide-y divide-slate-200 dark:divide-slate-800 bg-white dark:bg-slate-950 text-slate-700 dark:text-slate-200"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr" defer></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js" defer></script>

<script>
(() => {
    const STORAGE_KEY = 'sijantung_draft_undangan_v4';
    const CURRENT_YEAR = '{{ date("Y") }}';
    const TODAY_ISO = '{{ date("Y-m-d") }}';
    const CSRF_TOKEN = '{{ csrf_token() }}';
    const TUJUAN_API = {
        store: "{{ route('tujuan_surat.store') }}",
        base: "{{ url('/tujuan-surat') }}",
    };

    let daftarTujuan = @json($tujuanSurats ?? []);
    let selectedIds = new Set();
    let formatLampiran = 'dengan_jabatan';
    let activeKategoriFilter = 'Semua';

    const PEJABAT_PRESETS = {
        sekda: {
            jabatan: 'SEKRETARIS DAERAH,',
            nama: 'UNDA ABSORI, S.H., M.H.',
            pangkat: 'Pembina Utama Muda (IV/c)',
            nip: 'NIP. 197007222005011013',
        },
        kaban: {
            jabatan: 'KEPALA BADAN,',
            nama: 'Dr. H. MEIDY HARRIS PRAYOGA, S.E., M.E., CGRE.',
            pangkat: 'Pembina Tingkat I / IV/b',
            nip: 'NIP. 198405222008031001',
        },
    };

    const FRASA_PRESETS = {
        rakor: {
            perihal: 'Undangan Rapat Koordinasi',
            pembuka: 'Sehubungan dengan pelaksanaan koordinasi program dan kegiatan strategis Pemerintah Kabupaten Tapin, bersama ini kami mengharapkan kehadiran Bapak/Ibu/Saudara pada Rapat Koordinasi yang akan dilaksanakan pada:',
            penutup: 'Demikian surat undangan ini kami sampaikan. Mengingat pentingnya acara tersebut, kehadiran Bapak/Ibu/Saudara tepat pada waktunya sangat kami harapkan. Atas perhatian dan kerjasamanya diucapkan terima kasih.',
        },
        fgd: {
            perihal: 'Undangan Focus Group Discussion (FGD) / Sosialisasi',
            pembuka: 'Dalam rangka penyelarasan masukan serta sosialisasi hasil kajian dan inovasi daerah pada Bappelitbang Kabupaten Tapin, bersama ini kami mengundang Bapak/Ibu/Saudara untuk berpartisipasi pada kegiatan Focus Group Discussion (FGD) yang akan diselenggarakan pada:',
            penutup: 'Demikian undangan ini disampaikan. Besar harapan kami agar Bapak/Ibu/Saudara berkenan hadir dan memberikan kontribusi pemikiran dalam kegiatan dimaksud. Atas perhatian dan kehadirannya kami ucapkan terima kasih.',
        },
        permintaan_data: {
            perihal: 'Undangan Klarifikasi dan Sinkronisasi Data',
            pembuka: 'Sehubungan dengan kebutuhan penyusunan dan pemutakhiran data perencanaan pembangunan serta kelitbangan daerah Kabupaten Tapin, kami mengharapkan kehadiran Bapak/Ibu/Saudara (dengan membawa data dukung terkait) pada:',
            penutup: 'Demikian surat ini kami sampaikan agar dapat ditindaklanjuti sebagaimana mestinya. Atas perhatian dan kerjasama yang baik diucapkan terima kasih.',
        },
    };

    let customUndangan = [];
    let tembusanTouched = false;
    let currentZoom = 1;
    let isRestoring = false;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getVal(id, fallback = '') {
        const el = document.getElementById(id);
        return el ? el.value : fallback;
    }

    function setVal(id, value) {
        const el = document.getElementById(id);
        if (el && value !== undefined && value !== null) {
            el.value = value;
        }
    }

    function formatTanggal(dateStr) {
        if (!dateStr) return '...';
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
        const d = new Date(dateStr);
        if (isNaN(d)) return dateStr;
        return `${d.getDate()} ${bulan[d.getMonth()]} ${d.getFullYear()}`;
    }

    function formatHariTanggalRange(d1, d2) {
        if (!d1 || isNaN(d1)) return '...........................';
        const hariArr = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const bulanArr = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const hari1 = hariArr[d1.getDay()], tgl1 = d1.getDate(), bln1 = bulanArr[d1.getMonth()], thn1 = d1.getFullYear();
        const teksMulai = `${hari1}, ${tgl1} ${bln1} ${thn1}`;

        if (!d2 || isNaN(d2) || d1.getTime() === d2.getTime()) return teksMulai;

        const hari2 = hariArr[d2.getDay()], tgl2 = d2.getDate(), bln2 = bulanArr[d2.getMonth()], thn2 = d2.getFullYear();
        const teksSelesai = `${hari2}, ${tgl2} ${bln2} ${thn2}`;

        if (bln1 === bln2 && thn1 === thn2) return `${hari1} s.d. ${hari2}, ${tgl1} s.d. ${tgl2} ${bln1} ${thn1}`;
        return `${teksMulai} s.d. ${teksSelesai}`;
    }

    function updateTtdModeButtons(mode) {
        const btnKosong = document.getElementById('btn_mode_kosong');
        const btnTte = document.getElementById('btn_mode_tte');
        const btnBasah = document.getElementById('btn_mode_basah');
        const panelBasah = document.getElementById('panel_ttd_basah');
        const infoKosong = document.getElementById('info_ttd_kosong');
        const activeCls = 'py-2 px-2 rounded-lg text-[11px] font-semibold border border-transparent bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] transition-colors';
        const inactiveCls = 'py-2 px-2 rounded-lg text-[11px] font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 transition-colors';

        if (btnKosong) btnKosong.className = mode === 'kosong' ? activeCls : inactiveCls;
        if (btnTte) btnTte.className = mode === 'tte' ? activeCls : inactiveCls;
        if (btnBasah) btnBasah.className = mode === 'basah' ? activeCls : inactiveCls;
        if (panelBasah) panelBasah.style.display = mode === 'basah' ? 'block' : 'none';
        if (infoKosong) infoKosong.style.display = mode === 'kosong' ? 'block' : 'none';
    }

    function setTtdMode(mode) {
        setVal('in_ttd_mode', mode);
        updateTtdModeButtons(mode);
        updatePreview();
    }

    function applyPejabatPreset(triggerPreview = true) {
        const key = getVal('in_pejabat_preset');
        const preset = PEJABAT_PRESETS[key];
        if (!preset) return;
        setVal('in_ttd_jabatan', preset.jabatan);
        setVal('in_ttd_nama', preset.nama);
        setVal('in_ttd_pangkat', preset.pangkat);
        setVal('in_ttd_nip', preset.nip);
        if (triggerPreview) updatePreview();
    }

    function onKlasifikasiSelectChange() {
        const val = getVal('in_klasifikasi_select');
        const manualEl = document.getElementById('in_klasifikasi_manual');
        if (val !== '__manual__' && manualEl) {
            manualEl.value = val;
        } else if (manualEl) {
            manualEl.focus();
        }
        updatePreview();
    }

    function onInstansiChange() {
        const instansi = getVal('in_instansi', 'setda');
        if (instansi === 'setda') {
            setVal('in_ttd_mode', 'kosong');
            setVal('in_pejabat_preset', 'sekda');
            applyPejabatPreset(false);
            updateTtdModeButtons('kosong');
            if (!tembusanTouched) {
                setVal('in_tembusan', "Bupati Tapin\nWakil Bupati Tapin.");
            }
        } else {
            setVal('in_ttd_mode', 'tte');
            setVal('in_pejabat_preset', 'kaban');
            applyPejabatPreset(false);
            updateTtdModeButtons('tte');
            if (!tembusanTouched) {
                setVal('in_tembusan', "Bupati Tapin\nWakil Bupati Tapin\nSekretaris Daerah Kabupaten Tapin.");
            }
        }
        updatePreview();
    }

    function onTembusanManualInput() {
        tembusanTouched = true;
        updatePreview();
    }

    function applyFrasaPreset(key) {
        const preset = FRASA_PRESETS[key];
        if (!preset) return;
        setVal('in_perihal', preset.perihal);
        setVal('in_pembuka', preset.pembuka);
        setVal('in_penutup', preset.penutup);
        updatePreview();
    }

    function setQuickValue(id, value) {
        setVal(id, value);
        updatePreview();
    }

    function formatTujuanLabel(item, mode = formatLampiran) {
        const instansi = String(item?.nama_instansi ?? '').trim();
        if (mode === 'instansi_saja') {
            return instansi;
        }
        const prefixPlt = item?.is_plt ? 'Plt. ' : '';
        const jabatan = String(item?.jabatan ?? '').trim();
        if (!jabatan) {
            return (prefixPlt + instansi).trim();
        }
        let cleanInstansi = instansi;
        if (/^camat$/i.test(jabatan) && /^kecamatan\s+/i.test(cleanInstansi)) {
            cleanInstansi = cleanInstansi.replace(/^kecamatan\s+/i, '');
        } else if (/^inspektur$/i.test(jabatan) && /^inspektorat\s+/i.test(cleanInstansi)) {
            cleanInstansi = cleanInstansi.replace(/^inspektorat\s+/i, '');
        } else if (/^sekretaris$/i.test(jabatan) && /^sekretariat\s+/i.test(cleanInstansi)) {
            cleanInstansi = cleanInstansi.replace(/^sekretariat\s+/i, '');
        }
        return (prefixPlt + jabatan + ' ' + cleanInstansi).trim();
    }

    function sortDaftarTujuan() {
        daftarTujuan.sort((a, b) => (Number(a.urutan || 0) - Number(b.urutan || 0)) || (Number(a.id || 0) - Number(b.id || 0)));
    }

    function updateFormatLampiranButtons() {
        const btnJab = document.getElementById('btn_fmt_jabatan');
        const btnInst = document.getElementById('btn_fmt_instansi');
        const activeCls = 'py-1.5 px-2.5 rounded-lg text-xs font-semibold border border-transparent bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] transition-colors';
        const inactiveCls = 'py-1.5 px-2.5 rounded-lg text-xs font-semibold border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 transition-colors';
        if (btnJab) btnJab.className = formatLampiran === 'dengan_jabatan' ? activeCls : inactiveCls;
        if (btnInst) btnInst.className = formatLampiran === 'instansi_saja' ? activeCls : inactiveCls;
        setVal('in_format_lampiran', formatLampiran);
    }

    function setFormatLampiran(mode) {
        formatLampiran = mode === 'instansi_saja' ? 'instansi_saja' : 'dengan_jabatan';
        updateFormatLampiranButtons();
        initCheckboxes();
        filterSkpdList();
        renderDaftarUndangan();
        saveDraftLocal();
    }

    function updateKategoriButtons() {
        document.querySelectorAll('#kategori_filter_pills .kat-pill').forEach(btn => {
            const active = btn.dataset.kat === activeKategoriFilter;
            btn.className = active
                ? 'kat-pill px-2.5 py-1 rounded-full text-[11px] font-semibold border border-transparent bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B] transition-colors'
                : 'kat-pill px-2.5 py-1 rounded-full text-[11px] font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 transition-colors';
        });
    }

    function setKategoriFilter(kat) {
        activeKategoriFilter = kat || 'Semua';
        updateKategoriButtons();
        filterSkpdList();
    }

    let draftSaveTimer = null;

    function saveDraftLocal() {
        if (isRestoring) return;
        clearTimeout(draftSaveTimer);
        draftSaveTimer = setTimeout(() => {
            if (isRestoring) return;
            try {
                const draft = {
                    instansi: getVal('in_instansi'),
                    sifat: getVal('in_sifat'),
                    klasifikasiSelect: getVal('in_klasifikasi_select'),
                    klasifikasiManual: getVal('in_klasifikasi_manual'),
                    nomor: getVal('in_nomor'),
                    suffix: getVal('in_suffix'),
                    tglSurat: getVal('in_tgl_surat'),
                    perihal: getVal('in_perihal'),
                    tujuan: getVal('in_tujuan'),
                    tempatTujuan: getVal('in_tempat_tujuan'),
                    pembuka: getVal('in_pembuka'),
                    penutup: getVal('in_penutup'),
                    tglAcara: getVal('in_tgl_acara'),
                    waktu: getVal('in_waktu'),
                    tempatAcara: getVal('in_tempat_acara'),
                    acara: getVal('in_acara'),
                    ttdMode: getVal('in_ttd_mode'),
                    pejabatPreset: getVal('in_pejabat_preset'),
                    ttdJabatan: getVal('in_ttd_jabatan'),
                    ttdNama: getVal('in_ttd_nama'),
                    ttdPangkat: getVal('in_ttd_pangkat'),
                    ttdNip: getVal('in_ttd_nip'),
                    tembusan: getVal('in_tembusan'),
                    tembusanTouched,
                    lampiran: getVal('in_lampiran'),
                    formatLampiran,
                    checkedIds: Array.from(selectedIds),
                    customUndangan,
                };
                localStorage.setItem(STORAGE_KEY, JSON.stringify(draft));
                const statusEl = document.getElementById('autosave-status');
                if (statusEl) {
                    const jam = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                    statusEl.textContent = `Draft lokal tersimpan otomatis (${jam})`;
                }
            } catch (e) {}
        }, 400);
    }

    function restoreDraftLocal() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return false;
            const d = JSON.parse(raw);
            if (!d || typeof d !== 'object') return false;

            isRestoring = true;
            setVal('in_instansi', d.instansi || 'setda');
            setVal('in_sifat', d.sifat || 'Biasa');
            setVal('in_klasifikasi_select', d.klasifikasiSelect || '000.9.2');
            setVal('in_klasifikasi_manual', d.klasifikasiManual || '000.9.2');
            setVal('in_nomor', d.nomor ?? '');
            setVal('in_suffix', d.suffix || `-Litbang/Bappelitbang/${CURRENT_YEAR}`);
            setVal('in_tgl_surat', d.tglSurat || TODAY_ISO);
            setVal('in_perihal', d.perihal ?? 'Undangan Rapat Koordinasi');
            setVal('in_tujuan', d.tujuan ?? 'Bapak/Ibu');
            setVal('in_tempat_tujuan', d.tempatTujuan ?? 'Rantau');
            setVal('in_pembuka', d.pembuka ?? '');
            setVal('in_penutup', d.penutup ?? '');
            setVal('in_tgl_acara', d.tglAcara ?? '');
            setVal('in_waktu', d.waktu ?? '09.00 WITA s.d Selesai');
            setVal('in_tempat_acara', d.tempatAcara ?? 'Aula Perencanaan Bappelitbang Lt. 2');
            setVal('in_acara', d.acara ?? 'Rapat Koordinasi');
            setVal('in_ttd_mode', d.ttdMode || (d.instansi === 'bappelitbang' ? 'tte' : 'kosong'));
            setVal('in_pejabat_preset', d.pejabatPreset || 'sekda');
            setVal('in_ttd_jabatan', d.ttdJabatan ?? PEJABAT_PRESETS.sekda.jabatan);
            setVal('in_ttd_nama', d.ttdNama ?? PEJABAT_PRESETS.sekda.nama);
            setVal('in_ttd_pangkat', d.ttdPangkat ?? PEJABAT_PRESETS.sekda.pangkat);
            setVal('in_ttd_nip', d.ttdNip ?? PEJABAT_PRESETS.sekda.nip);
            setVal('in_tembusan', d.tembusan ?? '');
            tembusanTouched = Boolean(d.tembusanTouched);
            setVal('in_lampiran', d.lampiran || 'ya');

            formatLampiran = d.formatLampiran === 'instansi_saja' ? 'instansi_saja' : 'dengan_jabatan';
            updateFormatLampiranButtons();

            selectedIds = new Set(Array.isArray(d.checkedIds) ? d.checkedIds.map(Number).filter(n => !isNaN(n)) : []);
            initCheckboxes();

            if (Array.isArray(d.customUndangan)) {
                customUndangan = d.customUndangan.filter(x => typeof x === 'string' && x.trim() !== '');
            }
            renderCustomUndanganPills();
            updateTtdModeButtons(getVal('in_ttd_mode', 'kosong'));
            isRestoring = false;
            return true;
        } catch (e) {
            isRestoring = false;
            return false;
        }
    }

    function resetFormUndangan() {
        if (!confirm('Reset seluruh isian form surat undangan dan hapus draft lokal?')) return;
        clearTimeout(draftSaveTimer);
        try { localStorage.removeItem(STORAGE_KEY); } catch (e) {}
        isRestoring = true;
        tembusanTouched = false;
        customUndangan = [];
        window.backupTglAcara = null;

        setVal('in_instansi', 'setda');
        setVal('in_sifat', 'Biasa');
        setVal('in_klasifikasi_select', '000.9.2');
        setVal('in_klasifikasi_manual', '000.9.2');
        setVal('in_nomor', '');
        setVal('in_suffix', `-Litbang/Bappelitbang/${CURRENT_YEAR}`);
        setVal('in_tgl_surat', TODAY_ISO);
        setVal('in_perihal', 'Undangan Rapat Koordinasi');
        setVal('in_tujuan', 'Bapak/Ibu');
        setVal('in_tempat_tujuan', 'Rantau');
        setVal('in_pembuka', 'Sehubungan dengan pelaksanaan program kerja Bappelitbang Kabupaten Tapin, bersama ini kami mengharapkan kehadiran Bapak/Ibu/Saudara pada kegiatan yang akan dilaksanakan pada:');
        setVal('in_penutup', 'Demikian surat undangan ini kami sampaikan. Atas perhatian dan kehadirannya kami ucapkan terima kasih.');
        setVal('in_waktu', '09.00 WITA s.d Selesai');
        setVal('in_tempat_acara', 'Aula Perencanaan Bappelitbang Lt. 2');
        setVal('in_acara', 'Rapat Koordinasi');
        setVal('in_ttd_mode', 'kosong');
        setVal('in_pejabat_preset', 'sekda');
        setVal('in_ttd_jabatan', PEJABAT_PRESETS.sekda.jabatan);
        setVal('in_ttd_nama', PEJABAT_PRESETS.sekda.nama);
        setVal('in_ttd_pangkat', PEJABAT_PRESETS.sekda.pangkat);
        setVal('in_ttd_nip', PEJABAT_PRESETS.sekda.nip);
        setVal('in_tembusan', "Bupati Tapin\nWakil Bupati Tapin.");
        setVal('in_lampiran', 'ya');
        setVal('in_search_skpd', '');

        const tglAcaraEl = document.getElementById('in_tgl_acara');
        if (tglAcaraEl) {
            if (tglAcaraEl._flatpickr) tglAcaraEl._flatpickr.clear();
            tglAcaraEl.value = '';
        }

        selectedIds.clear();
        formatLampiran = 'dengan_jabatan';
        activeKategoriFilter = 'Semua';
        updateFormatLampiranButtons();
        updateKategoriButtons();
        initCheckboxes();

        hapusQR();
        renderCustomUndanganPills();
        filterSkpdList();
        updateTtdModeButtons('kosong');
        isRestoring = false;
        updatePreview();

        const statusEl = document.getElementById('autosave-status');
        if (statusEl) statusEl.textContent = 'Form direset ke pengaturan awal';
    }

    function updatePreview() {
        const instansi = getVal('in_instansi', 'setda');
        const klasifikasi = (getVal('in_klasifikasi_manual', '000.9.2') || '000.9.2').trim();
        const nomor = getVal('in_nomor') || '...';
        const suffix = getVal('in_suffix');
        const sifat = getVal('in_sifat', 'Biasa');
        const tglSurat = getVal('in_tgl_surat');
        const perihal = getVal('in_perihal');
        const tujuan = getVal('in_tujuan');
        const tempatTujuan = getVal('in_tempat_tujuan');
        const pembuka = getVal('in_pembuka');
        const penutup = getVal('in_penutup');
        const waktu = getVal('in_waktu');
        const tempatAcara = getVal('in_tempat_acara');
        const acara = getVal('in_acara');
        const lampiran = getVal('in_lampiran', 'ya');
        const ttdMode = getVal('in_ttd_mode', 'kosong');

        // Ambil data Flatpickr (DENGAN MEMORI BACKUP ANTI-HILANG)
        const tglInput = document.getElementById('in_tgl_acara');
        let date1 = null;
        let date2 = null;

        if (window.backupTglAcara && window.backupTglAcara.length > 0) {
            date1 = window.backupTglAcara[0];
            if (window.backupTglAcara.length > 1) date2 = window.backupTglAcara[1];
            if (tglInput && tglInput.value === '' && tglInput._flatpickr) {
                tglInput._flatpickr.setDate(window.backupTglAcara);
            }
        } else if (tglInput) {
            if (tglInput._flatpickr && tglInput._flatpickr.selectedDates.length > 0) {
                date1 = tglInput._flatpickr.selectedDates[0];
                if (tglInput._flatpickr.selectedDates.length > 1) date2 = tglInput._flatpickr.selectedDates[1];
            } else if (tglInput.value) {
                const rawDates = tglInput.value.split(' to ');
                if (rawDates[0]) date1 = new Date(rawDates[0] + 'T00:00:00');
                if (rawDates[1]) date2 = new Date(rawDates[1] + 'T00:00:00');
            }
        }

        const outHariTgl = document.getElementById('out_hari_tanggal');
        if (outHariTgl) outHariTgl.innerText = formatHariTanggalRange(date1, date2);

        // Kop Surat
        const outNama = document.getElementById('out_instansi_nama');
        const outAlamat = document.getElementById('out_instansi_alamat');
        const outJudulLamp = document.getElementById('out_judul_lampiran');
        if (instansi === 'setda') {
            if (outNama) {
                outNama.innerHTML = 'SEKRETARIAT DAERAH';
                outNama.className = 'text-[18pt] font-bold uppercase mt-1 text-black leading-tight m-0';
            }
            if (outAlamat) outAlamat.innerText = 'Jalan Datu Nuraya RT 1 Rangda Malingkung, Kawasan Rantau Baru Rantau, Tapin 71114';
            if (outJudulLamp) outJudulLamp.innerText = 'Surat Sekretaris Daerah';
        } else {
            if (outNama) {
                outNama.innerHTML = `<img src="/images/namakantor.png" class="h-16 w-auto mx-auto" alt="Logo Nama Bappelitbang">`;
                outNama.className = 'mt-1 m-0';
            }
            if (outAlamat) outAlamat.innerText = 'Jalan Datu Nuraya RT 1 Rangda Malingkung, Kawasan Rantau Baru Rantau, Tapin 71114';
            if (outJudulLamp) outJudulLamp.innerText = 'Surat Kepala Bappelitbang';
        }

        // Tanda Tangan (Kosong vs TTE vs Basah)
        const boxText = document.getElementById('box_ttd_text');
        const boxTte = document.getElementById('box_ttd_tte');
        if (ttdMode === 'kosong') {
            if (boxText) boxText.style.display = 'none';
            if (boxTte) boxTte.style.display = 'none';
        } else if (ttdMode === 'tte') {
            if (boxText) boxText.style.display = 'none';
            if (boxTte) boxTte.style.display = 'block';
        } else {
            if (boxTte) boxTte.style.display = 'none';
            if (boxText) {
                boxText.style.display = 'block';
                const jabatan = escapeHtml(getVal('in_ttd_jabatan'));
                const nama = escapeHtml(getVal('in_ttd_nama'));
                const pangkat = escapeHtml(getVal('in_ttd_pangkat'));
                const nip = escapeHtml(getVal('in_ttd_nip'));
                boxText.innerHTML = `
                    <p class="font-bold uppercase">${jabatan}</p>
                    <div style="height: 68px;"></div>
                    <p class="font-bold underline decoration-1 underline-offset-2">${nama}</p>
                    ${pangkat ? `<p>${pangkat}</p>` : ''}
                    ${nip ? `<p>${nip}</p>` : ''}
                `;
            }
        }

        // Tembusan (editable per baris)
        const tembusanWrap = document.getElementById('box_tembusan_wrap');
        const outTembusan = document.getElementById('out_tembusan');
        const tembusanLines = getVal('in_tembusan').split('\n').map(l => l.trim()).filter(Boolean);
        if (tembusanWrap && outTembusan) {
            if (tembusanLines.length === 0) {
                tembusanWrap.style.display = 'none';
                outTembusan.innerHTML = '';
            } else {
                tembusanWrap.style.display = 'block';
                outTembusan.innerHTML = tembusanLines.map(line => `<li>${escapeHtml(line)}</li>`).join('');
            }
        }

        // Nomor, Sifat, Perihal, Tujuan
        if (document.getElementById('out_klasifikasi')) document.getElementById('out_klasifikasi').innerText = klasifikasi;
        if (document.getElementById('out_klasifikasi_lamp')) document.getElementById('out_klasifikasi_lamp').innerText = klasifikasi;
        if (document.getElementById('out_nomor')) document.getElementById('out_nomor').innerText = nomor;
        if (document.getElementById('out_suffix')) document.getElementById('out_suffix').innerText = suffix;
        if (document.getElementById('out_nomor_lamp')) document.getElementById('out_nomor_lamp').innerText = nomor;
        if (document.getElementById('out_suffix_lamp')) document.getElementById('out_suffix_lamp').innerText = suffix;
        if (document.getElementById('out_sifat')) document.getElementById('out_sifat').innerText = sifat;
        if (document.getElementById('out_perihal')) document.getElementById('out_perihal').innerText = perihal;
        if (document.getElementById('out_tujuan')) document.getElementById('out_tujuan').innerHTML = escapeHtml(tujuan).replace(/\n/g, '<br>');
        if (document.getElementById('out_tempat_tujuan')) document.getElementById('out_tempat_tujuan').innerText = tempatTujuan;

        // Paragraf Pembuka & Penutup
        const outPembuka = document.getElementById('out_pembuka');
        if (outPembuka) {
            const baris = pembuka.split('\n').filter(b => b.trim() !== '');
            outPembuka.innerHTML = baris.map(b => `<p style="text-indent: 3rem; margin-bottom: 0.25rem;">${escapeHtml(b)}</p>`).join('');
        }

        const outPenutup = document.getElementById('out_penutup');
        if (outPenutup) {
            const baris = penutup.split('\n').filter(b => b.trim() !== '');
            outPenutup.innerHTML = baris.map(b => `<p style="text-indent: 3rem; margin-bottom: 0.25rem;">${escapeHtml(b)}</p>`).join('');
        }

        if (document.getElementById('out_waktu')) document.getElementById('out_waktu').innerText = waktu;
        if (document.getElementById('out_tempat_acara')) document.getElementById('out_tempat_acara').innerText = tempatAcara;
        if (document.getElementById('out_acara')) document.getElementById('out_acara').innerText = acara;

        const txtTglSurat = formatTanggal(tglSurat);
        if (document.getElementById('out_tgl_surat')) document.getElementById('out_tgl_surat').innerText = tglSurat ? txtTglSurat : '..........................';
        if (document.getElementById('out_tgl_lamp')) document.getElementById('out_tgl_lamp').innerText = tglSurat ? txtTglSurat : '..........................';

        // Lampiran
        const halamanLampiran = document.getElementById('halaman_lampiran');
        const rowLampiranHeader = document.getElementById('row_lampiran_header');
        const outTeksTerlampir = document.getElementById('out_teks_terlampir');
        const boxDaftarUndangan = document.getElementById('box_daftar_undangan');

        if (lampiran === 'ya') {
            if (halamanLampiran) halamanLampiran.style.display = 'block';
            if (rowLampiranHeader) rowLampiranHeader.style.display = 'table-row';
            if (outTeksTerlampir) outTeksTerlampir.style.display = 'block';
            if (boxDaftarUndangan) boxDaftarUndangan.style.display = 'block';
            renderDaftarUndangan();
        } else {
            if (halamanLampiran) halamanLampiran.style.display = 'none';
            if (rowLampiranHeader) rowLampiranHeader.style.display = 'none';
            if (outTeksTerlampir) outTeksTerlampir.style.display = 'none';
            if (boxDaftarUndangan) boxDaftarUndangan.style.display = 'none';
        }

        saveDraftLocal();
    }

    function toggleTujuanSelection(id, isChecked) {
        const numId = Number(id);
        if (isChecked) {
            selectedIds.add(numId);
        } else {
            selectedIds.delete(numId);
        }
        renderDaftarUndangan();
        saveDraftLocal();
    }

    function initCheckboxes() {
        const container = document.getElementById('checkbox_container');
        if (!container) return;
        container.innerHTML = '';
        sortDaftarTujuan();
        daftarTujuan.forEach(item => {
            const id = Number(item.id);
            const label = formatTujuanLabel(item, formatLampiran);
            const checked = selectedIds.has(id) ? 'checked' : '';
            const pltBadge = (formatLampiran === 'dengan_jabatan' && item.is_plt)
                ? '<span class="ml-1 inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-bold bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">Plt.</span>'
                : '';
            const div = document.createElement('div');
            div.className = 'skpd-item flex items-start gap-2 py-0.5';
            div.dataset.id = String(id);
            div.dataset.kategori = String(item.kategori || '');
            div.dataset.label = (label + ' ' + String(item.nama_instansi || '') + ' ' + String(item.kategori || '')).toLowerCase();
            div.innerHTML = `
                <input type="checkbox" id="chk_${id}" value="${id}" ${checked} onchange="toggleTujuanSelection(${id}, this.checked)"
                       class="mt-0.5 w-4 h-4 text-[#001F5B] border-slate-300 dark:border-slate-600 rounded focus:ring-[#001F5B]">
                <label for="chk_${id}" class="text-xs sm:text-sm text-slate-700 dark:text-slate-200 cursor-pointer leading-snug">${escapeHtml(label)}${pltBadge}</label>
            `;
            container.appendChild(div);
        });
    }

    function filterSkpdList() {
        const kw = getVal('in_search_skpd').trim().toLowerCase();
        const items = document.querySelectorAll('#checkbox_container .skpd-item');
        items.forEach(item => {
            const matchKw = !kw || (item.dataset.label || '').includes(kw);
            const matchKat = activeKategoriFilter === 'Semua' || (item.dataset.kategori || '') === activeKategoriFilter;
            item.style.display = (matchKw && matchKat) ? 'flex' : 'none';
        });
    }

    function pilihSemuaSkpd() {
        const items = document.querySelectorAll('#checkbox_container .skpd-item');
        items.forEach(item => {
            if (item.style.display !== 'none') {
                const cb = item.querySelector('input[type="checkbox"]');
                if (cb) {
                    cb.checked = true;
                    selectedIds.add(Number(item.dataset.id));
                }
            }
        });
        renderDaftarUndangan();
        saveDraftLocal();
    }

    function bersihkanSkpd() {
        selectedIds.clear();
        daftarTujuan.forEach(item => {
            const cb = document.getElementById(`chk_${item.id}`);
            if (cb) cb.checked = false;
        });
        customUndangan = [];
        renderCustomUndanganPills();
        renderDaftarUndangan();
        saveDraftLocal();
    }

    function tambahUndanganKustom() {
        const input = document.getElementById('in_custom_undangan');
        if (!input) return;
        const val = input.value.trim();
        if (!val) return;
        customUndangan.push(val);
        input.value = '';
        renderCustomUndanganPills();
        renderDaftarUndangan();
        saveDraftLocal();
    }

    function hapusUndanganKustom(idx) {
        customUndangan.splice(idx, 1);
        renderCustomUndanganPills();
        renderDaftarUndangan();
        saveDraftLocal();
    }

    function renderCustomUndanganPills() {
        const wrap = document.getElementById('custom_undangan_list');
        if (!wrap) return;
        if (customUndangan.length === 0) {
            wrap.innerHTML = '';
            return;
        }
        wrap.innerHTML = customUndangan.map((nama, idx) => `
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                <span>${escapeHtml(nama)}</span>
                <button type="button" onclick="hapusUndanganKustom(${idx})" class="hover:text-rose-600 font-bold leading-none">&times;</button>
            </span>
        `).join('');
    }

    function getSelectedLampiran() {
        const selected = [];
        sortDaftarTujuan();
        daftarTujuan.forEach(item => {
            if (selectedIds.has(Number(item.id))) {
                selected.push(formatTujuanLabel(item, formatLampiran));
            }
        });
        customUndangan.forEach(nama => selected.push(nama));
        return selected;
    }

    function renderDaftarUndangan() {
        const tabel = document.getElementById('tabel_undangan_lampiran');
        if (!tabel) return;
        tabel.innerHTML = '';

        const selected = getSelectedLampiran();

        const badge = document.getElementById('badge_selected_count');
        if (badge) badge.textContent = `${selected.length} dipilih`;

        if (selected.length === 0) {
            tabel.innerHTML = '<tr><td colspan="2" class="text-center text-gray-400 italic">Silakan centang daftar undangan di panel sebelah kiri...</td></tr>';
            return;
        }

        selected.forEach((nama, idx) => {
            const tr = document.createElement('tr');
            tr.style.pageBreakInside = 'avoid';
            tr.style.breakInside = 'avoid';
            tr.innerHTML = `<td class="w-10 py-1 align-top">${idx + 1}.</td><td class="align-top">${escapeHtml(nama)}</td>`;
            tabel.appendChild(tr);
        });
    }

    // =========================================================================
    // MODAL CRUD KELOLA MASTER DAFTAR TUJUAN / SKPD
    // =========================================================================
    function bukaModalKelolaSkpd() {
        const modal = document.getElementById('modal_kelola_skpd');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        resetFormCrudSkpd();
        renderModalSkpdTable();
    }

    function tutupModalKelolaSkpd() {
        const modal = document.getElementById('modal_kelola_skpd');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function resetFormCrudSkpd() {
        setVal('crud_id', '');
        setVal('crud_kategori', 'Dinas');
        setVal('crud_jabatan', 'Kepala');
        setVal('crud_urutan', '');
        setVal('crud_nama_instansi', '');
        const chkPlt = document.getElementById('crud_is_plt');
        if (chkPlt) chkPlt.checked = false;
        const title = document.getElementById('crud_form_title');
        if (title) title.textContent = 'Tambah Tujuan / SKPD Baru';
        const btnBatal = document.getElementById('btn_crud_batal');
        if (btnBatal) btnBatal.classList.add('hidden');
        const btnSimpan = document.getElementById('btn_crud_simpan');
        if (btnSimpan) btnSimpan.textContent = 'Simpan Data';
        updateCrudPreview();
    }

    function updateCrudPreview() {
        const draftItem = {
            is_plt: Boolean(document.getElementById('crud_is_plt')?.checked),
            jabatan: getVal('crud_jabatan'),
            nama_instansi: getVal('crud_nama_instansi'),
        };
        const pJab = document.getElementById('crud_preview_jabatan');
        const pInst = document.getElementById('crud_preview_instansi');
        if (pJab) pJab.textContent = draftItem.nama_instansi.trim() ? formatTujuanLabel(draftItem, 'dengan_jabatan') : '-';
        if (pInst) pInst.textContent = draftItem.nama_instansi.trim() ? formatTujuanLabel(draftItem, 'instansi_saja') : '-';
    }

    function refreshAllSkpdViews() {
        sortDaftarTujuan();
        initCheckboxes();
        filterSkpdList();
        renderDaftarUndangan();
        renderModalSkpdTable();
        saveDraftLocal();
    }

    function renderModalSkpdTable() {
        const tbody = document.getElementById('modal_skpd_tbody');
        const countEl = document.getElementById('modal_skpd_count');
        if (!tbody) return;
        sortDaftarTujuan();
        const kw = getVal('modal_search_skpd').trim().toLowerCase();
        const filtered = daftarTujuan.filter(it => {
            if (!kw) return true;
            const hay = `${it.kategori || ''} ${formatTujuanLabel(it, 'dengan_jabatan')} ${it.nama_instansi || ''}`.toLowerCase();
            return hay.includes(kw);
        });

        if (countEl) countEl.textContent = `${filtered.length} dari ${daftarTujuan.length} data`;

        if (filtered.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-6 text-center text-slate-400 italic">Tidak ada data SKPD yang sesuai.</td></tr>';
            return;
        }

        tbody.innerHTML = filtered.map(item => {
            const id = Number(item.id);
            const labelLengkap = formatTujuanLabel(item, 'dengan_jabatan');
            const pltBadge = item.is_plt
                ? '<span class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">Plt.</span>'
                : '';
            const toggleBtnCls = item.is_plt
                ? 'bg-amber-500 hover:bg-amber-600 text-white'
                : 'border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-amber-500';
            const toggleLabel = item.is_plt ? 'Plt. → Definitif' : 'Definitif → Plt.';

            return `
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-900/60">
                    <td class="px-3 py-2 font-mono text-slate-500">${escapeHtml(item.urutan)}</td>
                    <td class="px-3 py-2"><span class="inline-block px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[11px] font-semibold">${escapeHtml(item.kategori)}</span></td>
                    <td class="px-3 py-2 font-medium">${escapeHtml(labelLengkap)}${pltBadge}</td>
                    <td class="px-3 py-2 text-slate-600 dark:text-slate-300">${escapeHtml(item.nama_instansi)}</td>
                    <td class="px-3 py-2 text-right whitespace-nowrap space-x-1">
                        <button type="button" onclick="togglePltTujuan(${id})" class="px-2 py-1 rounded-md text-[11px] font-semibold transition-colors ${toggleBtnCls}">${toggleLabel}</button>
                        <button type="button" onclick="editTujuanItem(${id})" class="px-2 py-1 rounded-md text-[11px] font-semibold bg-blue-50 dark:bg-blue-950/50 text-[#001F5B] dark:text-[#FFC000] border border-blue-200 dark:border-blue-900 hover:opacity-85">Edit</button>
                        <button type="button" onclick="hapusTujuanItem(${id})" class="px-2 py-1 rounded-md text-[11px] font-semibold bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900 hover:opacity-85">Hapus</button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function editTujuanItem(id) {
        const item = daftarTujuan.find(it => Number(it.id) === Number(id));
        if (!item) return;
        setVal('crud_id', String(item.id));
        setVal('crud_kategori', item.kategori || 'Dinas');
        setVal('crud_jabatan', item.jabatan || '');
        setVal('crud_urutan', item.urutan !== undefined && item.urutan !== null ? String(item.urutan) : '');
        setVal('crud_nama_instansi', item.nama_instansi || '');
        const chkPlt = document.getElementById('crud_is_plt');
        if (chkPlt) chkPlt.checked = Boolean(item.is_plt);
        const title = document.getElementById('crud_form_title');
        if (title) title.textContent = `Edit Tujuan / SKPD (#${item.id})`;
        const btnBatal = document.getElementById('btn_crud_batal');
        if (btnBatal) btnBatal.classList.remove('hidden');
        const btnSimpan = document.getElementById('btn_crud_simpan');
        if (btnSimpan) btnSimpan.textContent = 'Simpan Perubahan';
        updateCrudPreview();
        document.getElementById('crud_nama_instansi')?.focus();
    }

    async function simpanCrudSkpd() {
        const id = getVal('crud_id').trim();
        const namaInstansi = getVal('crud_nama_instansi').trim();
        if (!namaInstansi) {
            alert('Nama Instansi / Dinas wajib diisi.');
            return;
        }

        const btn = document.getElementById('btn_crud_simpan');
        const prevText = btn ? btn.textContent : 'Simpan Data';
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';
        }

        const urutanRaw = getVal('crud_urutan').trim();
        const payload = {
            kategori: getVal('crud_kategori', 'Dinas'),
            is_plt: Boolean(document.getElementById('crud_is_plt')?.checked),
            jabatan: getVal('crud_jabatan').trim() || null,
            nama_instansi: namaInstansi,
            urutan: urutanRaw !== '' ? Number(urutanRaw) : null,
        };

        try {
            const url = id ? `${TUJUAN_API.base}/${id}` : TUJUAN_API.store;
            const method = id ? 'PUT' : 'POST';
            const res = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify(payload),
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok || !json.data) {
                alert(json.message || 'Gagal menyimpan data SKPD.');
                return;
            }
            if (id) {
                const idx = daftarTujuan.findIndex(it => Number(it.id) === Number(id));
                if (idx >= 0) daftarTujuan[idx] = json.data;
            } else {
                daftarTujuan.push(json.data);
            }
            resetFormCrudSkpd();
            refreshAllSkpdViews();
        } catch (e) {
            alert('Terjadi kesalahan jaringan saat menyimpan data SKPD.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = prevText;
            }
        }
    }

    async function togglePltTujuan(id) {
        try {
            const res = await fetch(`${TUJUAN_API.base}/${id}/toggle-plt`, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok || !json.data) {
                alert(json.message || 'Gagal mengubah status Plt.');
                return;
            }
            const idx = daftarTujuan.findIndex(it => Number(it.id) === Number(id));
            if (idx >= 0) daftarTujuan[idx] = json.data;
            if (getVal('crud_id') === String(id)) {
                const chkPlt = document.getElementById('crud_is_plt');
                if (chkPlt) chkPlt.checked = Boolean(json.data.is_plt);
                updateCrudPreview();
            }
            refreshAllSkpdViews();
        } catch (e) {
            alert('Terjadi kesalahan jaringan saat mengubah status Plt.');
        }
    }

    async function hapusTujuanItem(id) {
        const item = daftarTujuan.find(it => Number(it.id) === Number(id));
        const label = item ? formatTujuanLabel(item, 'dengan_jabatan') : `#${id}`;
        if (!confirm(`Hapus "${label}" dari daftar master tujuan surat?`)) return;

        try {
            const res = await fetch(`${TUJUAN_API.base}/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
            });
            if (!res.ok) {
                const json = await res.json().catch(() => ({}));
                alert(json.message || 'Gagal menghapus data SKPD.');
                return;
            }
            daftarTujuan = daftarTujuan.filter(it => Number(it.id) !== Number(id));
            selectedIds.delete(Number(id));
            if (getVal('crud_id') === String(id)) resetFormCrudSkpd();
            refreshAllSkpdViews();
        } catch (e) {
            alert('Terjadi kesalahan jaringan saat menghapus data SKPD.');
        }
    }

    function dragElement(elmnt) {
        if (!elmnt) return;
        let pos1 = 0, pos2 = 0, pos3 = 0, pos4 = 0;
        elmnt.onmousedown = dragMouseDown;

        function dragMouseDown(e) {
            e = e || window.event;
            const rect = elmnt.getBoundingClientRect();
            if (e.clientX > rect.right - 20 && e.clientY > rect.bottom - 20) return;
            e.preventDefault();
            pos3 = e.clientX;
            pos4 = e.clientY;
            document.onmouseup = closeDragElement;
            document.onmousemove = elementDrag;
        }
        function elementDrag(e) {
            e = e || window.event;
            e.preventDefault();
            pos1 = pos3 - e.clientX;
            pos2 = pos4 - e.clientY;
            pos3 = e.clientX;
            pos4 = e.clientY;
            elmnt.style.top = (elmnt.offsetTop - pos2) + 'px';
            elmnt.style.left = (elmnt.offsetLeft - pos1) + 'px';
            elmnt.style.right = 'auto';
            elmnt.style.bottom = 'auto';
        }
        function closeDragElement() {
            document.onmouseup = null;
            document.onmousemove = null;
        }
    }

    function resetPosisiQR() {
        const box = document.getElementById('box_qr_draggable');
        if (!box) return;
        box.style.top = 'auto';
        box.style.left = 'auto';
        box.style.bottom = '20px';
        box.style.right = '150px';
        box.style.width = '112px';
        box.style.height = '112px';
    }

    function hapusQR() {
        const box = document.getElementById('box_qr_draggable');
        const img = document.getElementById('out_img_qr');
        const input = document.getElementById('in_qr_code');
        if (img) img.src = '';
        if (box) {
            box.classList.add('hidden');
            box.style.display = 'none';
        }
        if (input) input.value = '';
    }

    window.previewQRCode = function (event) {
        const file = event.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            const box = document.getElementById('box_qr_draggable');
            const img = document.getElementById('out_img_qr');
            if (box && img) {
                img.src = e.target.result;
                box.classList.remove('hidden');
                box.style.display = 'block';
                resetPosisiQR();
                updatePreview();
            }
        };
        reader.readAsDataURL(file);
    };

    function setPreviewZoom(scale) {
        currentZoom = Number(scale) || 1;
        const wrap = document.getElementById('preview-zoom-wrap');
        if (wrap) {
            wrap.style.zoom = String(currentZoom);
        }
        document.querySelectorAll('.zoom-btn').forEach(btn => {
            const z = Number(btn.dataset.zoom);
            if (z === currentZoom) {
                btn.className = 'zoom-btn px-2.5 py-1 rounded-md text-xs font-semibold border border-transparent bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]';
            } else {
                btn.className = 'zoom-btn px-2.5 py-1 rounded-md text-xs font-semibold border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200';
            }
        });
    }

    async function ambilNomorOtomatis() {
        const btn = document.getElementById('btn-nomor-auto');
        const hint = document.getElementById('hint_nomor_auto');
        const klasifikasi = (getVal('in_klasifikasi_manual', '000.9.2') || '000.9.2').trim();
        const tgl = getVal('in_tgl_surat') || TODAY_ISO;
        const tahun = tgl.slice(0, 4) || CURRENT_YEAR;

        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Mengambil...';
        }

        try {
            const url = `{{ route('surat.nextNumber') }}?klasifikasi=${encodeURIComponent(klasifikasi)}&tahun=${encodeURIComponent(tahun)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json().catch(() => ({}));
            if (res.ok && json.next_number) {
                setVal('in_nomor', json.next_number);
                updatePreview();
                if (hint) {
                    hint.textContent = json.last_nomor_surat
                        ? `Saran +1 dari arsip terakhir: ${json.last_nomor_surat}`
                        : 'Belum ada surat keluar sebelumnya pada klasifikasi ini, dimulai dari 001.';
                    hint.classList.remove('hidden');
                }
            }
        } catch (e) {
            if (hint) {
                hint.textContent = 'Gagal mengambil nomor otomatis. Silakan isi manual.';
                hint.classList.remove('hidden');
            }
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Nomor Otomatis';
            }
        }
    }

    async function exportKeWord() {
        const btn = document.getElementById('btn-export-word');
        const originalHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span>Mengekspor...</span>';
        }

        try {
            const qrBox = document.getElementById('box_qr_draggable');
            const qrImg = document.getElementById('out_img_qr');
            const qrVisible = qrBox && !qrBox.classList.contains('hidden') && qrBox.style.display !== 'none';
            const qrSrc = (qrVisible && qrImg && typeof qrImg.src === 'string' && qrImg.src.startsWith('data:image/'))
                ? qrImg.src
                : null;

            const perihal = getVal('in_perihal').trim();
            const payload = {
                jenis_surat: 'undangan',
                instansi: getVal('in_instansi', 'setda'),
                klasifikasi: (getVal('in_klasifikasi_manual', '000.9.2') || '000.9.2').trim(),
                nomor: getVal('in_nomor').trim(),
                suffix: getVal('in_suffix'),
                sifat: getVal('in_sifat', 'Biasa'),
                tgl_surat: getVal('in_tgl_surat'),
                perihal: perihal,
                tujuan: getVal('in_tujuan'),
                tempat_tujuan: getVal('in_tempat_tujuan'),
                pembuka: getVal('in_pembuka'),
                penutup: getVal('in_penutup'),
                hari_tanggal: document.getElementById('out_hari_tanggal')?.innerText || '...........................',
                waktu: getVal('in_waktu'),
                tempat_acara: getVal('in_tempat_acara'),
                acara: getVal('in_acara'),
                ttd_mode: getVal('in_ttd_mode', 'kosong'),
                ttd_jabatan: getVal('in_ttd_jabatan'),
                ttd_nama: getVal('in_ttd_nama'),
                ttd_pangkat: getVal('in_ttd_pangkat'),
                ttd_nip: getVal('in_ttd_nip'),
                qr_base64: qrSrc,
                tembusan: getVal('in_tembusan').split('\n').map(l => l.trim()).filter(Boolean),
                lampiran: getVal('in_lampiran', 'ya'),
                daftar_lampiran: getSelectedLampiran(),
            };

            const res = await fetch("{{ route('template.surat.exportWord') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/vnd.openxmlformats-officedocument.wordprocessingml.document, application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify(payload),
            });

            if (!res.ok) {
                const err = await res.json().catch(() => ({}));
                alert(err.message || 'Gagal mengekspor dokumen ke Microsoft Word.');
                return;
            }

            const blob = await res.blob();
            let filename = 'Surat_Undangan_' + (perihal.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '').slice(0, 60) || 'SIJANTUNG') + '.docx';
            const disp = res.headers.get('Content-Disposition') || '';
            const match = disp.match(/filename="?([^";]+)"?/i);
            if (match && match[1]) filename = match[1];

            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1500);
        } catch (e) {
            alert('Terjadi kesalahan jaringan saat mengekspor file Word (.docx).');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }
    }

    async function simpanDanCetak() {
        const klasifikasi = (getVal('in_klasifikasi_manual', '000.9.2') || '000.9.2').trim();
        const noDepan = getVal('in_nomor').trim();
        const noSuffix = getVal('in_suffix');
        const nomorSurat = `${klasifikasi}/${noDepan}${noSuffix}`;

        const perihal = getVal('in_perihal').trim();
        const tanggalSurat = getVal('in_tgl_surat');
        const instansi = getVal('in_instansi', 'setda');
        const pengirim = instansi === 'setda' ? 'Sekretariat Daerah' : 'Bappelitbang';

        if (!noDepan || !tanggalSurat) {
            alert('Mohon isi Nomor Urut Surat dan Tanggal Pembuatan Surat sebelum mencetak!');
            return;
        }

        const btnCetak = document.getElementById('btn-cetak');
        const teksAsli = btnCetak.innerHTML;
        btnCetak.innerHTML = 'Menyimpan...';
        btnCetak.disabled = true;

        document.title = 'Surat Undangan - ' + (perihal || 'SIJANTUNG');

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
                    nomor_surat: nomorSurat,
                    perihal: perihal || 'Surat Undangan',
                    tanggal_surat: tanggalSurat,
                    pengirim: pengirim,
                    status: 'Keluar',
                }),
            });

            if (!response.ok) {
                const err = await response.json().catch(() => ({}));
                alert(err.message || 'Gagal mencatat ke arsip surat, melanjutkan proses cetak.');
            }
        } catch (error) {
            alert('Terjadi kesalahan jaringan saat mencatat surat, melanjutkan proses cetak.');
        } finally {
            btnCetak.innerHTML = teksAsli;
            btnCetak.disabled = false;
            resetScroll();
            setTimeout(() => window.print(), 100);
        }
    }

    function initFlatpickr() {
        const tglInput = document.getElementById('in_tgl_acara');
        if (!tglInput || tglInput._flatpickr) return;
        if (typeof flatpickr === 'undefined') {
            setTimeout(initFlatpickr, 50);
            return;
        }
        flatpickr(tglInput, {
            mode: 'range',
            dateFormat: 'Y-m-d',
            locale: (flatpickr.l10ns && flatpickr.l10ns.id) ? 'id' : undefined,
            onChange: function (selectedDates) {
                window.backupTglAcara = selectedDates;
                updatePreview();
            },
        });
        if (tglInput.value) {
            const parts = tglInput.value.split(' to ').filter(Boolean);
            if (parts.length > 0) {
                tglInput._flatpickr.setDate(parts, false);
                window.backupTglAcara = tglInput._flatpickr.selectedDates;
            }
        }
    }

    function initUndanganTemplate() {
        const container = document.getElementById('checkbox_container');
        if (!container || container.dataset.initialized === 'true') return;
        container.dataset.initialized = 'true';

        window.backupTglAcara = null;
        updateFormatLampiranButtons();
        updateKategoriButtons();
        initCheckboxes();
        const restored = restoreDraftLocal();
        if (!restored) {
            setVal('in_ttd_mode', getVal('in_instansi', 'setda') === 'bappelitbang' ? 'tte' : 'kosong');
            updateTtdModeButtons(getVal('in_ttd_mode', 'kosong'));
        }
        filterSkpdList();
        updatePreview();
        dragElement(document.getElementById('box_qr_draggable'));
        initFlatpickr();
    }

    window.updatePreview = updatePreview;
    window.saveDraftLocal = saveDraftLocal;
    window.renderDaftarUndangan = renderDaftarUndangan;
    window.simpanDanCetak = simpanDanCetak;
    window.exportKeWord = exportKeWord;
    window.resetFormUndangan = resetFormUndangan;
    window.setTtdMode = setTtdMode;
    window.applyPejabatPreset = applyPejabatPreset;
    window.onKlasifikasiSelectChange = onKlasifikasiSelectChange;
    window.onInstansiChange = onInstansiChange;
    window.onTembusanManualInput = onTembusanManualInput;
    window.applyFrasaPreset = applyFrasaPreset;
    window.setQuickValue = setQuickValue;
    window.filterSkpdList = filterSkpdList;
    window.pilihSemuaSkpd = pilihSemuaSkpd;
    window.bersihkanSkpd = bersihkanSkpd;
    window.toggleTujuanSelection = toggleTujuanSelection;
    window.setFormatLampiran = setFormatLampiran;
    window.setKategoriFilter = setKategoriFilter;
    window.bukaModalKelolaSkpd = bukaModalKelolaSkpd;
    window.tutupModalKelolaSkpd = tutupModalKelolaSkpd;
    window.resetFormCrudSkpd = resetFormCrudSkpd;
    window.updateCrudPreview = updateCrudPreview;
    window.renderModalSkpdTable = renderModalSkpdTable;
    window.simpanCrudSkpd = simpanCrudSkpd;
    window.editTujuanItem = editTujuanItem;
    window.togglePltTujuan = togglePltTujuan;
    window.hapusTujuanItem = hapusTujuanItem;
    window.tambahUndanganKustom = tambahUndanganKustom;
    window.hapusUndanganKustom = hapusUndanganKustom;
    window.resetPosisiQR = resetPosisiQR;
    window.hapusQR = hapusQR;
    window.setPreviewZoom = setPreviewZoom;
    window.ambilNomorOtomatis = ambilNomorOtomatis;
    window.__initUndanganPage = initUndanganTemplate;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initUndanganTemplate, { once: true });
    } else {
        initUndanganTemplate();
    }
    if (!window.__undanganNavListener) {
        window.__undanganNavListener = true;
        document.addEventListener('livewire:navigated', () => {
            if (typeof window.__initUndanganPage === 'function') window.__initUndanganPage();
        });
    }
})();
</script>
</x-app-layout>
