<x-app-layout>
    <x-slot name="header">
        <span class="text-base sm:text-lg font-bold text-[#001F5B] dark:text-[#FFC000]">
            {{ __('Smart Preview RKPD') }}
        </span>
    </x-slot>

    <style>
        /* GAYA KOTAK BARU: Anti Terpotong */
        .pdf-highlight {
            position: absolute;
            background-color: rgba(255, 255, 0, 0.25); 
            border: 2px solid rgba(255, 0, 0, 0.8); 
            box-shadow: 0 0 8px rgba(255, 0, 0, 0.4); 
            z-index: 50; /* Pastikan selalu paling atas */
            border-radius: 2px;
            /* KUNCI PERBAIKAN: Memastikan border ikut terhitung di dalam ukuran kotak */
            box-sizing: border-box; 
        }
        
        #pdf-wrapper {
            position: relative;
            display: inline-block;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .textLayer {
            position: absolute;
            left: 0;
            top: 0;
            right: 0;
            bottom: 0;
            /* PERBAIKAN: Menghapus overflow:hidden agar tidak memotong elemen */
            opacity: 0.2; 
            line-height: 1.0;
        }
        .pdf-container::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        .pdf-container::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
    </style>

    <div class="bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs space-y-6">
        <div class="flex items-center gap-4 pb-5 border-b border-slate-200 dark:border-slate-800">
            <div class="p-3 bg-[#001F5B]/10 dark:bg-[#FFC000]/10 text-[#001F5B] dark:text-[#FFC000] border border-slate-200 dark:border-slate-800 rounded-xl shrink-0">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
            <div>
                <h3 class="text-lg font-bold text-[#001F5B] dark:text-[#FFC000]">Smart Preview RKPD</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Cari, sorot, dan potong dokumen RKPD dengan tampilan interaktif.</p>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row gap-6">
            <div class="w-full lg:w-1/4 bg-white dark:bg-[#0f172a] p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs h-fit sticky top-6 space-y-5">
                <div class="flex items-center gap-3 border-b border-slate-200 dark:border-slate-800 pb-4">
                    <div class="p-2 bg-[#001F5B]/10 dark:bg-[#FFC000]/10 text-[#001F5B] dark:text-[#FFC000] rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Kontrol Area</h3>
                </div>

                <div>
                    <label class="block font-medium text-sm text-slate-700 dark:text-slate-300 mb-1.5">Cari Kode Program/Kegiatan</label>
                    <div class="flex gap-2">
                        <div class="relative w-full">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <input type="text" id="input-cari" class="block w-full pl-9 pr-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000] text-sm" placeholder="Ketik kode...">
                        </div>
                        <button type="button" id="btn-cari-kode" onclick="jalankanPencarian()" class="bg-[#001F5B] hover:bg-[#001744] dark:bg-[#FFC000] dark:text-[#001F5B] dark:hover:bg-[#e6ac00] text-white font-semibold px-4 py-2.5 rounded-lg transition-colors text-sm whitespace-nowrap disabled:opacity-75 disabled:cursor-wait">Cari</button>
                    </div>
                    <div class="mt-3 flex items-start gap-2.5 bg-blue-50/70 dark:bg-slate-900 p-3.5 rounded-xl border border-blue-100 dark:border-slate-800">
                        <svg class="w-5 h-5 text-[#001F5B] dark:text-[#FFC000] mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed">Kotak penyorot bisa ditarik bebas. Anda juga bisa <strong class="font-bold text-[#001F5B] dark:text-[#FFC000]">Klik Ganda (Double-Click)</strong> area teks mana saja di dokumen PDF untuk langsung membuat potongan kotak di titik tersebut!</p>
                    </div>
                    <button type="button" onclick="buatKotakManual()" class="mt-3 w-full bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold py-2.5 px-4 rounded-lg transition-colors text-sm flex items-center justify-center gap-2">
                        <svg class="w-5 h-5 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"></path></svg>
                        <span>Munculkan Kotak Manual</span>
                    </button>
                </div>

                <form id="form-potong" action="{{ route('rkpd.potong') }}" method="POST" class="space-y-4 pt-4 border-t border-slate-200 dark:border-slate-800">
                    @csrf
                    <input type="hidden" name="hl_halaman" id="hl-halaman">
                    <input type="hidden" name="hl_y" id="hl-y">
                    <input type="hidden" name="hl_x" id="hl-x">
                    <input type="hidden" name="hl_h" id="hl-h">
                    <input type="hidden" name="hl_w" id="hl-w">

                    <div>
                        <label class="block font-medium text-sm text-slate-700 dark:text-slate-300 mb-1.5">Pilih Dokumen RKPD</label>
                        <select name="nama_file" id="pilih-dokumen" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000] py-2.5 px-3.5 text-sm truncate" required onchange="gantiDokumen()">
                            <option value="" class="bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">-- Pilih File RKPD --</option>
                            @if(isset($pdfFiles) && !empty($pdfFiles))
                                @foreach($pdfFiles as $folder => $files)
                                    <optgroup label="📂 {{ $folder }}" class="bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-slate-100 font-bold">
                                        @foreach($files as $file)
                                            <option value="{{ $file['path'] }}" class="bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 font-normal">📄 {{ $file['nama_tampil'] }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div>
                        <label class="block font-medium text-sm text-slate-700 dark:text-slate-300 mb-1.5">Potong Halaman Berapa?</label>
                        <input type="text" name="halaman" id="input-halaman" placeholder="Contoh: 1-3, 5" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#001F5B] dark:focus:border-[#FFC000] py-2.5 px-3.5 text-sm" required>
                    </div>

                    <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-semibold py-2.5 px-4 rounded-lg transition-colors text-sm flex justify-center items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879M12 12L9.121 9.121m0 5.758a3 3 0 10-4.243 4.243 3 3 0 004.243-4.243zm0-5.758a3 3 0 10-4.243-4.243 3 3 0 004.243 4.243z"></path></svg>
                        <span>Ekspor PDF Baru</span>
                    </button>
                </form>
            </div>

            <div class="w-full lg:w-3/4 bg-white dark:bg-[#0f172a] p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs flex flex-col items-center min-h-[600px]">
                <div class="flex flex-wrap items-center justify-between w-full gap-4 mb-5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-4 py-3 rounded-xl">
                    <div class="flex items-center gap-2.5">
                        <button type="button" id="btn-prev" class="px-4 py-2 bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 rounded-lg font-semibold text-sm text-slate-700 dark:text-slate-200 transition-colors flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                            <span>Mundur</span>
                        </button>
                        <span class="font-semibold text-sm text-slate-700 dark:text-slate-300 whitespace-nowrap mx-2">
                            Hal: <span id="page_num" class="text-[#001F5B] dark:text-[#FFC000] font-bold px-1">0</span> / <span id="page_count">0</span>
                        </span>
                        <button type="button" id="btn-next" class="px-4 py-2 bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 rounded-lg font-semibold text-sm text-slate-700 dark:text-slate-200 transition-colors flex items-center gap-1.5">
                            <span>Maju</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </button>
                    </div>

                    <div class="flex items-center gap-2.5 md:border-l border-slate-200 dark:border-slate-800 md:pl-5">
                        <button type="button" onclick="zoomOut()" class="w-9 h-9 flex items-center justify-center bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 rounded-lg font-bold text-slate-700 dark:text-slate-200 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM13 10H7"></path></svg>
                        </button>
                        <span class="font-bold text-sm text-[#001F5B] dark:text-[#FFC000] w-14 text-center" id="zoom-text">200%</span>
                        <button type="button" onclick="zoomIn()" class="w-9 h-9 flex items-center justify-center bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 rounded-lg font-bold text-slate-700 dark:text-slate-200 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"></path></svg>
                        </button>
                    </div>
                </div>

                <div class="pdf-container w-full bg-slate-100 dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-auto text-center" style="height: 80vh; padding: 20px;">
                    <div id="pdf-wrapper" class="inline-block text-left relative transition-transform origin-top-left">
                        <canvas id="pdf-canvas" class="shadow-md"></canvas>
                        <div id="text-layer" class="textLayer"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf_viewer.min.css">

    <script>
    (() => {
        let urlPDF = '';
        let pdfDoc = null, pageNum = 1, pageRendering = false, pageNumPending = null, scale = 2.0;
        let canvas = null, ctx = null, textLayerDiv = null;

        window.__rkpdDragState = window.__rkpdDragState || {
            isDraggingBox: false,
            currentAction: 'move',
            startY: 0,
            startX: 0,
            startTop: 0,
            startLeft: 0,
            startW: 0,
            startH: 0,
            activeHighlight: null,
        };

        window.zoomIn = function() {
            if(scale < 5.0) { scale += 0.25; terapkanZoom(); }
        };
        window.zoomOut = function() {
            if(scale > 0.5) { scale -= 0.25; terapkanZoom(); }
        };
        function terapkanZoom() {
            const zoomEl = document.getElementById('zoom-text');
            if (zoomEl) zoomEl.innerText = Math.round(scale * 100) + '%';
            if (pdfDoc) {
                queueRenderPage(pageNum);
            }
        }

        window.isNewSearch = false;

        window.gantiDokumen = function() {
            const selectEl = document.getElementById('pilih-dokumen');
            const fileName = selectEl ? selectEl.value : '';
            document.querySelectorAll('.pdf-highlight').forEach(e => e.remove());

            if(!fileName) {
                if (ctx && canvas) ctx.clearRect(0, 0, canvas.width, canvas.height);
                if (textLayerDiv) textLayerDiv.innerHTML = '';
                if (document.getElementById('page_count')) document.getElementById('page_count').textContent = '0';
                if (document.getElementById('page_num')) document.getElementById('page_num').textContent = '0';
                pdfDoc = null;
                return;
            }
            urlPDF = '/Dokumen RKPD/' + fileName;

            scale = 2.0;
            if (document.getElementById('zoom-text')) document.getElementById('zoom-text').innerText = '200%';

            pdfjsLib.getDocument(urlPDF).promise.then(pdf => {
                pdfDoc = pdf; pageNum = 1;
                document.getElementById('page_count').textContent = pdf.numPages;
                renderPage(pageNum);
            }).catch(() => { alert("File PDF gagal dimuat."); });
        };

        function renderPage(num) {
            if (!pdfDoc || !canvas || !ctx || !textLayerDiv) return;
            pageRendering = true;
            pdfDoc.getPage(num).then(page => {
                const viewport = page.getViewport({scale: scale});
                canvas.height = viewport.height;
                canvas.width = viewport.width;

                const renderContext = { canvasContext: ctx, viewport: viewport };
                page.render(renderContext).promise.then(() => {
                    textLayerDiv.innerHTML = '';
                    textLayerDiv.style.height = viewport.height + 'px';
                    textLayerDiv.style.width = viewport.width + 'px';

                    page.getTextContent().then(textContent => {
                        pdfjsLib.renderTextLayer({
                            textContentSource: textContent, container: textLayerDiv, viewport: viewport, textDivs: []
                        }).promise.then(() => {
                            pageRendering = false;
                            if (pageNumPending !== null) { renderPage(pageNumPending); pageNumPending = null; }

                            if (window.isNewSearch) {
                                const kataDicari = document.getElementById('input-cari').value.trim();
                                if(kataDicari) window.sorotTeksDiLayar(kataDicari);
                                window.isNewSearch = false;
                            }
                        });
                    });
                });
            });
            document.getElementById('page_num').textContent = num;

            if (window.isNewSearch) {
                document.getElementById('input-halaman').value = '1-3, ' + num;
            } else {
                let currentVal = document.getElementById('input-halaman').value;
                if (!currentVal.includes(',') && !currentVal.includes('-')) {
                    document.getElementById('input-halaman').value = num;
                }
            }
        }

        function queueRenderPage(num) {
            if (pageRendering) { pageNumPending = num; } else { renderPage(num); }
        }

        window.jalankanPencarian = async function() {
            const btnCari = document.getElementById('btn-cari-kode');
            const kataDicari = document.getElementById('input-cari').value.trim();

            if (!pdfDoc) { alert("⚠️ Peringatan: Silakan pilih Dokumen RKPD terlebih dahulu!"); return; }
            if(!kataDicari) { alert("⚠️ Ketikkan kode atau teks yang ingin dicari terlebih dahulu!"); return; }

            const teksAsli = btnCari.innerText;
            btnCari.innerText = "Mencari...";
            btnCari.disabled = true;

            let halamanDitemukan = null;

            for (let i = 1; i <= pdfDoc.numPages; i++) {
                const page = await pdfDoc.getPage(i);
                const textContent = await page.getTextContent();
                const textHalaman = textContent.items.map(item => item.str).join('');
                if (textHalaman.replace(/\s/g, '').includes(kataDicari.replace(/\s/g, ''))) {
                    halamanDitemukan = i; break;
                }
            }

            btnCari.innerText = teksAsli;
            btnCari.disabled = false;

            if (halamanDitemukan) {
                scale = 2.0;
                document.getElementById('zoom-text').innerText = '200%';
                pageNum = halamanDitemukan;
                window.isNewSearch = true;
                queueRenderPage(pageNum);
            } else {
                alert(`Kode "${kataDicari}" tidak ditemukan di dokumen ini.`);
            }
        };

        // ================= KOTAK PINTAR (ANTI TERPOTONG) =================
        window.sorotTeksDiLayar = function(kataDicari) {
            if(!kataDicari) return;

            document.querySelectorAll('.pdf-highlight').forEach(e => e.remove());
            const textNodes = document.querySelectorAll('.textLayer span');
            let kotakDibuat = false;

            textNodes.forEach(node => {
                const nodeTextClean = node.textContent.replace(/\s/g, '');
                const kataDicariClean = kataDicari.replace(/\s/g, '');

                if (!kotakDibuat && nodeTextClean.includes(kataDicariClean) && nodeTextClean !== '') {
                    const highlight = document.createElement('div');
                    highlight.className = 'pdf-highlight';

                    highlight.style.left = '2%';
                    highlight.style.width = '96%';
                    highlight.style.top = (parseFloat(node.style.top) - 4) + 'px';
                    highlight.style.height = '30px';

                    document.getElementById('pdf-wrapper').appendChild(highlight);

                    const container = document.querySelector('.pdf-container');
                    const scrollY = highlight.offsetTop - (container.clientHeight / 2) + (highlight.clientHeight / 2);
                    container.scrollTo({ top: scrollY, behavior: 'smooth' });

                    pasangEventKotak(highlight);

                    kotakDibuat = true;
                }
            });
        };

        window.buatKotakManual = function() {
            if (!pdfDoc) { alert("⚠️ Peringatan: Silakan pilih Dokumen RKPD terlebih dahulu!"); return; }
            document.querySelectorAll('.pdf-highlight').forEach(e => e.remove());

            const highlight = document.createElement('div');
            highlight.className = 'pdf-highlight';

            highlight.style.left = '5%';
            highlight.style.width = '90%';
            highlight.style.top = '150px';
            highlight.style.height = '100px';

            document.getElementById('pdf-wrapper').appendChild(highlight);
            pasangEventKotak(highlight);

            const container = document.querySelector('.pdf-container');
            const scrollY = highlight.offsetTop - (container.clientHeight / 2) + (highlight.clientHeight / 2);
            container.scrollTo({ top: Math.max(0, scrollY), behavior: 'smooth' });
        };

        function pasangEventKotak(highlight) {
            highlight.addEventListener('mousemove', function(e) {
                const drag = window.__rkpdDragState;
                if (drag.isDraggingBox) return;

                const rect = highlight.getBoundingClientRect();
                const x = (e.clientX - rect.left);
                const y = (e.clientY - rect.top);
                const w = rect.width;
                const h = rect.height;
                const t = 10;

                let cursor = 'move';
                let action = 'move';

                if (y < t && x < t) { cursor = 'nwse-resize'; action = 'resize-nw'; }
                else if (y < t && x > w - t) { cursor = 'nesw-resize'; action = 'resize-ne'; }
                else if (y > h - t && x < t) { cursor = 'nesw-resize'; action = 'resize-sw'; }
                else if (y > h - t && x > w - t) { cursor = 'nwse-resize'; action = 'resize-se'; }
                else if (y < t) { cursor = 'ns-resize'; action = 'resize-n'; }
                else if (y > h - t) { cursor = 'ns-resize'; action = 'resize-s'; }
                else if (x < t) { cursor = 'ew-resize'; action = 'resize-w'; }
                else if (x > w - t) { cursor = 'ew-resize'; action = 'resize-e'; }

                highlight.style.cursor = cursor;
                highlight.dataset.action = action;
            });

            highlight.addEventListener('mousedown', function(e) {
                const drag = window.__rkpdDragState;
                drag.isDraggingBox = true;
                drag.activeHighlight = highlight;
                drag.currentAction = highlight.dataset.action || 'move';

                drag.startX = e.clientX;
                drag.startY = e.clientY;
                drag.startTop = highlight.offsetTop;
                drag.startLeft = highlight.offsetLeft;
                drag.startW = highlight.offsetWidth;
                drag.startH = highlight.offsetHeight;

                e.preventDefault();
            });
        }

        if (!window.__rkpdGlobalDragListenersAdded) {
            window.__rkpdGlobalDragListenersAdded = true;

            document.addEventListener('mousemove', function(e) {
                const drag = window.__rkpdDragState;
                if (!drag || !drag.isDraggingBox || !drag.activeHighlight || !drag.activeHighlight.isConnected) return;

                let dx = (e.clientX - drag.startX);
                let dy = (e.clientY - drag.startY);

                if (drag.currentAction === 'move') {
                    drag.activeHighlight.style.top = (drag.startTop + dy) + 'px';
                    drag.activeHighlight.style.left = (drag.startLeft + dx) + 'px';
                } else {
                    if (drag.currentAction.includes('e')) {
                        drag.activeHighlight.style.width = Math.max(20, drag.startW + dx) + 'px';
                    }
                    if (drag.currentAction.includes('s')) {
                        drag.activeHighlight.style.height = Math.max(20, drag.startH + dy) + 'px';
                    }
                    if (drag.currentAction.includes('w')) {
                        let newW = drag.startW - dx;
                        if (newW > 20) {
                            drag.activeHighlight.style.left = (drag.startLeft + dx) + 'px';
                            drag.activeHighlight.style.width = newW + 'px';
                        }
                    }
                    if (drag.currentAction.includes('n')) {
                        let newH = drag.startH - dy;
                        if (newH > 20) {
                            drag.activeHighlight.style.top = (drag.startTop + dy) + 'px';
                            drag.activeHighlight.style.height = newH + 'px';
                        }
                    }
                }
            });

            document.addEventListener('mouseup', function() {
                if (window.__rkpdDragState) {
                    window.__rkpdDragState.isDraggingBox = false;
                    window.__rkpdDragState.activeHighlight = null;
                }
            });
        }

        function initRkpdPreview() {
            const wrapper = document.getElementById('pdf-wrapper');
            if (!wrapper || wrapper.dataset.initialized === 'true') return;
            if (typeof pdfjsLib === 'undefined') {
                setTimeout(initRkpdPreview, 50);
                return;
            }

            wrapper.dataset.initialized = 'true';
            pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

            canvas = document.getElementById('pdf-canvas');
            ctx = canvas ? canvas.getContext('2d') : null;
            textLayerDiv = document.getElementById('text-layer');

            const btnPrev = document.getElementById('btn-prev');
            if (btnPrev) {
                btnPrev.addEventListener('click', () => {
                    if (!pdfDoc || pageNum <= 1) return;
                    pageNum--;
                    queueRenderPage(pageNum);
                });
            }

            const btnNext = document.getElementById('btn-next');
            if (btnNext) {
                btnNext.addEventListener('click', () => {
                    if (!pdfDoc || pageNum >= pdfDoc.numPages) return;
                    pageNum++;
                    queueRenderPage(pageNum);
                });
            }

            wrapper.addEventListener('dblclick', function(e) {
                if(e.target.classList.contains('pdf-highlight') || e.target.closest('.pdf-highlight')) return;

                document.querySelectorAll('.pdf-highlight').forEach(el => el.remove());
                const highlight = document.createElement('div');
                highlight.className = 'pdf-highlight';

                const rect = this.getBoundingClientRect();
                const clickY = e.clientY - rect.top;

                highlight.style.left = '2%';
                highlight.style.width = '96%';
                highlight.style.top = Math.max(0, clickY - 20) + 'px';
                highlight.style.height = '40px';

                this.appendChild(highlight);
                pasangEventKotak(highlight);
            });

            const formPotong = document.getElementById('form-potong');
            if (formPotong) {
                formPotong.addEventListener('submit', function() {
                    const highlight = document.querySelector('.pdf-highlight');
                    if (highlight && canvas) {
                        const canvasHeight = canvas.height;
                        const canvasWidth = canvas.width;

                        document.getElementById('hl-y').value = (highlight.offsetTop / canvasHeight) * 100;
                        document.getElementById('hl-x').value = (highlight.offsetLeft / canvasWidth) * 100;
                        document.getElementById('hl-h').value = (highlight.offsetHeight / canvasHeight) * 100;
                        document.getElementById('hl-w').value = (highlight.offsetWidth / canvasWidth) * 100;
                        document.getElementById('hl-halaman').value = pageNum;
                    }
                });
            }
        }

        window.__initRkpdPreviewPage = initRkpdPreview;

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initRkpdPreview, { once: true });
        } else {
            initRkpdPreview();
        }
        if (!window.__rkpdPreviewNavListener) {
            window.__rkpdPreviewNavListener = true;
            document.addEventListener('livewire:navigated', () => {
                if (typeof window.__initRkpdPreviewPage === 'function') window.__initRkpdPreviewPage();
            });
        }
    })();
    </script>
</x-app-layout>