<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\ListItem;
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

            $phpWord = new PhpWord();
            $phpWord->getCompatibility()->setOoxmlVersion(15);
            $phpWord->setDefaultFontName('Arial');
            $phpWord->setDefaultFontSize(12);
            $phpWord->setDefaultParagraphStyle([
                'spaceBefore' => 0,
                'spaceAfter' => 0,
                'lineHeight' => 1.15,
            ]);

            $phpWord->addNumberingStyle('list_tembusan', [
                'type' => 'singleLevel',
                'levels' => [
                    [
                        'format' => 'decimal',
                        'text' => '%1.',
                        'left' => Converter::cmToTwip(0.75),
                        'hanging' => Converter::cmToTwip(0.75),
                        'tabPos' => Converter::cmToTwip(0.75),
                        'font' => 'Arial',
                    ],
                ],
            ]);

            $section = $phpWord->addSection([
                'paperSize' => 'A4',
                'marginTop' => Converter::cmToTwip(1.2),
                'marginBottom' => Converter::cmToTwip(1.5),
                'marginLeft' => Converter::cmToTwip(1.5),
                'marginRight' => Converter::cmToTwip(1.5),
            ]);

            // Lebar area cetak A4 (21cm - 1.5cm - 1.5cm = 18.0 cm)
            $contentWidth = Converter::cmToTwip(18.0);
            $firstLineIndent = Converter::cmToTwip(1.25);

            $borderlessTable = [
                'borderSize' => 0,
                'borderColor' => 'FFFFFF',
                'borderTopStyle' => 'none',
                'borderBottomStyle' => 'none',
                'borderLeftStyle' => 'none',
                'borderRightStyle' => 'none',
                'borderInsideHStyle' => 'none',
                'borderInsideVStyle' => 'none',
                'cellMarginTop' => 15,
                'cellMarginBottom' => 15,
                'cellMarginLeft' => 0,
                'cellMarginRight' => 0,
            ];

            $fontNormal = ['name' => 'Arial', 'size' => 12, 'color' => '000000'];
            $fontBold = ['name' => 'Arial', 'size' => 12, 'bold' => true, 'color' => '000000'];

            // =================================================================
            // 1. KOP SURAT (2 KOLOM TANPA BORDER + GARIS GANDA TIPIS-TEBAL)
            // =================================================================
            $kopTable = $section->addTable([
                ...$borderlessTable,
                'cellMarginTop' => 0,
                'cellMarginBottom' => 40,
            ]);
            $kopTable->addRow();

            $logoCell = $kopTable->addCell(Converter::cmToTwip(2.4), ['valign' => 'center']);
            $logoPath = public_path('images/logotapin.png');
            if (is_file($logoPath)) {
                $logoCell->addImage($logoPath, [
                    'width' => 60,
                    'height' => 69,
                    'alignment' => Jc::CENTER,
                ]);
            }

            $kopTextCell = $kopTable->addCell(Converter::cmToTwip(15.6), ['valign' => 'center']);
            $kopTextCell->addText(
                'PEMERINTAH KABUPATEN TAPIN',
                ['name' => 'Arial', 'size' => 14, 'bold' => true, 'color' => '000000'],
                ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 20, 'lineHeight' => 1.05]
            );

            if ($instansi === 'setda') {
                $kopTextCell->addText(
                    'SEKRETARIAT DAERAH',
                    ['name' => 'Arial', 'size' => 18, 'bold' => true, 'color' => '000000'],
                    ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 30, 'lineHeight' => 1.05]
                );
            } else {
                $namaKantorPath = public_path('images/namakantor.png');
                if (is_file($namaKantorPath)) {
                    $kopTextCell->addImage($namaKantorPath, [
                        'width' => 425,
                        'height' => 31,
                        'alignment' => Jc::CENTER,
                    ]);
                } else {
                    $kopTextCell->addText(
                        'BADAN PERENCANAAN PEMBANGUNAN, PENELITIAN DAN PENGEMBANGAN',
                        ['name' => 'Arial', 'size' => 11, 'bold' => true, 'color' => '000000'],
                        ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 30, 'lineHeight' => 1.05]
                    );
                }
            }

            $kopTextCell->addText(
                'Jalan Datu Nuraya RT 1 Rangda Malingkung, Kawasan Rantau Baru Rantau, Tapin 71114',
                ['name' => 'Arial', 'size' => 10, 'color' => '000000'],
                ['alignment' => Jc::CENTER, 'spaceBefore' => 20, 'spaceAfter' => 0, 'lineHeight' => 1.05]
            );

            // Garis pemisah bawah kop ganda (tipis di atas 0.75pt + tebal di bawah 3pt)
            $sepTable = $section->addTable([
                'borderTopSize' => 6,
                'borderTopColor' => '000000',
                'borderTopStyle' => 'single',
                'borderBottomSize' => 24,
                'borderBottomColor' => '000000',
                'borderBottomStyle' => 'single',
                'borderLeftStyle' => 'none',
                'borderRightStyle' => 'none',
                'borderInsideHStyle' => 'none',
                'borderInsideVStyle' => 'none',
                'cellMarginTop' => 0,
                'cellMarginBottom' => 0,
                'cellMarginLeft' => 0,
                'cellMarginRight' => 0,
            ]);
            $sepTable->addRow(36, ['exactHeight' => true]);
            $sepTable->addCell($contentWidth)->addText(
                '',
                ['name' => 'Arial', 'size' => 1],
                ['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.0]
            );

            // =================================================================
            // 2. TANGGAL SURAT (RAPAT DENGAN BARIS NOMOR)
            // =================================================================
            $section->addText(
                'Rantau, ' . $tglSuratIndo,
                $fontNormal,
                ['alignment' => Jc::END, 'spaceBefore' => 80, 'spaceAfter' => 40, 'lineHeight' => 1.15]
            );

            // =================================================================
            // 3. HEADER SURAT (NOMOR, SIFAT, LAMPIRAN, HAL)
            // =================================================================
            $nomorLengkap = "{$klasifikasi}/{$nomor}{$suffix}";
            $headerRows = [
                ['Nomor', $nomorLengkap, Jc::START],
                ['Sifat', $sifat, Jc::START],
            ];
            if ($lampiran === 'ya') {
                $headerRows[] = ['Lampiran', 'satu lampiran', Jc::START];
            }
            $headerRows[] = ['Hal', $perihal, Jc::BOTH];

            $headerTable = $section->addTable($borderlessTable);
            foreach ($headerRows as [$label, $val, $align]) {
                $headerTable->addRow();
                $headerTable->addCell(Converter::cmToTwip(2.4), ['valign' => 'top'])
                    ->addText($label, $fontNormal, ['spaceAfter' => 0, 'lineHeight' => 1.15]);
                $headerTable->addCell(Converter::cmToTwip(0.45), ['valign' => 'top'])
                    ->addText(':', $fontNormal, ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
                $headerTable->addCell(Converter::cmToTwip(15.15), ['valign' => 'top'])
                    ->addText($val, $fontNormal, ['alignment' => $align, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
            }

            // =================================================================
            // 4. BLOK TUJUAN (Yth. rata kiri, Bapak/Ibu di 1.25cm sejajar paragraf 1,
            //    di rata kiri, Rantau menjorok ~0.6cm ke kanan dari di)
            // =================================================================
            $section->addText('', ['name' => 'Arial', 'size' => 6], ['spaceBefore' => 0, 'spaceAfter' => 40, 'lineHeight' => 1.0]);

            $tujuanTable = $section->addTable([
                ...$borderlessTable,
                'cellMarginTop' => 0,
                'cellMarginBottom' => 0,
            ]);
            $tujuanTable->addRow();
            $tujuanTable->addCell($firstLineIndent, ['valign' => 'top'])
                ->addText('Yth.', $fontNormal, ['spaceAfter' => 0, 'lineHeight' => 1.15]);

            $tujuanValCell = $tujuanTable->addCell($contentWidth - $firstLineIndent, ['valign' => 'top']);
            $tujuanLines = array_values(array_filter(
                array_map('trim', explode("\n", $tujuanRaw)),
                fn ($l) => $l !== ''
            ));
            if (empty($tujuanLines)) {
                $tujuanLines = ['Bapak/Ibu'];
            }
            foreach ($tujuanLines as $line) {
                $tujuanValCell->addText($line, $fontNormal, ['spaceAfter' => 0, 'lineHeight' => 1.15]);
            }
            if ($lampiran === 'ya') {
                $tujuanValCell->addText('(Daftar Terlampir)', $fontNormal, ['spaceAfter' => 0, 'lineHeight' => 1.15]);
            }

            $section->addText('di', $fontNormal, [
                'spaceBefore' => 20,
                'spaceAfter' => 0,
                'lineHeight' => 1.15,
            ]);
            $section->addText($tempatTujuan, $fontNormal, [
                'indentation' => ['left' => Converter::cmToTwip(0.6)],
                'spaceBefore' => 0,
                'spaceAfter' => 180,
                'lineHeight' => 1.15,
            ]);

            // =================================================================
            // 5. ISI SURAT (PEMBUKA, JADWAL UNDANGAN, PENUTUP)
            // =================================================================
            $bodyParaStyle = [
                'alignment' => Jc::BOTH,
                'indentation' => ['firstLine' => $firstLineIndent],
                'lineHeight' => 1.35,
                'spaceBefore' => 0,
                'spaceAfter' => 100,
            ];

            foreach ($this->splitParagraphs($pembukaRaw) as $paragraf) {
                $section->addText($paragraf, $fontNormal, $bodyParaStyle);
            }

            if ($jenisSurat === 'undangan') {
                $jadwalTable = $section->addTable([
                    ...$borderlessTable,
                    'cellMarginTop' => 25,
                    'cellMarginBottom' => 25,
                ]);
                $jadwalRows = [
                    ['hari, tanggal', $hariTanggal],
                    ['waktu', $waktu],
                    ['tempat', $tempatAcara],
                    ['acara', $acara],
                ];
                foreach ($jadwalRows as [$label, $val]) {
                    $jadwalTable->addRow(null, ['cantSplit' => true]);
                    // Spacer 1.25cm agar rata lurus dengan awal paragraf pembuka
                    $jadwalTable->addCell($firstLineIndent)->addText('', $fontNormal, ['spaceAfter' => 0]);
                    $jadwalTable->addCell(Converter::cmToTwip(3.15), ['valign' => 'top'])
                        ->addText($label, $fontNormal, ['spaceAfter' => 0, 'lineHeight' => 1.2]);
                    $jadwalTable->addCell(Converter::cmToTwip(0.45), ['valign' => 'top'])
                        ->addText(':', $fontNormal, ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.2]);
                    $jadwalTable->addCell(Converter::cmToTwip(13.15), ['valign' => 'top'])
                        ->addText($val, $fontNormal, ['alignment' => Jc::BOTH, 'spaceAfter' => 0, 'lineHeight' => 1.2]);
                }

                $section->addText('', ['name' => 'Arial', 'size' => 6], ['spaceBefore' => 0, 'spaceAfter' => 60, 'lineHeight' => 1.0]);
            }

            foreach ($this->splitParagraphs($penutupRaw) as $paragraf) {
                $section->addText($paragraf, $fontNormal, $bodyParaStyle);
            }

            // =================================================================
            // 6. AREA TANDA TANGAN (KANAN, DI ATAS TEMBUSAN)
            // =================================================================
            $qrTempPath = $this->decodeBase64Image($validated['qr_base64'] ?? null);
            if ($qrTempPath !== null) {
                $tempFiles[] = $qrTempPath;
            }

            $section->addText('', ['name' => 'Arial', 'size' => 10], ['spaceBefore' => 140, 'spaceAfter' => 0, 'lineHeight' => 1.0]);

            // Setda atau mode kosong => area TTD kosong (ruang kosong standar, tetap izinkan QR opsional)
            if ($instansi === 'setda' || $ttdMode === 'kosong') {
                if ($qrTempPath !== null) {
                    $section->addImage($qrTempPath, [
                        'width' => 62,
                        'height' => 62,
                        'alignment' => Jc::END,
                    ]);
                } else {
                    $section->addText('', $fontNormal, [
                        'spaceBefore' => 0,
                        'spaceAfter' => Converter::cmToTwip(2.8),
                        'lineHeight' => 1.0,
                    ]);
                }
            } elseif ($ttdMode === 'tte') {
                $tteInfo = $this->prepareTteBoxImage($qrTempPath, $tempFiles);
                if ($tteInfo !== null) {
                    $section->addImage($tteInfo['path'], [
                        'width' => $tteInfo['width_pt'],
                        'height' => $tteInfo['height_pt'],
                        'alignment' => Jc::END,
                    ]);
                    if (!$tteInfo['qr_embedded'] && $qrTempPath !== null) {
                        $section->addImage($qrTempPath, [
                            'width' => 56,
                            'height' => 56,
                            'alignment' => Jc::END,
                        ]);
                    }
                } elseif ($qrTempPath !== null) {
                    $section->addImage($qrTempPath, [
                        'width' => 62,
                        'height' => 62,
                        'alignment' => Jc::END,
                    ]);
                }
            } else {
                // Mode Basah: kolom kanan rata tengah
                $ttdTable = $section->addTable([
                    ...$borderlessTable,
                    'cellMarginTop' => 0,
                    'cellMarginBottom' => 0,
                ]);
                $ttdTable->addRow(null, ['cantSplit' => true]);
                $ttdTable->addCell(Converter::cmToTwip(9.5))->addText('', $fontNormal);

                $ttdCell = $ttdTable->addCell(Converter::cmToTwip(8.5), ['valign' => 'top']);
                if ($ttdJabatan !== '') {
                    $ttdCell->addText(
                        mb_strtoupper($ttdJabatan, 'UTF-8'),
                        ['name' => 'Arial', 'size' => 11.5, 'bold' => true, 'color' => '000000'],
                        ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.15, 'keepNext' => true]
                    );
                }

                if ($qrTempPath !== null) {
                    $ttdCell->addImage($qrTempPath, [
                        'width' => 58,
                        'height' => 58,
                        'alignment' => Jc::CENTER,
                    ]);
                } else {
                    $ttdCell->addText('', $fontNormal, [
                        'spaceBefore' => 0,
                        'spaceAfter' => Converter::cmToTwip(1.9),
                        'lineHeight' => 1.0,
                        'keepNext' => true,
                    ]);
                }

                if ($ttdNama !== '') {
                    $ttdCell->addText(
                        $ttdNama,
                        ['name' => 'Arial', 'size' => 11.5, 'bold' => true, 'underline' => 'single', 'color' => '000000'],
                        ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.15, 'keepNext' => true]
                    );
                }
                if ($ttdPangkat !== '') {
                    $ttdCell->addText(
                        $ttdPangkat,
                        ['name' => 'Arial', 'size' => 11.5, 'color' => '000000'],
                        ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.15, 'keepNext' => true]
                    );
                }
                if ($ttdNip !== '') {
                    $ttdCell->addText(
                        $ttdNip,
                        ['name' => 'Arial', 'size' => 11.5, 'color' => '000000'],
                        ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.15]
                    );
                }
            }

            // =================================================================
            // 7. BLOK TEMBUSAN (DI BAWAH AREA TTD / BOX TTE, RATA KIRI PENUH)
            // =================================================================
            if (!empty($tembusan)) {
                $section->addText('Tembusan:', $fontNormal, [
                    'alignment' => Jc::START,
                    'spaceBefore' => 240,
                    'spaceAfter' => 30,
                    'lineHeight' => 1.15,
                    'keepNext' => true,
                ]);
                foreach ($tembusan as $idx => $item) {
                    $section->addListItem(
                        $item,
                        0,
                        $fontNormal,
                        'list_tembusan',
                        [
                            'alignment' => Jc::START,
                            'spaceBefore' => 0,
                            'spaceAfter' => 20,
                            'lineHeight' => 1.15,
                            'keepNext' => $idx < count($tembusan) - 1,
                        ]
                    );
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

                $lampHeadTable = $section->addTable([
                    ...$borderlessTable,
                    'cellMarginTop' => 10,
                    'cellMarginBottom' => 10,
                ]);
                $lampMetaRows = [
                    ['Lampiran I', '', $judulLampSurat],
                    ['Nomor', ':', $nomorLengkap],
                    ['Tanggal', ':', $tglSuratIndo],
                ];
                foreach ($lampMetaRows as [$lbl, $sep, $val]) {
                    $lampHeadTable->addRow();
                    $lampHeadTable->addCell(Converter::cmToTwip(8.6))->addText('', $fontLampHeader);
                    $lampHeadTable->addCell(Converter::cmToTwip(2.2), ['valign' => 'top'])
                        ->addText($lbl, $fontLampHeader, ['spaceAfter' => 0, 'lineHeight' => 1.15]);
                    $lampHeadTable->addCell(Converter::cmToTwip(0.4), ['valign' => 'top'])
                        ->addText($sep, $fontLampHeader, ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
                    $lampHeadTable->addCell(Converter::cmToTwip(6.8), ['valign' => 'top'])
                        ->addText($val, $fontLampHeader, ['spaceAfter' => 0, 'lineHeight' => 1.15]);
                }

                $judulDaftar = $jenisSurat === 'undangan' ? 'DAFTAR UNDANGAN' : 'DAFTAR SKPD';
                $section->addText(
                    $judulDaftar,
                    ['name' => 'Arial', 'size' => 12, 'bold' => true, 'underline' => 'single', 'color' => '000000'],
                    ['alignment' => Jc::CENTER, 'spaceBefore' => 320, 'spaceAfter' => 240, 'lineHeight' => 1.15]
                );

                if (empty($daftarLampiran)) {
                    $section->addText(
                        '(Belum ada daftar tujuan yang dipilih)',
                        ['name' => 'Arial', 'size' => 11, 'italic' => true, 'color' => '666666'],
                        ['alignment' => Jc::CENTER]
                    );
                } else {
                    $lampListTable = $section->addTable([
                        ...$borderlessTable,
                        'cellMarginTop' => 25,
                        'cellMarginBottom' => 25,
                    ]);
                    foreach ($daftarLampiran as $index => $namaTujuan) {
                        $lampListTable->addRow(null, ['cantSplit' => true]);
                        $lampListTable->addCell(Converter::cmToTwip(0.8))->addText('', $fontNormal);
                        $lampListTable->addCell(Converter::cmToTwip(1.0), ['valign' => 'top'])
                            ->addText(($index + 1) . '.', $fontNormal, ['spaceAfter' => 0, 'lineHeight' => 1.2]);
                        $lampListTable->addCell(Converter::cmToTwip(16.2), ['valign' => 'top'])
                            ->addText($namaTujuan, $fontNormal, ['alignment' => Jc::START, 'spaceAfter' => 0, 'lineHeight' => 1.2]);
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

    /**
     * Memangkas margin kosong di sekeliling ttebox_kaban.png agar rata kanan presisi di Word,
     * serta menempelkan QR Code (bila dikirim) langsung di kotak QR sebelah kiri.
     *
     * @param array<int, string> $tempFiles
     * @return array{path: string, width_pt: float, height_pt: float, qr_embedded: bool}|null
     */
    private function prepareTteBoxImage(?string $qrTempPath, array &$tempFiles): ?array
    {
        $sourcePath = public_path('images/ttebox_kaban.png');
        if (!is_file($sourcePath)) {
            return null;
        }

        $targetWidthPt = 270.0; // ~9.52 cm (presisi skala kotak QR 1.7cm)

        if (!function_exists('imagecreatefrompng')) {
            $size = @getimagesize($sourcePath);
            $ratio = ($size && $size[0] > 0) ? ($size[1] / $size[0]) : (593 / 3763);

            return [
                'path' => $sourcePath,
                'width_pt' => 360.0,
                'height_pt' => round(360.0 * $ratio, 1),
                'qr_embedded' => false,
            ];
        }

        $src = @imagecreatefrompng($sourcePath);
        if ($src === false) {
            return null;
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
            return null;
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

        $qrEmbedded = false;
        if ($qrTempPath !== null && is_file($qrTempPath)) {
            $qrRaw = @file_get_contents($qrTempPath);
            $qrImg = $qrRaw !== false ? @imagecreatefromstring($qrRaw) : false;
            if ($qrImg !== false) {
                // Deteksi garis pembatas vertikal antara kotak QR (kiri) dan teks TTE (kanan)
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
                        // Tutup teks placeholder "QR CODE 1,7 Cm" lalu tempel QR proporsional di tengah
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
        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'tte_crop_' . Str::uuid() . '.png';
        imagepng($canvas, $outPath);

        $tempFiles[] = $outPath;
        $heightPt = round($targetWidthPt * ($cropH / max(1, $cropW)), 1);

        return [
            'path' => $outPath,
            'width_pt' => $targetWidthPt,
            'height_pt' => $heightPt,
            'qr_embedded' => $qrEmbedded,
        ];
    }
}
