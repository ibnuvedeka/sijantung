<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\TblWidth;
use PhpOffice\PhpWord\Style\Table as TableStyle;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TemplateSuratExportController extends Controller
{
    private const BULAN_ID = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function exportWord(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'jenis_surat' => 'nullable|in:undangan,keluar_biasa',
            'instansi' => 'nullable|in:setda,bappelitbang',
            'klasifikasi' => 'nullable|string|max:100',
            'nomor' => 'nullable|string|max:100',
            'suffix' => 'nullable|string|max:150',
            'sifat' => 'nullable|string|max:50',
            'tgl_surat' => 'nullable|string|max:50',
            'perihal' => 'nullable|string|max:500',
            'tujuan' => 'nullable|string|max:1000',
            'tempat_tujuan' => 'nullable|string|max:255',
            'pembuka' => 'nullable|string|max:10000',
            'penutup' => 'nullable|string|max:10000',
            'hari_tanggal' => 'nullable|string|max:255',
            'waktu' => 'nullable|string|max:255',
            'tempat_acara' => 'nullable|string|max:500',
            'acara' => 'nullable|string|max:500',
            'ttd_mode' => 'nullable|in:kosong,tte,basah',
            'ttd_jabatan' => 'nullable|string|max:255',
            'ttd_nama' => 'nullable|string|max:255',
            'ttd_pangkat' => 'nullable|string|max:255',
            'ttd_nip' => 'nullable|string|max:100',
            'qr_base64' => 'nullable|string',
            'tembusan' => 'nullable|array',
            'tembusan.*' => 'nullable|string|max:500',
            'lampiran' => 'nullable|in:ya,tidak',
            'daftar_lampiran' => 'nullable|array',
            'daftar_lampiran.*' => 'nullable|string|max:500',
        ]);

        $jenisSurat = $validated['jenis_surat'] ?? 'undangan';
        $instansi = $validated['instansi'] ?? 'setda';
        $klasifikasi = $this->cleanText($validated['klasifikasi'] ?? '000.9.2') ?: '000.9.2';
        $nomor = $this->cleanText($validated['nomor'] ?? '') ?: '...';
        $suffix = $this->cleanText($validated['suffix'] ?? '');
        $sifat = $this->cleanText($validated['sifat'] ?? 'Biasa') ?: 'Biasa';
        $tglSuratRaw = $this->cleanText($validated['tgl_surat'] ?? '');
        $tglSuratIndo = $this->formatTanggalIndo($tglSuratRaw);
        $perihal = $this->cleanText($validated['perihal'] ?? '');
        $tujuanRaw = $this->cleanMultiline($validated['tujuan'] ?? 'Bapak/Ibu');
        $tempatTujuan = $this->cleanText($validated['tempat_tujuan'] ?? 'Rantau') ?: 'Rantau';
        $pembukaRaw = $this->cleanMultiline($validated['pembuka'] ?? '');
        $penutupRaw = $this->cleanMultiline($validated['penutup'] ?? '');
        $hariTanggal = $this->cleanText($validated['hari_tanggal'] ?? '...........................') ?: '...........................';
        $waktu = $this->cleanText($validated['waktu'] ?? '');
        $tempatAcara = $this->cleanText($validated['tempat_acara'] ?? '');
        $acara = $this->cleanText($validated['acara'] ?? '');
        $ttdMode = $validated['ttd_mode'] ?? ($instansi === 'bappelitbang' ? 'tte' : 'kosong');
        $ttdJabatan = $this->cleanText($validated['ttd_jabatan'] ?? '');
        $ttdNama = $this->cleanText($validated['ttd_nama'] ?? '');
        $ttdPangkat = $this->cleanText($validated['ttd_pangkat'] ?? '');
        $ttdNip = $this->cleanText($validated['ttd_nip'] ?? '');
        $lampiran = ($validated['lampiran'] ?? 'tidak') === 'ya' ? 'ya' : 'tidak';

        $tembusan = collect($validated['tembusan'] ?? [])
            ->map(fn ($line) => $this->cleanText((string) $line))
            ->filter(fn ($line) => $line !== '')
            ->values()
            ->all();

        $daftarLampiran = collect($validated['daftar_lampiran'] ?? [])
            ->map(fn ($item) => $this->cleanText((string) $item))
            ->filter(fn ($item) => $item !== '')
            ->values()
            ->all();

        $tempFiles = [];

        try {
            Settings::setOutputEscapingEnabled(true);

            // 1. Pengaturan Halaman A4 (210mm x 297mm, margin 7mm = 397 twips) & Default Style
            $phpWord = new PhpWord();
            $phpWord->getCompatibility()->setOoxmlVersion(15);
            $phpWord->setDefaultFontName('Arial');
            $phpWord->setDefaultFontSize(12);
            $phpWord->setDefaultParagraphStyle([
                'spaceBefore' => 0,
                'spaceAfter' => 0,
                'lineHeight' => 1.15,
            ]);

            $section = $phpWord->addSection([
                'pageSizeW' => 11906,
                'pageSizeH' => 16838,
                'marginTop' => 397,
                'marginBottom' => 397,
                'marginLeft' => 397,
                'marginRight' => 397,
            ]);

            // Lebar area isi = 11906 - (397 * 2) = 11112 twips
            $contentWidth = 11112;
            $indent3Rem = 720;

            $borderlessTable = [
                'borderSize' => 0,
                'borderColor' => 'FFFFFF',
                'borderTopStyle' => 'none',
                'borderBottomStyle' => 'none',
                'borderLeftStyle' => 'none',
                'borderRightStyle' => 'none',
                'borderInsideHStyle' => 'none',
                'borderInsideVStyle' => 'none',
                'cellMarginTop' => 0,
                'cellMarginBottom' => 0,
                'cellMarginLeft' => 0,
                'cellMarginRight' => 0,
                'unit' => TblWidth::TWIP,
                'width' => $contentWidth,
                'layout' => TableStyle::LAYOUT_FIXED,
            ];

            $fontNormal = ['name' => 'Arial', 'size' => 12, 'color' => '000000'];

            // =================================================================
            // 2. KOP SURAT (2 KOLOM: 1480 + 9632 = 11112 TWIPS) + GARIS GANDA
            // =================================================================
            $kopTable = $section->addTable($borderlessTable);
            $kopTable->addRow();

            $logoCell = $kopTable->addCell(1480, ['valign' => 'center']);
            $logoPath = public_path('images/logotapin.png');
            if (is_file($logoPath)) {
                $logoSize = @getimagesize($logoPath);
                $logoHeightPt = 68;
                $logoWidthPt = ($logoSize && $logoSize[1] > 0)
                    ? (int) round($logoHeightPt * ($logoSize[0] / $logoSize[1]))
                    : 59;
                $logoRun = $logoCell->addTextRun(['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0]);
                $logoRun->addImage($logoPath, [
                    'width' => $logoWidthPt,
                    'height' => $logoHeightPt,
                ]);
            }

            $kopTextCell = $kopTable->addCell(9632, ['valign' => 'center']);
            $kopTextCell->addText(
                'PEMERINTAH KABUPATEN TAPIN',
                ['name' => 'Arial', 'size' => 14, 'bold' => true, 'color' => '000000'],
                ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 20, 'lineHeight' => 1.05]
            );

            if ($instansi === 'setda') {
                $kopTextCell->addText(
                    'SEKRETARIAT DAERAH',
                    ['name' => 'Arial', 'size' => 18, 'bold' => true, 'color' => '000000'],
                    ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 20, 'lineHeight' => 1.05]
                );
            } else {
                $namaKantorPath = public_path('images/namakantor.png');
                if (is_file($namaKantorPath)) {
                    $imgRun = $kopTextCell->addTextRun(['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 20]);
                    $imgRun->addImage($namaKantorPath, [
                        'width' => 472,
                        'height' => 44,
                    ]);
                } else {
                    $kopTextCell->addText(
                        'BADAN PERENCANAAN PEMBANGUNAN, PENELITIAN DAN PENGEMBANGAN',
                        ['name' => 'Arial', 'size' => 11, 'bold' => true, 'color' => '000000'],
                        ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 20, 'lineHeight' => 1.05]
                    );
                }
            }

            $kopTextCell->addText(
                'Jalan Datu Nuraya RT 1 Rangda Malingkung, Kawasan Rantau Baru Rantau, Tapin 71114',
                ['name' => 'Arial', 'size' => 10.5, 'color' => '000000'],
                ['alignment' => Jc::DISTRIBUTE, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.05]
            );

            // Garis ganda kop surat: tabel 1 kolom (11112 twips), baris 1 tipis (6), baris 2 tebal (24)
            $sepTable = $section->addTable($borderlessTable);
            $sepTable->addRow(40, ['exactHeight' => true]);
            $sepTable->addCell($contentWidth, [
                'borderBottomSize' => 6,
                'borderBottomColor' => '000000',
                'borderBottomStyle' => 'single',
                'valign' => 'bottom',
            ])->addText('', ['name' => 'Arial', 'size' => 1], ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.0]);

            $sepTable->addRow(40, ['exactHeight' => true]);
            $sepTable->addCell($contentWidth, [
                'borderBottomSize' => 24,
                'borderBottomColor' => '000000',
                'borderBottomStyle' => 'single',
                'valign' => 'bottom',
            ])->addText('', ['name' => 'Arial', 'size' => 1], ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.0]);

            // =================================================================
            // 3. TANGGAL SURAT (JARAK 140 TWIPS DARI GARIS KOP, RAPAT KE NOMOR)
            // =================================================================
            $section->addText(
                'Rantau, ' . $tglSuratIndo,
                $fontNormal,
                ['alignment' => Jc::END, 'spaceBefore' => 140, 'spaceAfter' => 60, 'lineHeight' => 1.15]
            );

            // Header Surat: 3 kolom (1440 + 240 + 9432 = 11112 twips)
            $nomorLengkap = "{$klasifikasi}/{$nomor}{$suffix}";
            $headerRows = [
                ['Nomor', $nomorLengkap, Jc::START],
                ['Sifat', $sifat, Jc::START],
            ];
            if ($lampiran === 'ya') {
                $headerRows[] = ['Lampiran', 'satu lampiran', Jc::START];
            }
            $headerRows[] = ['Hal', $perihal, Jc::BOTH];

            $headerTable = $section->addTable([
                ...$borderlessTable,
                'cellMarginBottom' => 20,
            ]);
            foreach ($headerRows as [$label, $val, $align]) {
                $headerTable->addRow(null, ['cantSplit' => true]);
                $headerTable->addCell(1440, ['valign' => 'top'])
                    ->addText($label, $fontNormal, ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
                $headerTable->addCell(240, ['valign' => 'top'])
                    ->addText(':', $fontNormal, ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
                $headerTable->addCell(9432, ['valign' => 'top'])
                    ->addText($val, $fontNormal, ['alignment' => $align, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
            }

            // =================================================================
            // 4. BLOK ALAMAT TUJUAN (Yth. di 0, Bapak/Ibu + di + Rantau lurus 720 twips)
            // =================================================================
            $section->addText('', ['name' => 'Arial', 'size' => 1], ['spaceBefore' => 160, 'spaceAfter' => 0, 'lineHeight' => 1.0]);

            $tujuanTable = $section->addTable($borderlessTable);
            $tujuanTable->addRow(null, ['cantSplit' => true]);
            $tujuanTable->addCell($indent3Rem, ['valign' => 'top'])
                ->addText('Yth.', $fontNormal, ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);

            $tujuanValCell = $tujuanTable->addCell($contentWidth - $indent3Rem, ['valign' => 'top']);
            $tujuanLines = array_values(array_filter(
                array_map('trim', explode("\n", $tujuanRaw)),
                fn ($l) => $l !== ''
            ));
            if (empty($tujuanLines)) {
                $tujuanLines = ['Bapak/Ibu'];
            }
            foreach ($tujuanLines as $line) {
                $tujuanValCell->addText($line, $fontNormal, ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
            }
            if ($lampiran === 'ya') {
                $tujuanValCell->addText('(Daftar Terlampir)', $fontNormal, ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
            }

            // Baris 2: "di" sejajar lurus di 720 twips
            $tujuanTable->addRow(null, ['cantSplit' => true]);
            $tujuanTable->addCell($indent3Rem, ['valign' => 'top'])
                ->addText('', $fontNormal, ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
            $tujuanTable->addCell($contentWidth - $indent3Rem, ['valign' => 'top'])
                ->addText('di', $fontNormal, ['spaceBefore' => 20, 'spaceAfter' => 0, 'lineHeight' => 1.15]);

            // Baris 3: tempat tujuan ("Rantau") sejajar lurus di 720 twips dengan spaceBefore 40
            $tujuanTable->addRow(null, ['cantSplit' => true]);
            $tujuanTable->addCell($indent3Rem, ['valign' => 'top'])
                ->addText('', $fontNormal, ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
            $tujuanTable->addCell($contentWidth - $indent3Rem, ['valign' => 'top'])
                ->addText($tempatTujuan, $fontNormal, ['spaceBefore' => 40, 'spaceAfter' => 0, 'lineHeight' => 1.15]);

            $section->addText('', ['name' => 'Arial', 'size' => 1], ['spaceBefore' => 160, 'spaceAfter' => 0, 'lineHeight' => 1.0]);

            // =================================================================
            // 5. ISI SURAT & TABEL JADWAL ACARA (KHUSUS UNDANGAN)
            // =================================================================
            $bodyParaStyle = [
                'alignment' => Jc::BOTH,
                'indentation' => ['firstLine' => $indent3Rem],
                'lineHeight' => 1.35,
                'spaceBefore' => 0,
                'spaceAfter' => 80,
            ];

            foreach ($this->splitParagraphs($pembukaRaw) as $paragraf) {
                $section->addText($paragraf, $fontNormal, $bodyParaStyle);
            }

            if ($jenisSurat === 'undangan') {
                // 4 kolom: 720 + 1920 + 240 + 8232 = 11112 twips
                $jadwalTable = $section->addTable([
                    ...$borderlessTable,
                    'cellMarginTop' => 20,
                    'cellMarginBottom' => 20,
                ]);
                $jadwalRows = [
                    ['hari, tanggal', $hariTanggal],
                    ['waktu', $waktu],
                    ['tempat', $tempatAcara],
                    ['acara', $acara],
                ];
                foreach ($jadwalRows as [$label, $val]) {
                    $jadwalTable->addRow(null, ['cantSplit' => true]);
                    $jadwalTable->addCell($indent3Rem)->addText('', $fontNormal, ['spaceBefore' => 0, 'spaceAfter' => 0]);
                    $jadwalTable->addCell(1920, ['valign' => 'top'])
                        ->addText($label, $fontNormal, ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2]);
                    $jadwalTable->addCell(240, ['valign' => 'top'])
                        ->addText(':', $fontNormal, ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2]);
                    $jadwalTable->addCell(8232, ['valign' => 'top'])
                        ->addText($val, $fontNormal, ['alignment' => Jc::BOTH, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2]);
                }

                $section->addText('', ['name' => 'Arial', 'size' => 1], ['spaceBefore' => 80, 'spaceAfter' => 0, 'lineHeight' => 1.0]);
            }

            foreach ($this->splitParagraphs($penutupRaw) as $paragraf) {
                $section->addText($paragraf, $fontNormal, $bodyParaStyle);
            }

            // =================================================================
            // 6. AREA TANDA TANGAN (VERTIKAL DI ATAS TEMBUSAN)
            // =================================================================
            $qrTempPath = $this->decodeBase64Image($validated['qr_base64'] ?? null);
            if ($qrTempPath !== null) {
                $tempFiles[] = $qrTempPath;
            }

            $section->addText('', ['name' => 'Arial', 'size' => 1], ['spaceBefore' => 180, 'spaceAfter' => 0, 'lineHeight' => 1.0]);

            if ($ttdMode === 'kosong') {
                if ($qrTempPath !== null) {
                    $qrRun = $section->addTextRun(['alignment' => Jc::END, 'spaceBefore' => 0, 'spaceAfter' => 0]);
                    $qrRun->addImage($qrTempPath, [
                        'width' => 85,
                        'height' => 85,
                    ]);
                } else {
                    $section->addText('', $fontNormal, [
                        'spaceBefore' => 0,
                        'spaceAfter' => 1400,
                        'lineHeight' => 1.0,
                    ]);
                }
            } elseif ($ttdMode === 'tte') {
                // Tabel 2 kolom: kiri 4800 + kanan 6312 = 11112 twips
                $tteTable = $section->addTable($borderlessTable);
                $tteTable->addRow(null, ['cantSplit' => true]);
                $tteTable->addCell(4800)->addText('', $fontNormal);

                $tteCell = $tteTable->addCell(6312, ['valign' => 'top']);
                $sourceTtePath = public_path('images/ttebox_kaban.png');
                $qrEmbedded = false;

                if (is_file($sourceTtePath)) {
                    $trimmedPath = $this->trimTransparentImage($sourceTtePath, $tempFiles, $qrTempPath, $qrEmbedded);
                    $tteSize = @getimagesize($trimmedPath);
                    $tteWidthPt = 255;
                    $tteHeightPt = ($tteSize && $tteSize[0] > 0)
                        ? (int) round($tteWidthPt * ($tteSize[1] / $tteSize[0]))
                        : 59;

                    $tteRun = $tteCell->addTextRun(['alignment' => Jc::END, 'spaceBefore' => 0, 'spaceAfter' => 0]);
                    $tteRun->addImage($trimmedPath, [
                        'width' => $tteWidthPt,
                        'height' => $tteHeightPt,
                    ]);
                }

                if ($qrTempPath !== null && !$qrEmbedded) {
                    $qrRun = $tteCell->addTextRun(['alignment' => Jc::END, 'spaceBefore' => 60, 'spaceAfter' => 0]);
                    $qrRun->addImage($qrTempPath, [
                        'width' => 85,
                        'height' => 85,
                    ]);
                }
            } else {
                // Mode Basah: tabel 2 kolom (kiri 5800 + kanan 5312 = 11112 twips, centered)
                $ttdTable = $section->addTable($borderlessTable);
                $ttdTable->addRow(null, ['cantSplit' => true]);
                $ttdTable->addCell(5800)->addText('', $fontNormal);

                $ttdCell = $ttdTable->addCell(5312, ['valign' => 'top']);
                $fontTtd = ['name' => 'Arial', 'size' => 11.5, 'color' => '000000'];

                if ($ttdJabatan !== '') {
                    $ttdCell->addText(
                        mb_strtoupper($ttdJabatan, 'UTF-8'),
                        [...$fontTtd, 'bold' => true],
                        ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15, 'keepNext' => true]
                    );
                }

                if ($qrTempPath !== null) {
                    $qrRun = $ttdCell->addTextRun(['alignment' => Jc::CENTER, 'spaceBefore' => 60, 'spaceAfter' => 60, 'keepNext' => true]);
                    $qrRun->addImage($qrTempPath, [
                        'width' => 70,
                        'height' => 70,
                    ]);
                } else {
                    $ttdCell->addText('', $fontNormal, [
                        'spaceBefore' => 0,
                        'spaceAfter' => 960,
                        'lineHeight' => 1.0,
                        'keepNext' => true,
                    ]);
                }

                if ($ttdNama !== '') {
                    $ttdCell->addText(
                        $ttdNama,
                        [...$fontTtd, 'bold' => true, 'underline' => 'single'],
                        ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15, 'keepNext' => true]
                    );
                }
                if ($ttdPangkat !== '') {
                    $ttdCell->addText(
                        $ttdPangkat,
                        $fontTtd,
                        ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15, 'keepNext' => true]
                    );
                }
                if ($ttdNip !== '') {
                    $ttdCell->addText(
                        $ttdNip,
                        $fontTtd,
                        ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]
                    );
                }
            }

            // =================================================================
            // 7. BLOK TEMBUSAN (DI BAWAH AREA TTD, RATA KIRI PENUH, TABEL 2 KOLOM)
            // =================================================================
            if (!empty($tembusan)) {
                $section->addText('Tembusan:', $fontNormal, [
                    'alignment' => Jc::START,
                    'spaceBefore' => 160,
                    'spaceAfter' => 20,
                    'lineHeight' => 1.15,
                    'keepNext' => true,
                ]);

                // 2 kolom: 360 + 10752 = 11112 twips
                $tembusanTable = $section->addTable([
                    ...$borderlessTable,
                    'cellMarginBottom' => 15,
                ]);
                foreach ($tembusan as $idx => $item) {
                    $tembusanTable->addRow(null, ['cantSplit' => true]);
                    $tembusanTable->addCell(360, ['valign' => 'top'])
                        ->addText(($idx + 1) . '.', $fontNormal, ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
                    $tembusanTable->addCell(10752, ['valign' => 'top'])
                        ->addText($item, $fontNormal, ['alignment' => Jc::START, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
                }
            }

            // =================================================================
            // 8. HALAMAN 2: LAMPIRAN (PAGE BREAK, JIKA LAMPIRAN === 'ya')
            // =================================================================
            if ($lampiran === 'ya') {
                $section->addPageBreak();

                $judulLampSurat = $instansi === 'setda'
                    ? 'Surat Sekretaris Daerah'
                    : 'Surat Kepala Bappelitbang';
                $fontLampHeader = ['name' => 'Arial', 'size' => 11, 'color' => '000000'];

                // Tabel luar 2 kolom (kiri 5300 + kanan 5812 = 11112 twips) dengan sub-tabel 3 kolom
                $lampOuterTable = $section->addTable($borderlessTable);
                $lampOuterTable->addRow(null, ['cantSplit' => true]);
                $lampOuterTable->addCell(5300)->addText('', $fontLampHeader);

                $lampRightCell = $lampOuterTable->addCell(5812, ['valign' => 'top']);
                $lampSubTable = $lampRightCell->addTable([
                    ...$borderlessTable,
                    'width' => 5812,
                    'cellMarginBottom' => 15,
                ]);
                $lampMetaRows = [
                    ['Lampiran I', '', $judulLampSurat],
                    ['Nomor', ':', $nomorLengkap],
                    ['Tanggal', ':', $tglSuratIndo],
                ];
                foreach ($lampMetaRows as [$lbl, $sep, $val]) {
                    $lampSubTable->addRow(null, ['cantSplit' => true]);
                    $lampSubTable->addCell(1300, ['valign' => 'top'])
                        ->addText($lbl, $fontLampHeader, ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
                    $lampSubTable->addCell(220, ['valign' => 'top'])
                        ->addText($sep, $fontLampHeader, ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
                    $lampSubTable->addCell(4292, ['valign' => 'top'])
                        ->addText($val, $fontLampHeader, ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
                }

                $judulDaftar = $jenisSurat === 'undangan' ? 'DAFTAR UNDANGAN' : 'DAFTAR SKPD';
                $section->addText(
                    $judulDaftar,
                    ['name' => 'Arial', 'size' => 12, 'bold' => true, 'underline' => 'single', 'color' => '000000'],
                    ['alignment' => Jc::CENTER, 'spaceBefore' => 240, 'spaceAfter' => 200, 'lineHeight' => 1.15]
                );

                if (empty($daftarLampiran)) {
                    $section->addText(
                        '(Belum ada daftar tujuan yang dipilih)',
                        ['name' => 'Arial', 'size' => 11, 'italic' => true, 'color' => '666666'],
                        ['alignment' => Jc::CENTER]
                    );
                } else {
                    // 3 kolom: 560 + 480 + 10072 = 11112 twips
                    $lampListTable = $section->addTable([
                        ...$borderlessTable,
                        'cellMarginTop' => 25,
                        'cellMarginBottom' => 25,
                    ]);
                    foreach ($daftarLampiran as $index => $namaTujuan) {
                        $lampListTable->addRow(null, ['cantSplit' => true]);
                        $lampListTable->addCell(560)->addText('', $fontNormal);
                        $lampListTable->addCell(480, ['valign' => 'top'])
                            ->addText(($index + 1) . '.', $fontNormal, ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2]);
                        $lampListTable->addCell(10072, ['valign' => 'top'])
                            ->addText($namaTujuan, $fontNormal, ['alignment' => Jc::START, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.2]);
                    }
                }
            }

            $tmpDir = storage_path('app/private/tmp');
            if (!is_dir($tmpDir)) {
                mkdir($tmpDir, 0755, true);
            }
            $docxPath = $tmpDir . DIRECTORY_SEPARATOR . 'surat_' . Str::uuid() . '.docx';

            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($docxPath);

            $prefix = $jenisSurat === 'undangan' ? 'Surat_Undangan_' : 'Surat_Keluar_Biasa_';
            $slugPerihal = Str::slug($perihal, '_');
            if ($slugPerihal === '') {
                $slugPerihal = 'SIJANTUNG';
            }
            $slugPerihal = Str::limit($slugPerihal, 60, '');
            $downloadName = $prefix . trim($slugPerihal, '_') . '.docx';

            return response()->download($docxPath, $downloadName, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])->deleteFileAfterSend(true);
        } finally {
            foreach ($tempFiles as $path) {
                if (is_string($path) && is_file($path)) {
                    @unlink($path);
                }
            }
        }
    }

    /**
     * Memangkas margin transparan/putih berlebih pada gambar PNG (seperti ttebox_kaban.png)
     * ke file sementara, serta menempelkan QR opsional langsung di kotak QR sebelah kiri.
     *
     * @param array<int, string> $tempFiles
     */
    private function trimTransparentImage(
        string $path,
        array &$tempFiles,
        ?string $qrTempPath = null,
        bool &$qrEmbedded = false
    ): string {
        $qrEmbedded = false;

        if (!is_file($path) || !function_exists('imagecreatefrompng')) {
            return $path;
        }

        $src = @imagecreatefrompng($path);
        if ($src === false) {
            return $path;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $minX = $w;
        $maxX = 0;
        $minY = $h;
        $maxY = 0;

        for ($y = 0; $y < $h; $y += 2) {
            for ($x = 0; $x < $w; $x += 2) {
                $rgba = imagecolorat($src, $x, $y);
                $alpha = ($rgba & 0x7F000000) >> 24;
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                if ($alpha < 115 && ($r < 240 || $g < 240 || $b < 240)) {
                    if ($x < $minX) {
                        $minX = $x;
                    }
                    if ($x > $maxX) {
                        $maxX = $x;
                    }
                    if ($y < $minY) {
                        $minY = $y;
                    }
                    if ($y > $maxY) {
                        $maxY = $y;
                    }
                }
            }
        }

        if ($maxX <= $minX || $maxY <= $minY) {
            return $path;
        }

        $pad = 4;
        $cropX = max(0, $minX - $pad);
        $cropY = max(0, $minY - $pad);
        $cropW = min($w - $cropX, ($maxX - $minX) + ($pad * 2) + 2);
        $cropH = min($h - $cropY, ($maxY - $minY) + ($pad * 2) + 2);

        $canvas = imagecreatetruecolor($cropW, $cropH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopy($canvas, $src, 0, 0, $cropX, $cropY, $cropW, $cropH);

        if ($qrTempPath !== null && is_file($qrTempPath)) {
            $qrRaw = @file_get_contents($qrTempPath);
            $qrImg = $qrRaw !== false ? @imagecreatefromstring($qrRaw) : false;
            if ($qrImg !== false) {
                $dividerX = null;
                $startScan = (int) round($cropW * 0.16);
                $endScan = (int) round($cropW * 0.34);
                for ($x = $startScan; $x <= $endScan; $x++) {
                    $darkCount = 0;
                    $sampleTotal = 0;
                    for ($y = (int) round($cropH * 0.1); $y <= (int) round($cropH * 0.9); $y += 3) {
                        $rgb = imagecolorat($canvas, $x, $y);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;
                        $sampleTotal++;
                        if ($r < 80 && $g < 80 && $b < 80) {
                            $darkCount++;
                        }
                    }
                    if ($sampleTotal > 0 && ($darkCount / $sampleTotal) >= 0.85) {
                        $dividerX = $x;
                        break;
                    }
                }

                if ($dividerX !== null && $dividerX > 60) {
                    $innerMargin = 22;
                    $boxLeft = $innerMargin;
                    $boxTop = $innerMargin;
                    $boxRight = $dividerX - 18;
                    $boxBottom = $cropH - $innerMargin;
                    $availW = $boxRight - $boxLeft;
                    $availH = $boxBottom - $boxTop;

                    if ($availW > 40 && $availH > 40) {
                        imagefilledrectangle($canvas, $boxLeft, $boxTop, $boxRight, $boxBottom, $white);
                        $qrW = imagesx($qrImg);
                        $qrH = imagesy($qrImg);
                        $scale = min(($availW - 12) / max(1, $qrW), ($availH - 12) / max(1, $qrH));
                        $dstW = max(1, (int) round($qrW * $scale));
                        $dstH = max(1, (int) round($qrH * $scale));
                        $dstX = $boxLeft + (int) round(($availW - $dstW) / 2);
                        $dstY = $boxTop + (int) round(($availH - $dstH) / 2);
                        imagecopyresampled($canvas, $qrImg, $dstX, $dstY, 0, 0, $dstW, $dstH, $qrW, $qrH);
                        $qrEmbedded = true;
                    }
                }
            }
        }

        $tmpDir = storage_path('app/private/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }
        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'tte_trim_' . Str::uuid() . '.png';
        imagepng($canvas, $outPath);

        $tempFiles[] = $outPath;

        return $outPath;
    }

    private function cleanText(string $value): string
    {
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';

        return trim(preg_replace('/\r\n|\r|\n/', ' ', $cleaned) ?? '');
    }

    private function cleanMultiline(string $value): string
    {
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';
        $cleaned = str_replace(["\r\n", "\r"], "\n", $cleaned);

        return trim($cleaned);
    }

    /**
     * @return array<int, string>
     */
    private function splitParagraphs(string $text): array
    {
        return array_values(array_filter(
            array_map('trim', explode("\n", $text)),
            fn ($p) => $p !== ''
        ));
    }

    private function formatTanggalIndo(string $dateStr): string
    {
        if ($dateStr === '') {
            return '..........................';
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateStr, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
            if (isset(self::BULAN_ID[$month])) {
                return "{$day} " . self::BULAN_ID[$month] . " {$year}";
            }
        }

        return $dateStr;
    }

    private function decodeBase64Image(?string $dataUri): ?string
    {
        if (!$dataUri || !str_starts_with($dataUri, 'data:image/')) {
            return null;
        }

        if (!preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/s', $dataUri, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) === 0 || strlen($binary) > 5 * 1024 * 1024) {
            return null;
        }

        $info = @getimagesizefromstring($binary);
        if ($info === false) {
            return null;
        }

        $tmpDir = storage_path('app/private/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $ext = strtolower($matches[1]);
        if ($ext === 'webp' && function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring($binary);
            if ($img === false) {
                return null;
            }
            $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'qr_' . Str::uuid() . '.png';
            imagepng($img, $outPath);

            return $outPath;
        }

        $safeExt = $ext === 'jpeg' ? 'jpg' : $ext;
        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'qr_' . Str::uuid() . '.' . $safeExt;
        file_put_contents($outPath, $binary);

        return $outPath;
    }
}
