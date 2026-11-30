<x-app-layout>
    <style>
        @media print {
            ::-webkit-scrollbar {
                display: none !important;
            }
            * {
                scrollbar-width: none !important;
            }
            body * { visibility: hidden; }
            #print-area, #print-area * { visibility: visible; }
            
            #print-area { 
                position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 0; box-shadow: none; 
                display: block !important;
            }
            .no-print { display: none !important; }
            
            @page { 
                size: A4 portrait; 
                margin: 10mm 15mm; 
            } 
            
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
            padding: 12mm 15mm;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            margin: 0 auto;
            color: black;
            font-family: 'Arial', sans-serif;
            font-size: 11pt;
            line-height: 1.4;
        }
    </style>

    @php
        $rkaRows = \App\Models\Rka::all();
        $defaultProgram = '5.01.01 PENUNJANG URUSAN PEMERINTAHAN DAERAH KABUPATEN/KOTA';
        $defaultKegiatan = '5.01.01.2.06 Administrasi Umum Perangkat Daerah';
        $defaultSubKegiatan = '5.01.01.2.06.0009 Penyelenggaraan Rapat Koordinasi dan Konsultasi SKPD';
        $defaultRekBelanja = 'Belanja Makanan dan Minuman Rapat';
        $defaultKodeRek = '5.1.02.01.001.00052';

        $rkaHierarchy = [];

        // Always ensure default preset exists
        $rkaHierarchy[$defaultKegiatan][$defaultSubKegiatan][] = [
            'program' => $defaultProgram,
            'rek_belanja' => $defaultRekBelanja,
            'kode_rekening' => $defaultKodeRek,
        ];

        foreach ($rkaRows as $row) {
            $keg = trim($row->kegiatan ?? '');
            $sub = trim($row->sub_kegiatan ?? '');
            if ($keg !== '' && $sub !== '') {
                $rkaHierarchy[$keg][$sub][] = [
                    'program' => trim($row->program ?? $defaultProgram),
                    'rek_belanja' => trim($row->nama ?? $defaultRekBelanja),
                    'kode_rekening' => trim($row->kode ?? $defaultKodeRek),
                ];
            }
        }
    @endphp

    <x-slot name="header">
        <div class="flex justify-between items-center no-print">
            <h2 class="text-sm font-semibold text-[#001F5B] dark:text-[#FFC000]">
                Template Kuitansi SPJ Makan & Minum
            </h2>
            <div class="flex items-center gap-2">
                <button id="btn-cetak" onclick="simpanDanCetak()" class="bg-[#001F5B] hover:bg-[#001744] text-white dark:bg-[#FFC000] dark:hover:bg-[#e6ad00] dark:text-[#001F5B] px-3.5 py-1.5 rounded shadow text-xs font-semibold flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-4 flex flex-col lg:flex-row gap-6 items-start max-w-full px-2 sm:px-4 lg:px-6">
        
        <!-- PANEL KIRI (PENGATURAN) -->
        <div class="w-full lg:w-1/3 bg-white dark:bg-[#0f172a] rounded-lg shadow-sm p-5 overflow-y-auto no-print border border-[#e2e8f0] dark:border-[#1e293b]" style="max-height: 85vh;">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-2 mb-4">
                <h3 class="font-bold text-xs uppercase tracking-wider text-[#001F5B] dark:text-[#FFC000]">Pengaturan SPJ Makan & Minum</h3>
            </div>
            
            <div class="space-y-4 text-xs">

                <!-- 1. Cascading Anggaran RKA -->
                <div>
                    <h4 class="font-semibold text-[11px] text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider mb-2">Anggaran & Rekening (RKA)</h4>
                    <div class="space-y-2.5">
                        <div>
                            <label class="block text-slate-700 dark:text-slate-300 font-medium mb-1">Kegiatan</label>
                            <select id="in_kegiatan" onchange="onKegiatanChange()" class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5 focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            </select>
                        </div>
                        <div>
                            <label class="block text-slate-700 dark:text-slate-300 font-medium mb-1">Sub Kegiatan</label>
                            <select id="in_sub_kegiatan" onchange="onSubKegiatanChange()" class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1.5 px-2.5 focus:border-[#001F5B] dark:focus:border-[#FFC000]">
                            </select>
                        </div>
                        <div>
                            <label class="block text-slate-700 dark:text-slate-300 font-medium mb-1">Program</label>
                            <input type="text" id="in_program" onkeyup="updatePreview()" class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2.5">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-slate-700 dark:text-slate-300 font-medium mb-1">Rek. Belanja</label>
                                <input type="text" id="in_rek_belanja" onkeyup="updatePreview()" class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2.5">
                            </div>
                            <div>
                                <label class="block text-slate-700 dark:text-slate-300 font-medium mb-1">Kode Rekening</label>
                                <input type="text" id="in_kode_rekening" onkeyup="updatePreview()" class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2.5">
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="border-slate-200 dark:border-slate-800">

                <!-- 2. Penyedia / Rekening -->
                <div>
                    <h4 class="font-semibold text-[11px] text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider mb-2">Penyedia / Rekening Penerima</h4>
                    <div class="space-y-2.5">
                        <div>
                            <label class="block text-slate-700 dark:text-slate-300 font-medium mb-1">Nama Penyedia / Catering</label>
                            <input type="text" id="in_nama_penyedia" onkeyup="updatePreview()" value="RM. Selera Rasa" class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2.5">
                        </div>
                        <div>
                            <label class="block text-slate-700 dark:text-slate-300 font-medium mb-1">Nama Pimpinan / Pemilik</label>
                            <input type="text" id="in_nama_pemilik" onkeyup="updatePreview()" value="Hj. Rusminah" class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2.5">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-slate-700 dark:text-slate-300 font-medium mb-1">Nama Bank</label>
                                <input type="text" id="in_nama_bank" onkeyup="updatePreview()" value="Bank Kalsel" class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2.5">
                            </div>
                            <div>
                                <label class="block text-slate-700 dark:text-slate-300 font-medium mb-1">Nomor Rekening</label>
                                <input type="text" id="in_nomor_rek" onkeyup="updatePreview()" value="0060328002692" class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2.5">
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="border-slate-200 dark:border-slate-800">

                <!-- 3. Detail Kuitansi & Keperluan -->
                <div>
                    <h4 class="font-semibold text-[11px] text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider mb-2">Detail Kwitansi & Keperluan</h4>
                    <div class="space-y-2.5">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-slate-700 dark:text-slate-300 font-medium mb-1">Nomor Nota / Kwitansi</label>
                                <input type="text" id="in_no_nota" onkeyup="updatePreview()" value="001/NOTA/VII/2026" class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2.5">
                            </div>
                            <div>
                                <label class="block text-slate-700 dark:text-slate-300 font-medium mb-1">Tanggal Kwitansi</label>
                                <input type="date" id="in_tgl_kuitansi" onchange="updatePreview()" class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2.5">
                            </div>
                        </div>
                        <div>
                            <label class="block text-slate-700 dark:text-slate-300 font-medium mb-1">Keperluan Konsumsi Kegiatan</label>
                            <textarea id="in_keperluan" onkeyup="updatePreview()" rows="2" class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2.5">Pembayaran Belanja Makanan dan Minuman Rapat Koordinasi Penyusunan RKPD Kabupaten Tapin Tahun 2026 dengan rincian terlampir</textarea>
                        </div>
                    </div>
                </div>

                <hr class="border-slate-200 dark:border-slate-800">

                <!-- 4. Rincian Item Konsumsi -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="font-semibold text-[11px] text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Item Belanja Konsumsi</h4>
                        <button type="button" onclick="addItem()" class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-[#001F5B] dark:text-[#FFC000] border border-slate-200 dark:border-slate-700 flex items-center gap-1 transition-colors">
                            <span>+ Tambah Item</span>
                        </button>
                    </div>

                    <div id="items-form-container" class="space-y-2">
                        <!-- Populated by JS -->
                    </div>
                </div>

                <hr class="border-slate-200 dark:border-slate-800">

                <!-- 5. Upload Gambar Lampiran SPJ -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="font-semibold text-[11px] text-[#001F5B] dark:text-[#FFC000] uppercase tracking-wider">Foto Lampiran SPJ (Nota / Dokumentasi)</h4>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center gap-2">
                            <input type="file" id="in_images" accept="image/*" multiple class="hidden" onchange="handleImageUpload(event)">
                            <button type="button" onclick="document.getElementById('in_images').click()" class="w-full py-1.5 px-3 rounded text-xs font-medium bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-[#001F5B] dark:text-[#FFC000] border border-slate-200 dark:border-slate-700 flex items-center justify-center gap-1.5 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>+ Tambah Gambar Lampiran</span>
                            </button>
                        </div>

                        <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 pt-1">
                            <span>Grid Lampiran:</span>
                            <div class="flex items-center gap-1">
                                <button type="button" id="btn-col-1" onclick="setImageGridCols(1)" class="px-2 py-0.5 rounded text-[11px] bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300">1 Kolom</button>
                                <button type="button" id="btn-col-2" onclick="setImageGridCols(2)" class="px-2 py-0.5 rounded text-[11px] font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]">2 Kolom</button>
                            </div>
                        </div>

                        <div id="images-list-container" class="space-y-1.5 mt-2">
                            <!-- Populated by JS -->
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- PANEL KANAN (A4 PREVIEW) -->
        <div class="w-full lg:w-2/3 overflow-x-auto flex flex-col items-center gap-8 pb-10 print:block print:gap-0 print:pb-0" id="print-area">
            
            <!-- HALAMAN 1: KUITANSI UTAMA -->
            <div class="a4-container relative text-[11pt]">
                <!-- KOP Surat -->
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

                <!-- Detail Program RKA -->
                <table class="w-full text-[10pt] mb-4 leading-tight">
                    <tr>
                        <td class="w-28 align-top">Program</td>
                        <td class="w-3 align-top">:</td>
                        <td id="out_program"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Kegiatan</td>
                        <td class="align-top">:</td>
                        <td id="out_kegiatan"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Sub Kegiatan</td>
                        <td class="align-top">:</td>
                        <td id="out_sub_kegiatan"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Rek. Belanja</td>
                        <td class="align-top">:</td>
                        <td id="out_rek_belanja"></td>
                    </tr>
                    <tr>
                        <td class="align-top">Kode Rekening</td>
                        <td class="align-top">:</td>
                        <td id="out_kode_rekening"></td>
                    </tr>
                    <tr>
                        <td class="align-top">No. BKU</td>
                        <td class="align-top">:</td>
                        <td><span class="w-20 inline-block border-b border-black"></span> / BK / <span id="out_bku_subkeg">06.0009</span> /BAPPELITBANG/{{ date('Y') }}</td>
                    </tr>
                </table>

                <!-- Judul KUITANSI -->
                <div class="text-center mb-5">
                    <h3 class="text-xl font-bold inline-block border-b-2 border-black tracking-widest uppercase">KUITANSI</h3>
                </div>

                <!-- Detail Pembayaran -->
                <table class="w-full text-[10.5pt] mb-5 leading-normal">
                    <tr>
                        <td class="w-36 align-top">Sudah terima dari</td>
                        <td class="w-3 align-top">:</td>
                        <td>Bendahara Pengeluaran Bappelitbang Kabupaten Tapin</td>
                    </tr>
                    <tr>
                        <td class="align-top">Uang sejumlah</td>
                        <td class="align-top">:</td>
                        <td class="font-bold italic" id="out_uang_terbilang">-</td>
                    </tr>
                    <tr>
                        <td class="align-top">Untuk keperluan</td>
                        <td class="align-top">:</td>
                        <td class="text-justify" id="out_keperluan">-</td>
                    </tr>
                    <tr><td colspan="3" class="h-2"></td></tr>
                    <tr>
                        <td class="align-top">Nama Rekening</td>
                        <td class="align-top">:</td>
                        <td id="out_nama_rek">-</td>
                    </tr>
                    <tr>
                        <td class="align-top">Nomor Rekening</td>
                        <td class="align-top">:</td>
                        <td id="out_nomor_rek">-</td>
                    </tr>
                    <tr>
                        <td class="align-top">Nama Bank</td>
                        <td class="align-top">:</td>
                        <td id="out_nama_bank">-</td>
                    </tr>
                </table>

                <!-- Terbilang Kotak & Telah Diperiksa -->
                <div class="flex justify-between items-end mb-6">
                    <div class="border-[2px] border-black bg-gray-100/70 p-2.5 flex items-center min-w-[240px]">
                        <span class="italic font-bold text-base mr-3">Terbilang</span>
                        <span class="font-bold text-base italic">: Rp.</span>
                        <span class="font-bold text-base ml-4" id="out_uang_angka">0</span>
                    </div>
                    
                    <!-- Box Telah Diperiksa -->
                    <div class="border border-black p-2.5 w-60 text-xs text-center">
                        <p class="mb-3 font-medium">Telah diperiksa oleh PPK-SKPD</p>
                        <p class="text-left mb-5">Tanggal : .................................</p>
                        <p class="text-left">Paraf &nbsp; :</p>
                    </div>
                </div>

                <!-- TTD 4 Pihak -->
                <div class="border border-black w-full text-center text-[10pt]">
                    <div class="flex">
                        <div class="w-1/2 p-3 border-r border-black flex flex-col justify-between" style="min-height: 160px;">
                            <div>
                                <p>Mengetahui</p>
                                <p>Pejabat Pelaksana Teknis Kegiatan,</p>
                            </div>
                            <div>
                                <p class="font-bold underline decoration-1 underline-offset-2">SITI NUR AZIZAH, S.Kom.</p>
                                <p>NIP 198501122009042004</p>
                            </div>
                        </div>
                        <div class="w-1/2 p-3 flex flex-col justify-between" style="min-height: 160px;">
                            <div>
                                <p>Rantau, <span class="out_tgl_kuitansi">-</span></p>
                                <p>Yang Menerima :</p>
                                <p class="font-semibold out_nama_penyedia">-</p>
                            </div>
                            <div>
                                <p class="font-bold underline decoration-1 underline-offset-2 out_nama_pemilik">-</p>
                                <p>Penyedia / Rekanan</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex border-t border-black">
                        <div class="w-1/2 p-3 border-r border-black flex flex-col justify-between" style="min-height: 160px;">
                            <div>
                                <p>Mengetahui / Menyetujui :</p>
                                <p>Pengguna Anggaran,</p>
                            </div>
                            <div>
                                <p class="font-bold underline decoration-1 underline-offset-2">Dr. H. MEIDY HARRIS PRAYOGA, S.E.,M.E., CGRE.</p>
                                <p>Pembina Tingkat I IV/b</p>
                                <p>NIP 198405222008031001</p>
                            </div>
                        </div>
                        <div class="w-1/2 p-3 flex flex-col justify-between" style="min-height: 160px;">
                            <div>
                                <p>Lunas Dibayar Tanggal : ............................ {{ date('Y') }}</p>
                                <p>Bendahara Pengeluaran</p>
                                <p>BAPPELITBANG KAB. TAPIN,</p>
                            </div>
                            <div>
                                <p class="font-bold underline decoration-1 underline-offset-2">MUHAMMAD SYAHDANI, S.Ak.</p>
                                <p>NIP 197509012009011006</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- HALAMAN 2: SATU LAMPIRAN SURAT SAJA (RINCIAN BELANJA + DOKUMENTASI/NOTA) -->
            <div class="a4-container relative mt-10 print:mt-0 page-break text-[10pt]">
                
                <div class="text-center font-bold underline underline-offset-2 mb-4 mt-2 text-sm uppercase tracking-wide">
                    RINCIAN BELANJA MAKANAN DAN MINUMAN
                </div>

                <!-- Info Header Lampiran -->
                <table class="w-full mb-3 text-[9.5pt] leading-tight">
                    <tr>
                        <td class="w-24 align-top">Kegiatan</td>
                        <td class="w-2 align-top">:</td>
                        <td class="out_kegiatan_text"></td>
                        <td class="w-24 align-top">No. Nota</td>
                        <td class="w-2 align-top">:</td>
                        <td class="w-40 align-top font-medium" id="out_no_nota_text">-</td>
                    </tr>
                    <tr>
                        <td class="align-top">Sub Kegiatan</td>
                        <td class="align-top">:</td>
                        <td class="out_sub_kegiatan_text"></td>
                        <td class="align-top">Tanggal</td>
                        <td class="align-top">:</td>
                        <td class="align-top out_tgl_kuitansi">-</td>
                    </tr>
                    <tr>
                        <td class="align-top">Kode Rekening</td>
                        <td class="align-top">:</td>
                        <td colspan="4" class="out_kode_rek_text"></td>
                    </tr>
                </table>

                <!-- Tabel Rincian Belanja -->
                <table class="w-full border-collapse border border-black mb-3 text-center text-[9.5pt]">
                    <thead>
                        <tr class="bg-gray-100/70">
                            <th class="border border-black p-1.5 w-8">No</th>
                            <th class="border border-black p-1.5">Uraian Rincian Belanja</th>
                            <th class="border border-black p-1.5 w-16">Volume</th>
                            <th class="border border-black p-1.5 w-16">Satuan</th>
                            <th class="border border-black p-1.5 w-28">Harga Satuan (Rp.)</th>
                            <th class="border border-black p-1.5 w-28">Jumlah (Rp.)</th>
                        </tr>
                    </thead>
                    <tbody id="out_items_table_body">
                        <!-- Populated by JS -->
                    </tbody>
                    <tfoot>
                        <tr class="font-bold bg-gray-50/50">
                            <td colspan="5" class="border border-black p-1.5 text-left">Total Biaya Belanja Makanan dan Minuman</td>
                            <td class="border border-black p-1.5 text-right" id="out_total_tabel">Rp. 0</td>
                        </tr>
                        <tr>
                            <td colspan="6" class="border border-black p-1.5 text-left italic">Terbilang : <span id="out_terbilang_tabel" class="font-semibold">-</span></td>
                        </tr>
                    </tfoot>
                </table>

                <!-- TTD Ringkas Hal 2 -->
                <div class="flex justify-between items-start mb-3 text-[9.5pt]">
                    <div class="w-64 text-center">
                        <p>Mengetahui</p>
                        <p class="mb-14">Pejabat Pelaksana Teknis Kegiatan,</p>
                        <p class="font-bold underline decoration-1 underline-offset-2">SITI NUR AZIZAH, S.Kom.</p>
                        <p>NIP 198501122009042004</p>
                    </div>
                    <div class="w-64 text-center">
                        <p>Rantau, <span class="out_tgl_kuitansi">-</span></p>
                        <p class="mb-14">Yang Menerima :</p>
                        <p class="font-bold underline decoration-1 underline-offset-2 out_nama_pemilik">-</p>
                        <p class="out_nama_penyedia font-medium">-</p>
                    </div>
                </div>

                <!-- Bagian Lampiran Dokumentasi / Nota SPJ (Tetap di Halaman 2) -->
                <div class="border-t border-black/40 pt-2 mt-2">
                    <div class="text-center font-bold text-[9.5pt] mb-2 uppercase tracking-wide">
                        LAMPIRAN DOKUMENTASI / NOTA PENDUKUNG
                    </div>
                    <div id="out_images_placeholder" class="border border-dashed border-gray-400 p-2 text-center text-[9pt] text-gray-500 italic">
                        (Foto nota belanja atau dokumentasi kegiatan dapat ditambahkan melalui menu Tambah Gambar di panel samping)
                    </div>
                    <div id="out_images_grid" class="hidden">
                        <!-- Populated by JS -->
                    </div>
                </div>

            </div>
        </div>
    </div>

<script>
(() => {
    // 1. Data RKA Hierarchy dari PHP
    const rkaHierarchy = @json($rkaHierarchy);
    const defaultProgram = @json($defaultProgram);
    const defaultKegiatan = @json($defaultKegiatan);
    const defaultSubKegiatan = @json($defaultSubKegiatan);
    const defaultRekBelanja = @json($defaultRekBelanja);
    const defaultKodeRek = @json($defaultKodeRek);

    // 2. Data Item Belanja Makan & Minum
    let items = [
        { uraian: 'Nasi Kotak (Makan Siang Rapat)', volume: 40, satuan: 'Kotak', harga: 35000 },
        { uraian: 'Kudapan / Snack Box', volume: 40, satuan: 'Kotak', harga: 15000 }
    ];

    // 3. Data Gambar Dokumentasi & Nota
    let spjImages = [];
    let imageGridCols = 2;

    // Helper: Terbilang Bahasa Indonesia
    function terbilang(angka) {
        var bilangan = [
            "", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"
        ];
        var text = "";

        if (angka < 12) {
            text = " " + bilangan[angka];
        } else if (angka < 20) {
            text = terbilang(angka - 10) + " Belas";
        } else if (angka < 100) {
            text = terbilang(Math.floor(angka / 10)) + " Puluh" + terbilang(angka % 10);
        } else if (angka < 200) {
            text = " Seratus" + terbilang(angka - 100);
        } else if (angka < 1000) {
            text = terbilang(Math.floor(angka / 100)) + " Ratus" + terbilang(angka % 100);
        } else if (angka < 2000) {
            text = " Seribu" + terbilang(angka - 1000);
        } else if (angka < 1000000) {
            text = terbilang(Math.floor(angka / 1000)) + " Ribu" + terbilang(angka % 1000);
        } else if (angka < 1000000000) {
            text = terbilang(Math.floor(angka / 1000000)) + " Juta" + terbilang(angka % 1000000);
        } else if (angka < 1000000000000) {
            text = terbilang(Math.floor(angka / 1000000000)) + " Milyar" + terbilang(angka % 1000000000);
        } else if (angka < 1000000000000000) {
            text = terbilang(Math.floor(angka / 1000000000000)) + " Trilyun" + terbilang(angka % 1000000000000);
        }
        return text;
    }

    function formatRupiah(angka) {
        return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0 }).format(angka);
    }

    function formatTanggal(dateStr) {
        if(!dateStr) return '..........................';
        const bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const d = new Date(dateStr);
        if(isNaN(d.getTime())) return dateStr;
        return `${d.getDate()} ${bulan[d.getMonth()]} ${d.getFullYear()}`;
    }

    function extractSubKegCode(text) {
        if (!text) return '06.0009';
        const firstToken = text.trim().split(' ')[0];
        const parts = firstToken.split('.');
        if (parts.length >= 2) {
            return parts.slice(-2).join('.');
        }
        return firstToken || '06.0009';
    }

    // Inisialisasi Cascading Dropdowns
    function initCascadingDropdowns() {
        const kegSelect = document.getElementById('in_kegiatan');
        kegSelect.innerHTML = '';

        const kegKeys = Object.keys(rkaHierarchy);
        kegKeys.forEach(keg => {
            const opt = document.createElement('option');
            opt.value = keg;
            opt.textContent = keg;
            if (keg === defaultKegiatan) opt.selected = true;
            kegSelect.appendChild(opt);
        });

        if (!kegSelect.value && kegKeys.length > 0) {
            kegSelect.value = kegKeys[0];
        }

        populateSubKegiatan();
    }

    function populateSubKegiatan() {
        const keg = document.getElementById('in_kegiatan').value;
        const subSelect = document.getElementById('in_sub_kegiatan');
        subSelect.innerHTML = '';

        const subObj = rkaHierarchy[keg] || {};
        const subKeys = Object.keys(subObj);
        subKeys.forEach(sub => {
            const opt = document.createElement('option');
            opt.value = sub;
            opt.textContent = sub;
            if (sub === defaultSubKegiatan) opt.selected = true;
            subSelect.appendChild(opt);
        });

        if (!subSelect.value && subKeys.length > 0) {
            subSelect.value = subKeys[0];
        }

        applySelectedRkaDetails();
    }

    function onKegiatanChange() {
        populateSubKegiatan();
    }

    function onSubKegiatanChange() {
        applySelectedRkaDetails();
    }

    function applySelectedRkaDetails() {
        const keg = document.getElementById('in_kegiatan').value;
        const sub = document.getElementById('in_sub_kegiatan').value;
        const details = (rkaHierarchy[keg] && rkaHierarchy[keg][sub] && rkaHierarchy[keg][sub][0]) ? rkaHierarchy[keg][sub][0] : null;

        document.getElementById('in_program').value = details?.program || defaultProgram;
        document.getElementById('in_rek_belanja').value = details?.rek_belanja || defaultRekBelanja;
        document.getElementById('in_kode_rekening').value = details?.kode_rekening || defaultKodeRek;

        updatePreview();
    }

    // Item Belanja Management
    function renderItemsForm() {
        const container = document.getElementById('items-form-container');
        if (!container) return;
        container.innerHTML = '';

        items.forEach((item, index) => {
            const row = document.createElement('div');
            row.className = 'p-2.5 rounded bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 space-y-2';
            row.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <input type="text" value="${item.uraian}" oninput="updateItem(${index}, 'uraian', this.value)"
                        placeholder="Uraian Belanja (mis. Nasi Kotak)"
                        class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2 focus:border-[#001F5B]">
                    <button type="button" onclick="removeItem(${index})" class="text-rose-500 hover:text-rose-700 p-1 shrink-0" title="Hapus Item">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-[10px] text-slate-500 dark:text-slate-400">Volume</label>
                        <input type="number" min="1" value="${item.volume}" oninput="updateItem(${index}, 'volume', this.value)"
                            class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2 focus:border-[#001F5B]">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-500 dark:text-slate-400">Satuan</label>
                        <input type="text" value="${item.satuan}" oninput="updateItem(${index}, 'satuan', this.value)"
                            class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2 focus:border-[#001F5B]">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-500 dark:text-slate-400">Harga (Rp)</label>
                        <input type="number" min="0" step="500" value="${item.harga}" oninput="updateItem(${index}, 'harga', this.value)"
                            class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-1 px-2 focus:border-[#001F5B]">
                    </div>
                </div>
                <div class="text-right text-[11px] text-slate-600 dark:text-slate-300 font-medium">
                    Subtotal: Rp. ${formatRupiah((parseInt(item.volume) || 0) * (parseInt(item.harga) || 0))}
                </div>
            `;
            container.appendChild(row);
        });
    }

    function addItem() {
        items.push({ uraian: '', volume: 1, satuan: 'Kotak', harga: 0 });
        renderItemsForm();
        updatePreview();
    }

    function removeItem(index) {
        if (items.length <= 1) {
            alert('Minimal harus ada 1 item belanja.');
            return;
        }
        items.splice(index, 1);
        renderItemsForm();
        updatePreview();
    }

    function updateItem(index, field, value) {
        if (field === 'volume' || field === 'harga') {
            items[index][field] = parseInt(value) || 0;
        } else {
            items[index][field] = value;
        }
        updatePreview();
    }

    // Upload & Manage Gambar Lampiran SPJ
    function handleImageUpload(event) {
        const files = event.target.files;
        if (!files || !files.length) return;

        Array.from(files).forEach((file) => {
            if (!file.type.startsWith('image/')) return;
            const reader = new FileReader();
            reader.onload = function(e) {
                spjImages.push({
                    id: 'img_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5),
                    url: e.target.result,
                    caption: file.name.replace(/\.[^/.]+$/, "") || 'Dokumentasi SPJ'
                });
                renderImagesList();
                renderImagesPreview();
            };
            reader.readAsDataURL(file);
        });
        event.target.value = '';
    }

    function removeImage(id) {
        spjImages = spjImages.filter(img => img.id !== id);
        renderImagesList();
        renderImagesPreview();
    }

    function updateImageCaption(id, caption) {
        const img = spjImages.find(i => i.id === id);
        if (img) {
            img.caption = caption;
            renderImagesPreview();
        }
    }

    function setImageGridCols(cols) {
        imageGridCols = cols;
        const btn1 = document.getElementById('btn-col-1');
        const btn2 = document.getElementById('btn-col-2');
        if (btn1 && btn2) {
            if (cols === 1) {
                btn1.className = 'px-2 py-0.5 rounded text-[11px] font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]';
                btn2.className = 'px-2 py-0.5 rounded text-[11px] bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300';
            } else {
                btn2.className = 'px-2 py-0.5 rounded text-[11px] font-semibold bg-[#001F5B] text-white dark:bg-[#FFC000] dark:text-[#001F5B]';
                btn1.className = 'px-2 py-0.5 rounded text-[11px] bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300';
            }
        }
        renderImagesPreview();
    }

    function renderImagesList() {
        const list = document.getElementById('images-list-container');
        if (!list) return;
        list.innerHTML = '';
        if (spjImages.length === 0) {
            list.innerHTML = '<p class="text-[11px] text-slate-400 dark:text-slate-500 italic">Belum ada foto nota atau dokumentasi diunggah.</p>';
            return;
        }
        spjImages.forEach(img => {
            const item = document.createElement('div');
            item.className = 'flex items-center gap-2 p-1.5 rounded bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80';
            item.innerHTML = `
                <img src="${img.url}" class="w-9 h-9 object-cover rounded shrink-0 border border-slate-300 dark:border-slate-700">
                <input type="text" value="${img.caption}" oninput="updateImageCaption('${img.id}', this.value)"
                    placeholder="Keterangan foto"
                    class="block w-full rounded border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 py-0.5 px-2">
                <button type="button" onclick="removeImage('${img.id}')" class="text-rose-500 hover:text-rose-700 p-1 shrink-0" title="Hapus Foto">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            `;
            list.appendChild(item);
        });
    }

    function renderImagesPreview() {
        const grid = document.getElementById('out_images_grid');
        const placeholder = document.getElementById('out_images_placeholder');
        if (!grid) return;

        if (spjImages.length === 0) {
            if (placeholder) placeholder.style.display = 'block';
            grid.innerHTML = '';
            grid.className = 'hidden';
            return;
        }

        if (placeholder) placeholder.style.display = 'none';
        grid.className = (imageGridCols === 1 ? 'grid grid-cols-1 max-w-xs mx-auto gap-2.5 mt-2' : 'grid grid-cols-2 gap-2.5 mt-2');
        grid.innerHTML = '';

        spjImages.forEach(img => {
            const card = document.createElement('div');
            card.className = 'border border-black p-1 text-center bg-white flex flex-col items-center justify-between';
            card.innerHTML = `
                <div class="w-full flex items-center justify-center overflow-hidden mb-1" style="max-height: ${imageGridCols === 1 ? '160px' : '130px'};">
                    <img src="${img.url}" class="max-h-32 max-w-full object-contain" alt="Dokumentasi">
                </div>
                <p class="text-[8.5pt] font-semibold text-black leading-tight border-t border-black/30 pt-0.5 w-full text-center truncate">${img.caption || 'Dokumentasi'}</p>
            `;
            grid.appendChild(card);
        });
    }

    // Update Seluruh Tampilan Preview Kuitansi & Halaman Lampiran
    function updatePreview() {
        const program = document.getElementById('in_program').value;
        const kegiatan = document.getElementById('in_kegiatan').value;
        const subKegiatan = document.getElementById('in_sub_kegiatan').value;
        const rekBelanja = document.getElementById('in_rek_belanja').value;
        const kodeRek = document.getElementById('in_kode_rekening').value;

        const namaPenyedia = document.getElementById('in_nama_penyedia').value;
        const namaPemilik = document.getElementById('in_nama_pemilik').value;
        const namaBank = document.getElementById('in_nama_bank').value;
        const noRek = document.getElementById('in_nomor_rek').value;

        const noNota = document.getElementById('in_no_nota').value;
        const tglKuitansi = document.getElementById('in_tgl_kuitansi').value;
        const keperluan = document.getElementById('in_keperluan').value;

        // Hitung total belanja dari list items
        let total = 0;
        const tbody = document.getElementById('out_items_table_body');
        if (tbody) tbody.innerHTML = '';

        items.forEach((item, index) => {
            const vol = parseInt(item.volume) || 0;
            const hrg = parseInt(item.harga) || 0;
            const subtotal = vol * hrg;
            total += subtotal;

            if (tbody) {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="border border-black p-1 text-center">${index + 1}</td>
                    <td class="border border-black p-1 text-left">${item.uraian || '-'}</td>
                    <td class="border border-black p-1 text-center">${vol}</td>
                    <td class="border border-black p-1 text-center">${item.satuan || 'Kotak'}</td>
                    <td class="border border-black p-1 text-right">Rp. ${formatRupiah(hrg)}</td>
                    <td class="border border-black p-1 text-right font-medium">Rp. ${formatRupiah(subtotal)}</td>
                `;
                tbody.appendChild(tr);
            }
        });

        const teksTerbilang = (total > 0 ? terbilang(total).trim() + " Rupiah" : "-");

        // Update Hal 1: Kuitansi Utama
        document.getElementById('out_program').innerText = program;
        document.getElementById('out_kegiatan').innerText = kegiatan;
        document.getElementById('out_sub_kegiatan').innerText = subKegiatan;
        document.getElementById('out_rek_belanja').innerText = rekBelanja;
        document.getElementById('out_kode_rekening').innerText = kodeRek;
        document.getElementById('out_bku_subkeg').innerText = extractSubKegCode(subKegiatan);

        document.getElementById('out_nama_rek').innerText = namaPenyedia;
        document.getElementById('out_nomor_rek').innerText = noRek;
        document.getElementById('out_nama_bank').innerText = namaBank;
        document.getElementById('out_keperluan').innerText = keperluan;
        document.getElementById('out_uang_angka').innerText = formatRupiah(total);
        document.getElementById('out_uang_terbilang').innerText = teksTerbilang;

        // Update multiple classes (Tanggal, Nama Penyedia, Nama Pemilik)
        document.querySelectorAll('.out_tgl_kuitansi').forEach(el => el.innerText = formatTanggal(tglKuitansi));
        document.querySelectorAll('.out_nama_penyedia').forEach(el => el.innerText = namaPenyedia);
        document.querySelectorAll('.out_nama_pemilik').forEach(el => el.innerText = namaPemilik);

        // Update Hal 2: Lampiran Rincian Belanja
        document.querySelectorAll('.out_kegiatan_text').forEach(el => el.innerText = kegiatan);
        document.querySelectorAll('.out_sub_kegiatan_text').forEach(el => el.innerText = subKegiatan);
        document.querySelectorAll('.out_kode_rek_text').forEach(el => el.innerText = kodeRek + ' - ' + rekBelanja);
        document.getElementById('out_no_nota_text').innerText = noNota;
        document.getElementById('out_total_tabel').innerText = 'Rp. ' + formatRupiah(total);
        document.getElementById('out_terbilang_tabel').innerText = teksTerbilang;
    }

    function initSpjTemplate() {
        const container = document.getElementById('items-form-container');
        if (!container || container.dataset.initialized === 'true') return;
        container.dataset.initialized = 'true';

        const tglEl = document.getElementById('in_tgl_kuitansi');
        if (tglEl && !tglEl.value) {
            tglEl.value = new Date().toISOString().split('T')[0];
        }

        initCascadingDropdowns();
        renderItemsForm();
        renderImagesList();
        renderImagesPreview();
        updatePreview();
    }

    window.onKegiatanChange = onKegiatanChange;
    window.onSubKegiatanChange = onSubKegiatanChange;
    window.updatePreview = updatePreview;
    window.addItem = addItem;
    window.removeItem = removeItem;
    window.updateItem = updateItem;
    window.handleImageUpload = handleImageUpload;
    window.removeImage = removeImage;
    window.updateImageCaption = updateImageCaption;
    window.setImageGridCols = setImageGridCols;
    window.simpanDanCetak = simpanDanCetak;
    window.__initSpjPage = initSpjTemplate;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSpjTemplate, { once: true });
    } else {
        initSpjTemplate();
    }
    if (!window.__spjNavListener) {
        window.__spjNavListener = true;
        document.addEventListener('livewire:navigated', () => {
            if (typeof window.__initSpjPage === 'function') window.__initSpjPage();
        });
    }

    // FUNGSI AJAX SIMPAN KE DATABASE LALU CETAK
    async function simpanDanCetak() {
        const nomorSurat = document.getElementById('in_no_nota') ? document.getElementById('in_no_nota').value : '';
        const keperluan = document.getElementById('in_keperluan') ? document.getElementById('in_keperluan').value : '';
        const perihal = "Kwitansi SPJ Makan & Minum: " + keperluan.substring(0, 50) + "...";
        const tanggalSurat = document.getElementById('in_tgl_kuitansi') ? document.getElementById('in_tgl_kuitansi').value : '';
        const pengirim = 'Bendahara Pengeluaran';
        
        if(!nomorSurat || !tanggalSurat) {
            alert('Mohon isi Nomor Nota/Kwitansi dan Tanggal Kwitansi sebelum mencetak!');
            return; 
        }

        const btnCetak = document.getElementById('btn-cetak');
        const teksAsli = btnCetak.innerHTML;
        btnCetak.innerHTML = 'Menyimpan ke Database...';
        btnCetak.disabled = true;

        document.title = "Kwitansi SPJ Makan & Minum - " + nomorSurat;

        const resetScroll = () => {
            const printArea = document.getElementById('print-area');
            if (printArea) {
                printArea.scrollLeft = 0; 
            }
            window.scrollTo(0, 0); 
        };

        try {
            const response = await fetch("{{ route('surat.store') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}' 
                },
                body: JSON.stringify({
                    nomor_surat: nomorSurat,
                    perihal: perihal,
                    tanggal_surat: tanggalSurat,
                    pengirim: pengirim,
                    status: 'Keluar' 
                })
            });

            if (response.ok) {
                resetScroll();
                window.print();
            } else {
                const errorData = await response.json();
                console.log(errorData);
                alert('Data gagal disimpan ke database. Kemungkinan Nomor Surat sudah ada/duplikat.');
                resetScroll(); 
                window.print(); 
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Terjadi kesalahan jaringan saat menyimpan data.');
            resetScroll(); 
            window.print(); 
        } finally {
            btnCetak.innerHTML = teksAsli;
            btnCetak.disabled = false;
        }
    }
})();
</script>
</x-app-layout>
