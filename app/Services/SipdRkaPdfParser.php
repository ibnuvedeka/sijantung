<?php

namespace App\Services;

use App\Models\Rka;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Smalot\PdfParser\Parser;
use Symfony\Component\Process\Process;

class SipdRkaPdfParser
{
    private const PROGRAM_CODE_REGEX = '\d{1,2}\.\d{2}\.\d{2}';
    private const KEGIATAN_CODE_REGEX = '\d{1,2}\.\d{2}\.\d{2}\.\d{1,2}\.\d{2}';
    private const SUB_KEGIATAN_CODE_REGEX = '\d{1,2}\.\d{2}\.\d{2}\.\d{1,2}\.\d{2}\.\d{4,5}';

    public function parseFile(string $filePath, ?string $originalName = null): array
    {
        $fileName = $originalName ?: basename($filePath);
        $warnings = [];

        $rawText = $this->extractTextWithPhpParser($filePath);
        $phpNormalized = $this->normalizeCodes($rawText);
        $normalizedText = $phpNormalized;
        $usedPdfToText = false;
        $layoutNormalized = '';

        // Fallback ke pdftotext apabila PHP parser gagal mengekstrak teks atau tidak menemukan rekening 6-segmen
        if (trim($normalizedText) === '' || ! $this->hasSixSegmentAccount($normalizedText)) {
            $fallbackText = $this->extractTextWithPdfToText($filePath);
            $layoutNormalized = $this->normalizeCodes($fallbackText);
            $usedPdfToText = true;

            if ($layoutNormalized !== '' && (trim($normalizedText) === '' || $this->hasSixSegmentAccount($layoutNormalized))) {
                $rawText = $fallbackText;
                $normalizedText = $layoutNormalized;
            }
        }

        if (trim($normalizedText) === '') {
            return [
                'file_name' => $fileName,
                'tahun_anggaran' => date('Y'),
                'program' => '',
                'kegiatan' => '',
                'sub_kegiatan' => '',
                'sumber_dana' => '',
                'format_perubahan' => false,
                'accounts' => [],
                'total_pagu' => 0.0,
                'warnings' => ['PDF tidak memiliki lapisan teks (kemungkinan hasil scan gambar) atau gagal dibaca.'],
            ];
        }

        $tahunAnggaran = $this->extractTahunAnggaran($normalizedText);
        $program = $this->extractProgram($normalizedText);
        $kegiatan = $this->extractKegiatan($normalizedText);
        $subKegiatan = $this->extractSubKegiatan($normalizedText);
        $sumberDana = $this->extractSumberDana($normalizedText);
        $isPerubahan = $this->detectFormatPerubahan($normalizedText);

        // Jika header masih ada yang kosong, coba ekstrak dari sumber teks alternatif (pdftotext -layout maupun Smalot\PdfParser)
        if ($program === '' || $kegiatan === '' || $subKegiatan === '' || $sumberDana === '') {
            if (! $usedPdfToText) {
                $layoutNormalized = $this->normalizeCodes($this->extractTextWithPdfToText($filePath));
            }

            $altHeaderTexts = array_values(array_filter([
                $phpNormalized !== $normalizedText ? $phpNormalized : '',
                $layoutNormalized !== $normalizedText ? $layoutNormalized : '',
            ]));

            foreach ($altHeaderTexts as $altText) {
                if ($program === '') {
                    $program = $this->extractProgram($altText);
                }
                if ($kegiatan === '') {
                    $kegiatan = $this->extractKegiatan($altText);
                }
                if ($subKegiatan === '') {
                    $subKegiatan = $this->extractSubKegiatan($altText);
                }
                if ($sumberDana === '') {
                    $sumberDana = $this->extractSumberDana($altText);
                }
            }
        }

        // Turunkan kode hierarki dari Sub Kegiatan / Kegiatan / semua teks dokumen untuk pencarian fallback di seluruh teks
        $combinedHeaderSearchText = implode("\n", array_values(array_filter([$normalizedText, $phpNormalized, $layoutNormalized])));
        $codes = $this->resolveHierarchyCodes($combinedHeaderSearchText, $program, $kegiatan, $subKegiatan);
        $fullCleanTexts = array_values(array_filter([
            $this->stripRightHeaderColumns($normalizedText, false),
            $phpNormalized !== '' && $phpNormalized !== $normalizedText ? $this->stripRightHeaderColumns($phpNormalized, false) : '',
            $layoutNormalized !== '' && $layoutNormalized !== $normalizedText ? $this->stripRightHeaderColumns($layoutNormalized, false) : '',
        ]));

        foreach ($fullCleanTexts as $fullText) {
            if ($subKegiatan === '' && $codes['sub_kegiatan'] !== '') {
                $subKegiatan = $this->extractHierarchyByCode($fullText, 'sub_kegiatan', $codes['sub_kegiatan']);
            }
            if ($kegiatan === '' && $codes['kegiatan'] !== '') {
                $kegiatan = $this->extractHierarchyByCode($fullText, 'kegiatan', $codes['kegiatan']);
            }
            if ($program === '' && $codes['program'] !== '') {
                $program = $this->extractHierarchyByCode($fullText, 'program', $codes['program']);
            }
        }

        // Fallback 1: ambil nama Program / Kegiatan / Sub Kegiatan yang cocok dari tabel rkas jika kodenya sudah ada di database
        if ($program === '' || $kegiatan === '' || $subKegiatan === '') {
            [$program, $kegiatan, $subKegiatan] = $this->resolveMissingFromDatabase(
                $program,
                $kegiatan,
                $subKegiatan,
                $codes['program'],
                $codes['kegiatan'],
                $codes['sub_kegiatan']
            );
        }

        // Fallback 2: jika sub_kegiatan masih kosong padahal kode 6-segmen terdeteksi, bentuk dari nama file PDF
        if ($subKegiatan === '' && $codes['sub_kegiatan'] !== '') {
            $subKegiatan = $this->buildSubKegiatanFromFileName($codes['sub_kegiatan'], $fileName);
        }

        // Fallback 3: sinkronisasi hierarki atas (Program 3-segmen & Kegiatan 5-segmen) dari kode Sub Kegiatan 6-segmen
        if ($subKegiatan !== '' && ($program === '' || $kegiatan === '')) {
            $codes = $this->resolveHierarchyCodes($combinedHeaderSearchText, $program, $kegiatan, $subKegiatan);

            foreach ($fullCleanTexts as $fullText) {
                if ($kegiatan === '' && $codes['kegiatan'] !== '') {
                    $kegiatan = $this->extractHierarchyByCode($fullText, 'kegiatan', $codes['kegiatan']);
                }
                if ($program === '' && $codes['program'] !== '') {
                    $program = $this->extractHierarchyByCode($fullText, 'program', $codes['program']);
                }
            }

            if ($program === '' || $kegiatan === '') {
                [$program, $kegiatan, $subKegiatan] = $this->resolveMissingFromDatabase(
                    $program,
                    $kegiatan,
                    $subKegiatan,
                    $codes['program'],
                    $codes['kegiatan'],
                    $codes['sub_kegiatan']
                );
            }
        }

        $subKegiatan = $this->deduplicateConsecutiveWords($subKegiatan);

        $accounts = $this->extractAccounts(
            $normalizedText,
            $tahunAnggaran,
            $program,
            $kegiatan,
            $subKegiatan,
            $sumberDana,
            $isPerubahan
        );

        if (empty($accounts)) {
            $warnings[] = 'Tidak ditemukan kode rekening 6-segmen (mis. 5.1.02.01.001.00052) dalam PDF ini.';
        }

        if ($program === '') {
            $warnings[] = 'Nama Program tidak terdeteksi otomatis; periksa atau lengkapi pada panel metadata/preview sebelum menyimpan.';
        }

        if ($kegiatan === '') {
            $warnings[] = 'Nama Kegiatan tidak terdeteksi otomatis; periksa atau lengkapi pada panel metadata/preview sebelum menyimpan.';
        }

        if ($subKegiatan === '') {
            $warnings[] = 'Nama Sub Kegiatan tidak terdeteksi otomatis; periksa atau lengkapi pada panel metadata/preview sebelum menyimpan.';
        }

        $totalPagu = array_reduce($accounts, fn (float $sum, array $acc) => $sum + (float) $acc['pagu'], 0.0);

        return [
            'file_name' => $fileName,
            'tahun_anggaran' => $tahunAnggaran,
            'program' => $program,
            'kegiatan' => $kegiatan,
            'sub_kegiatan' => $subKegiatan,
            'sumber_dana' => $sumberDana,
            'format_perubahan' => $isPerubahan,
            'accounts' => $accounts,
            'total_pagu' => $totalPagu,
            'warnings' => $warnings,
        ];
    }

    public function commitImport(array $records): array
    {
        return DB::transaction(function () use ($records) {
            $created = 0;
            $updated = 0;

            foreach ($records as $rec) {
                $subKegiatan = $this->deduplicateConsecutiveWords((string) ($rec['sub_kegiatan'] ?? ''));
                $kode = trim((string) ($rec['kode'] ?? ''));

                if ($subKegiatan === '' || $kode === '') {
                    continue;
                }

                $pagu = round((float) ($rec['pagu'] ?? 0), 2);
                $rincianItems = is_array($rec['rincian_items'] ?? null) ? $rec['rincian_items'] : [];
                $cleanNama = $this->cleanAccountName((string) ($rec['nama'] ?? ''));

                $existing = Rka::where('sub_kegiatan', $subKegiatan)
                    ->where('kode', $kode)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $totalRealisasi = (float) $existing->transaksis()->lockForUpdate()->sum('jumlah');
                    $newSisa = max(0.0, $pagu - $totalRealisasi);
                    $oldPagu = round((float) $existing->pagu, 2);
                    $paguMurni = $existing->pagu_murni !== null
                        ? round((float) $existing->pagu_murni, 2)
                        : $oldPagu;
                    $history = is_array($existing->pagu_history) ? $existing->pagu_history : [];

                    if (abs($oldPagu - $pagu) >= 0.01) {
                        $selisih = round($pagu - $oldPagu, 2);
                        $history[] = [
                            'tanggal' => now()->toDateTimeString(),
                            'sumber' => 'Import PDF RKA Perubahan',
                            'pagu_sebelum' => $oldPagu,
                            'pagu_sesudah' => $pagu,
                            'selisih' => $selisih,
                            'keterangan' => $pagu > $oldPagu ? 'Penambahan Pagu' : 'Pengurangan / Efisiensi Pagu',
                        ];
                    }

                    $existing->update([
                        'tahun_anggaran' => trim((string) ($rec['tahun_anggaran'] ?? $existing->tahun_anggaran ?: '2026')),
                        'program' => preg_replace('/\s+/', ' ', trim((string) ($rec['program'] ?? $existing->program))),
                        'kegiatan' => preg_replace('/\s+/', ' ', trim((string) ($rec['kegiatan'] ?? $existing->kegiatan))),
                        'sub_kegiatan' => $subKegiatan,
                        'sumber_dana' => isset($rec['sumber_dana']) && trim((string) $rec['sumber_dana']) !== ''
                            ? trim((string) $rec['sumber_dana'])
                            : $existing->sumber_dana,
                        'nama' => $cleanNama !== '' ? $cleanNama : $existing->nama,
                        'rincian_items' => ! empty($rincianItems) ? $rincianItems : ($existing->rincian_items ?? []),
                        'pagu' => $pagu,
                        'pagu_murni' => $paguMurni,
                        'pagu_history' => $history,
                        'sisa' => $newSisa,
                    ]);

                    $updated++;
                } else {
                    $initialHistory = [[
                        'tanggal' => now()->toDateTimeString(),
                        'sumber' => 'Import PDF SIPD (Awal)',
                        'pagu_sebelum' => 0.0,
                        'pagu_sesudah' => $pagu,
                        'selisih' => $pagu,
                        'keterangan' => 'Pagu Awal Import PDF SIPD',
                    ]];

                    Rka::create([
                        'tahun_anggaran' => trim((string) ($rec['tahun_anggaran'] ?? '2026')) ?: '2026',
                        'program' => preg_replace('/\s+/', ' ', trim((string) ($rec['program'] ?? ''))),
                        'kegiatan' => preg_replace('/\s+/', ' ', trim((string) ($rec['kegiatan'] ?? ''))),
                        'sub_kegiatan' => $subKegiatan,
                        'sumber_dana' => isset($rec['sumber_dana']) && trim((string) $rec['sumber_dana']) !== ''
                            ? trim((string) $rec['sumber_dana'])
                            : null,
                        'kode' => $kode,
                        'nama' => $cleanNama !== '' ? $cleanNama : ('Belanja Rekening ' . $kode),
                        'rincian_items' => $rincianItems,
                        'pagu' => $pagu,
                        'pagu_murni' => $pagu,
                        'pagu_history' => $initialHistory,
                        'sisa' => $pagu,
                    ]);

                    $created++;
                }
            }

            return [
                'created' => $created,
                'updated' => $updated,
            ];
        });
    }

    public function cleanAccountName(string $name): string
    {
        $clean = preg_split('/(?:\[\s*[#-]\s*\]|Sumber\s+(?:Pendanaan|Dana)\s*:)/i', $name)[0];
        $clean = preg_replace('/(?<![\d.,])(?:Rp\.?\s*)?-?\d{1,3}(?:[.,]\d{3})*[.,]\d{2}(?![\d.,])/', ' ', $clean);
        $clean = preg_replace('/\(\s*\)/', ' ', $clean);
        $clean = preg_replace(
            '/\b(?:Rincian\s+Perhitungan|Sebelum|Sesudah|Koefisien|Satuan|Harga\s*\(Rp\)|PPN|Jumlah\s*\(Rp\)|Bertambah\s*\/|\(Berkurang\)|Kode\s+Rekening|Uraian)\b/i',
            ' ',
            $clean
        );

        return preg_replace('/\s+/', ' ', trim($clean, " \t\n\r\0\x0B|-:"));
    }

    public function deduplicateConsecutiveWords(string $text): string
    {
        $clean = preg_replace('/\s+/', ' ', trim($text));
        if ($clean === '') {
            return '';
        }

        return (string) preg_replace('/\b([\p{L}\p{N}]+)(?:\s+\1)+\b/iu', '$1', $clean);
    }

    private function extractTextWithPhpParser(string $filePath): string
    {
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($filePath);

            return (string) $pdf->getText();
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function extractTextWithPdfToText(string $filePath): string
    {
        $candidates = [
            'pdftotext',
            'C:\\laragon\\bin\\poppler\\Library\\bin\\pdftotext.exe',
            'C:\\laragon\\bin\\poppler\\bin\\pdftotext.exe',
            'C:\\Program Files\\poppler\\Library\\bin\\pdftotext.exe',
            'C:\\Program Files\\poppler\\bin\\pdftotext.exe',
            '/usr/bin/pdftotext',
            '/usr/local/bin/pdftotext',
        ];

        foreach ($candidates as $binary) {
            if ($binary !== 'pdftotext' && ! file_exists($binary)) {
                continue;
            }

            try {
                $process = new Process([$binary, '-layout', '-enc', 'UTF-8', $filePath, '-']);
                $process->setTimeout(20);
                $process->run();

                if ($process->isSuccessful()) {
                    $output = $process->getOutput();
                    if (trim($output) !== '') {
                        return $output;
                    }
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return '';
    }

    private function normalizeCodes(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // Satukan kode angka yang terpecah baris/spasi pada titik (mis. 5.1.02.01.001.\n00052)
        for ($i = 0; $i < 3; $i++) {
            $text = (string) preg_replace('/(\d)\s*\.\s*(\d)/', '$1.$2', $text);
        }

        // 1) Pisahkan kode rekening 6-segmen yang menempel langsung ke huruf nama rekening
        $text = (string) preg_replace('/(?<!\d)(\d\.\d\.\d{2}\.\d{2}\.\d{3}\.\d{4,5})([A-Za-z])/', '$1 $2', $text);

        // 2) Pisahkan angka desimal uang (,00 / ,50 dll.) yang menempel ke angka koefisien berikutnya atau tanda minus
        $text = (string) preg_replace('/(\d{1,3}(?:\.\d{3})*,\d{2})(?=\d|-)/', '$1 ', $text);

        // 3) Pisahkan satuan/kata yang menempel langsung ke angka uang atau antar-satuan berurutan
        $text = (string) preg_replace('/([A-Za-z\)])(\d{1,3}(?:\.\d{3})*,\d{2})/', '$1 $2', $text);
        $text = (string) preg_replace(
            '/(\b(?:Orang|Jam|Kali|Bulan|Kegiatan|Lembar|Buah|Paket|Set|Meter|Group|Ls|Spot|Tayang|Pekerjaan|Pelajaran))(Orang|Jam|Kali|Bulan|Kegiatan|Lembar|Buah|Paket|Set|Meter|Group|Ls|Spot|Tayang|Pekerjaan|Pelajaran)\b/i',
            '$1 $2',
            $text
        );

        return $text;
    }

    private function hasSixSegmentAccount(string $text): bool
    {
        return (bool) preg_match('/(?<!\d)(\d\.\d\.\d{2}\.\d{2}\.\d{3}\.\d{4,5})(?!\d)/', $text);
    }

    /**
     * Pangkas kolom kanan pada blok header SIPD (SPM, Jenis Layanan, Sumber Pendanaan, Lokasi, dll.)
     * agar tidak menempel pada baris Program, Kegiatan, maupun Sub Kegiatan.
     */
    private function stripRightHeaderColumns(string $text, bool $onlyBeforeDetails = true): string
    {
        $headerPart = $text;
        if ($onlyBeforeDetails && preg_match('/Rincian\s+Anggaran\s+Belanja\s+Sub\s+Kegiatan/i', $text, $m, PREG_OFFSET_CAPTURE)) {
            $headerPart = substr($text, 0, $m[0][1]);
        }

        // Pada hasil pdftotext -layout, label kolom kiri kadang bergeser baris sehingga menempel
        // di depan kode Program/Kegiatan/Sub Kegiatan (mis. "Jenis Layanan : 5.05.02.2.01.0002 ...").
        $headerPart = (string) preg_replace(
            '/(?im)^[ \t]*(?:SPM|Jenis\s*Layanan|Sumber\s*(?:Pendanaan|Dana)|Lokasi|Keluaran\s*Sub\s*Kegiatan|Waktu\s*Pelaksanaan|Kelompok\s*Sasaran|Alokasi(?:\s*20\d{2})?)[ \t]*:[ \t]*(?=\d{1,2}\.\d{2}\.\d{2}(?:\.\d{1,2}\.\d{2}(?:\.\d{4,5})?)?\b)/',
            '',
            $headerPart
        );

        // Hapus baris tabel indikator/alokasi yang berdiri sendiri atau berada di kolom kanan agar tidak memotong kata sah di judul Sub Kegiatan
        $headerPart = (string) preg_replace(
            '/(?im)(?:^[ \t]*|[ \t]{2,}|\|[ \t]*)(?:\s*:\s*Rp\.?|\bRp\.?\s*\d|\b(?:Indikator\s+dan\s+Tol[ao]k\s+Ukur|Indikator\s+Tol[ao]k\s+Ukur|Sebelum\b.*\bSesudah|Capaian\s+Program|Masukan(?:\s+Dana|\s*:|\s{2,}|\s*$)|Keluaran\s*Sub\s*Kegiatan|Keluaran(?:\s*:|\s{2,}|\s*$)|Hasil(?:\s*:|\s{2,}|\s*$)|Target\s+Kinerja|Dana\s+yang\s+dibutuhkan|Jumlah\s+Anggaran|Rincian\s+Anggaran)\b).*$/',
            '',
            $headerPart
        );

        return (string) preg_replace(
            '/(?m)(?:[ \t]*\|?[ \t]*(?:\s*:\s*Rp\.?|\bRp\.?\s*\d|\b(?:SPM|Jenis\s*Layanan|Sumber\s*(?:Pendanaan|Dana)|Lokasi|Waktu\s*Pelaksanaan|Kelompok\s*Sasaran|Alokasi(?:\s*20\d{2}|\s*:)?)\b(?!\s*:?\s*\d{1,2}\.\d{2}\.\d{2}))).*$/i',
            '',
            $headerPart
        );
    }

    private function extractTahunAnggaran(string $text): string
    {
        if (preg_match('/Tahun\s+Anggaran\s+(20\d{2})/i', $text, $m)) {
            return $m[1];
        }

        if (preg_match('/Alokasi\s+(20\d{2})\s*:\s*Rp\.?\s*[1-9]/i', $text, $m)) {
            return $m[1];
        }

        return date('Y');
    }

    private function extractProgram(string $text): string
    {
        return $this->extractHierarchyEntry($text, 'program');
    }

    private function extractKegiatan(string $text): string
    {
        return $this->extractHierarchyEntry($text, 'kegiatan');
    }

    private function extractSubKegiatan(string $text): string
    {
        $extracted = $this->extractHierarchyEntry($text, 'sub_kegiatan');
        if ($extracted !== '') {
            return $this->deduplicateConsecutiveWords($extracted);
        }

        // Fallback langsung pada seluruh bagian sebelum "Rincian Anggaran Belanja Sub Kegiatan" tanpa strip kolom
        $beforeDetails = $text;
        if (preg_match('/Rincian\s+Anggaran\s+Belanja\s+Sub\s+Kegiatan/i', $text, $m, PREG_OFFSET_CAPTURE)) {
            $beforeDetails = substr($text, 0, $m[0][1]);
        }

        return $this->deduplicateConsecutiveWords($this->extractHierarchyByCode($beforeDetails, 'sub_kegiatan'));
    }

    /**
     * Konfigurasi pola label, kode, dan batas berhenti untuk masing-masing tingkat hierarki SIPD.
     */
    private function hierarchyConfig(string $level): array
    {
        $indicatorStop = 'Indikator\s+dan\s+Tol[ao]k\s+Ukur\b|Indikator\s+Tol[ao]k\s+Ukur\b|Indikator\s*:|Tol[ao]k\s+Ukur\b|Sebelum\b|Sesudah\b|Capaian\s+Program\b|Masukan\s*:|Masukan\s+Dana\b|Keluaran\s*Sub\s*Kegiatan\b|Keluaran\s*:|Hasil\s*:|Target\s+Kinerja\b|Dana\s+yang\s+dibutuhkan\b|Jumlah\s+Anggaran\b|Rincian\s+Anggaran\b';
        $rightColStop = 'SPM\b|Jenis\s*Layanan\b|Sumber\s*(?:Pendanaan|Dana)\b|Lokasi\b|Waktu\s*Pelaksanaan\b|Kelompok\s*Sasaran\b|Alokasi(?:\s*20\d{2}|\s*:)\b';
        $amountStop = '\s*:\s*Rp\.?|\bRp\.?\s*\d';

        return match ($level) {
            'program' => [
                'label' => 'Program',
                'code' => self::PROGRAM_CODE_REGEX,
                'cutAtColon' => true,
                'lineStop' => '(?:' . $amountStop . '|\s*:|Kegiatan\b|Sub\s*Kegiatan\b|' . self::KEGIATAN_CODE_REGEX . '\b|' . self::SUB_KEGIATAN_CODE_REGEX . '\b|Unit\s*Organisasi\b|Sub\s*Unit\b|Urusan\s*Pemerintahan\b|Bidang\s*Urusan\b|' . $rightColStop . '|' . $indicatorStop . ')',
                'inlineStop' => '(?:' . $amountStop . '|\s*:|\b(?:Kegiatan(?:\s*:|\s+' . self::KEGIATAN_CODE_REGEX . ')|Sub\s*Kegiatan\b|' . self::KEGIATAN_CODE_REGEX . '\b|Unit\s*Organisasi\b|Sub\s*Unit\b|' . $rightColStop . '|' . $indicatorStop . '))',
            ],
            'kegiatan' => [
                'label' => '(?<!Sub\s)Kegiatan',
                'code' => self::KEGIATAN_CODE_REGEX,
                'cutAtColon' => false,
                'lineStop' => '(?:' . $amountStop . '|Sub\s*Kegiatan\b|' . self::SUB_KEGIATAN_CODE_REGEX . '\b|' . $rightColStop . '|' . $indicatorStop . ')',
                'inlineStop' => '(?:' . $amountStop . '|\b(?:Sub\s*Kegiatan\b|' . self::SUB_KEGIATAN_CODE_REGEX . '\b|' . $rightColStop . '|' . $indicatorStop . '))',
            ],
            default => [
                'label' => 'Sub\s*Kegiatan',
                'code' => self::SUB_KEGIATAN_CODE_REGEX,
                'cutAtColon' => false,
                'lineStop' => '(?:' . $amountStop . '|' . $rightColStop . '|Keluaran\s*Sub\s*Kegiatan\b|Keterangan\b|PENDAPATAN\s*ASLI\s*DAERAH\b|DANA\s*TRANSFER\b|Semua\s*Kota\/Kab\b|Semua\s*Kota\b|Januari\s*s\.d\b|Formulir\b|Rincian\s*Anggaran\b|Indikator\s+dan\s+Tol[ao]k\s+Ukur\b|' . self::PROGRAM_CODE_REGEX . '\b|5\.\d\.\d{2}\b)',
                'inlineStop' => '(?:' . $amountStop . '|\b(?:' . $rightColStop . '|Keluaran\s*Sub\s*Kegiatan\b|Keterangan\b|PENDAPATAN\s*ASLI\s*DAERAH\b|DANA\s*TRANSFER\b|Semua\s*Kota\/Kab\b|Semua\s*Kota\b|Januari\s*s\.d\b|Formulir\b|Rincian\s*Anggaran\b|Indikator\s+dan\s+Tol[ao]k\s+Ukur\b|\d{1,2}\.\d{2}\.\d{2}|5\.\d\.\d{2})\b)',
            ],
        };
    }

    /**
     * Ekstrak Program/Kegiatan/Sub Kegiatan dari blok header (mendukung format dengan maupun tanpa -layout).
     */
    private function extractHierarchyEntry(string $text, string $level): string
    {
        $leftHeader = $this->stripRightHeaderColumns($text, true);
        $cfg = $this->hierarchyConfig($level);
        $lineGuard = '(?![ \t]*(?:' . $cfg['lineStop'] . '|[:|-]+[ \t]*(?:\n|$)|[ \t]*(?:\n|$)))';
        $titleGroup = '([^\n]+(?:\n' . $lineGuard . '[^\n]*)*)';
        $separator = '(?:[ \t]*[:|-]*[ \t]*|[ \t]*(?:\n[ \t]*(?:[:|-][ \t]*)?)+)';

        // 1. Cari kombinasi label + kode + judul (termasuk jika label, ':', kode, dan judul dipisah baris baru)
        $labelCodePattern = '/(?mi)(?:^|\b)' . $cfg['label']
            . '\b(?:[ \t]*\n[ \t]*|[ \t]*)*:?(?:[ \t]*\n[ \t]*|[ \t]*)*(?<![\d.])(' . $cfg['code']
            . ')(?![.\d])' . $separator . $lineGuard . $titleGroup . '/';

        if (preg_match($labelCodePattern, $leftHeader, $m)) {
            $cleaned = $this->formatExtractedHierarchyTitle($m[1], $m[2], $cfg['inlineStop'], $cfg['cutAtColon']);
            if ($cleaned !== '') {
                return $cleaned;
            }
        }

        // 2. Cari kode segmen + judul secara langsung (mendukung format kolumnar smalot/pdfparser & label bergeser di pdftotext)
        $byCode = $this->extractHierarchyByCode($leftHeader, $level);
        if ($byCode !== '') {
            return $byCode;
        }

        // 3. Fallback: cari label + ':' + judul tanpa kode numerik di header (hindari kode Unit Organisasi 5.01.5.05...)
        $labelOnlyPattern = '/(?mi)(?:^|\|)[ \t]*' . $cfg['label']
            . '\b[ \t]*(?:\n[ \t]*)?:(?:[ \t]*|[ \t]*(?:\n[ \t]*)+)' . $lineGuard . $titleGroup . '/';

        if (preg_match($labelOnlyPattern, $leftHeader, $m)) {
            $cleaned = $this->formatExtractedHierarchyTitle('', $m[1], $cfg['inlineStop'], $cfg['cutAtColon']);
            if ($cleaned !== '' && ! preg_match('/^(?:\d{1,2}\.\d{2}\.\d\.\d{2}|Rp\.?\s*[\d.,]+|[\d.,]+)$/i', $cleaned)) {
                return $cleaned;
            }
        }

        return '';
    }

    /**
     * Ekstrak entri hierarki berdasarkan pola kode atau kode spesifik di dalam teks yang sudah dibersihkan kolom kanannya.
     */
    private function extractHierarchyByCode(string $cleanText, string $level, ?string $specificCode = null): string
    {
        $cfg = $this->hierarchyConfig($level);
        $targetCode = $specificCode !== null ? preg_quote($specificCode, '/') : $cfg['code'];
        $lineGuard = '(?![ \t]*(?:' . $cfg['lineStop'] . '|[:|-]+[ \t]*(?:\n|$)|[ \t]*(?:\n|$)))';
        $titleGroup = '([^\n]+(?:\n' . $lineGuard . '[^\n]*)*)';
        $separator = '(?:[ \t]*[:|-]*[ \t]*|[ \t]*(?:\n[ \t]*(?:[:|-][ \t]*)?)+)';

        $pattern = '/(?<![\d.])(' . $targetCode . ')(?![.\d])' . $separator . $lineGuard . $titleGroup . '/im';

        if (preg_match_all($pattern, $cleanText, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $cleaned = $this->formatExtractedHierarchyTitle($m[1], $m[2], $cfg['inlineStop'], $cfg['cutAtColon']);
                if ($cleaned !== '') {
                    return $cleaned;
                }
            }
        }

        return '';
    }

    /**
     * Fallback 2: bentuk label Sub Kegiatan dari kode 6-segmen dan nama file PDF apabila judul tidak tertangkap dari isi PDF.
     */
    private function buildSubKegiatanFromFileName(string $subCode, string $fileName): string
    {
        $baseName = (string) pathinfo($fileName, PATHINFO_FILENAME);
        $cleanTitle = preg_replace('/^(?:(?:RISNOV|PPE|PE|SEKRE|RKA|DPA|DPPA)_+|[A-Z]{2,10}_+)/', '', trim($baseName));
        $cleanTitle = preg_replace('/^(?:RISNOV|PPE|PE|SEKRE|RKA)_+/i', '', (string) $cleanTitle);
        $cleanTitle = preg_replace('/\s+/', ' ', trim((string) $cleanTitle, " \t\n\r\0\x0B_-:"));

        if ($cleanTitle === '') {
            return '';
        }

        return preg_replace('/\s+/', ' ', trim($subCode . ' ' . $cleanTitle));
    }

    /**
     * Bersihkan potongan judul hasil ekstraksi dan pastikan judul tidak kosong jika disertai kode.
     */
    private function formatExtractedHierarchyTitle(string $code, string $rawTitle, string $inlineStop, bool $cutAtColon = false): string
    {
        $title = trim($rawTitle, " \t\n\r\0\x0B|-:");
        $title = preg_split('/(?:' . $inlineStop . ')/i', $title)[0];
        $title = preg_replace('/\s*:\s*Rp\.?.*$/is', '', (string) $title);
        $title = preg_replace('/\bRp\.?\s*\d[\d.,]*.*$/is', '', (string) $title);
        $title = preg_replace('/(?<![\d.,])(?:Rp\.?\s*)?-?\d{1,3}(?:[.,]\d{3})*[.,]\d{2}(?![\d.,]).*$/is', '', (string) $title);
        if ($cutAtColon) {
            $title = preg_split('/\s*:/', (string) $title)[0];
        }
        $title = preg_replace('/\s+/', ' ', trim((string) $title, " \t\n\r\0\x0B|-:"));

        if ($title === '') {
            return '';
        }

        if ($code === '') {
            return $title;
        }

        return preg_replace('/\s+/', ' ', trim($code . ' ' . $title));
    }

    /**
     * Turunkan kode Program (3-segmen) dan Kegiatan (5-segmen) dari kode Sub Kegiatan (6-segmen)
     * atau cari kode mentah di seluruh teks PDF jika judul header tidak tertangkap.
     */
    private function resolveHierarchyCodes(string $text, string $program, string $kegiatan, string $subKegiatan): array
    {
        $subCode = '';
        if (preg_match('/(?<![\d.])(' . self::SUB_KEGIATAN_CODE_REGEX . ')(?![.\d])/', $subKegiatan, $m)) {
            $subCode = $m[1];
        } elseif (preg_match('/(?<![\d.])(' . self::SUB_KEGIATAN_CODE_REGEX . ')(?![.\d])/', $text, $m)) {
            $subCode = $m[1];
        }

        $kegCode = '';
        if (preg_match('/(?<![\d.])(' . self::KEGIATAN_CODE_REGEX . ')(?![.\d])/', $kegiatan, $m)) {
            $kegCode = $m[1];
        } elseif ($subCode !== '') {
            $parts = explode('.', $subCode);
            if (count($parts) >= 5) {
                $kegCode = implode('.', array_slice($parts, 0, 5));
            }
        } elseif (preg_match('/(?<![\d.])(' . self::KEGIATAN_CODE_REGEX . ')(?![.\d])/', $text, $m)) {
            $kegCode = $m[1];
        }

        $progCode = '';
        if (preg_match('/(?<![\d.])(' . self::PROGRAM_CODE_REGEX . ')(?![.\d])/', $program, $m)) {
            $progCode = $m[1];
        } elseif ($kegCode !== '') {
            $parts = explode('.', $kegCode);
            if (count($parts) >= 3) {
                $progCode = implode('.', array_slice($parts, 0, 3));
            }
        } elseif (preg_match('/(?<![\d.])(' . self::PROGRAM_CODE_REGEX . ')(?![.\d])/', $text, $m)) {
            $progCode = $m[1];
        }

        return [
            'program' => $progCode,
            'kegiatan' => $kegCode,
            'sub_kegiatan' => $subCode,
        ];
    }

    /**
     * Ambil nama Program / Kegiatan / Sub Kegiatan yang cocok dari tabel rkas jika kode sudah terdaftar di DB.
     */
    private function resolveMissingFromDatabase(
        string $program,
        string $kegiatan,
        string $subKegiatan,
        string $programCode,
        string $kegiatanCode,
        string $subKegiatanCode
    ): array {
        try {
            if (! Schema::hasTable('rkas')) {
                return [$program, $kegiatan, $subKegiatan];
            }

            if ($subKegiatan === '' && $subKegiatanCode !== '') {
                $subKegiatan = $this->findRkaHierarchyLabelByCode('sub_kegiatan', $subKegiatanCode);
            }

            if ($kegiatan === '' && $kegiatanCode !== '') {
                $kegiatan = $this->findRkaHierarchyLabelByCode('kegiatan', $kegiatanCode);
            }

            if ($program === '' && $programCode !== '') {
                $program = $this->findRkaHierarchyLabelByCode('program', $programCode);
            }

            if (($program === '' || $kegiatan === '') && $subKegiatanCode !== '') {
                $matchedSubRow = $this->findRkaRowByCode('sub_kegiatan', $subKegiatanCode);
                if ($matchedSubRow) {
                    if ($kegiatan === '' && trim((string) $matchedSubRow->kegiatan) !== '') {
                        $kegiatan = trim((string) $matchedSubRow->kegiatan);
                    }
                    if ($program === '' && trim((string) $matchedSubRow->program) !== '') {
                        $program = trim((string) $matchedSubRow->program);
                    }
                }
            }

            if ($program === '' && $kegiatanCode !== '') {
                $matchedKegRow = $this->findRkaRowByCode('kegiatan', $kegiatanCode);
                if ($matchedKegRow && trim((string) $matchedKegRow->program) !== '') {
                    $program = trim((string) $matchedKegRow->program);
                }
            }
        } catch (\Throwable $e) {
            return [$program, $kegiatan, $subKegiatan];
        }

        return [$program, $kegiatan, $subKegiatan];
    }

    private function findRkaHierarchyLabelByCode(string $column, string $code): string
    {
        $row = $this->findRkaRowByCode($column, $code);

        return $row ? trim((string) $row->{$column}) : '';
    }

    private function findRkaRowByCode(string $column, string $code): ?Rka
    {
        return Rka::query()
            ->where(function ($query) use ($column, $code) {
                $query->where($column, 'like', $code . ' %')
                    ->orWhere($column, 'like', $code . '-%');
            })
            ->where($column, '!=', $code)
            ->orderByDesc('id')
            ->first();
    }

    private function extractSumberDana(string $text): string
    {
        if (preg_match('/(PENDAPATAN ASLI DAERAH \(PAD\)|DANA TRANSFER UMUM[^\n]*|DANA ALOKASI UMUM[^\n]*|DANA ALOKASI KHUSUS[^\n]*)/i', $text, $m)) {
            return preg_replace('/\s+/', ' ', trim($m[1]));
        }

        if (preg_match('/Sumber\s+(?:Pendanaan|Dana)\s*:\s*\n?\s*([A-Z][A-Z0-9\s\(\)\-\/]+?)(?=\n|Lokasi\b|Keluaran\b|Waktu\b|\[\s*[#-]\s*\]|$)/i', $text, $m)) {
            $val = preg_replace('/\s+/', ' ', trim($m[1]));
            if ($val !== '' && stripos($val, 'Lokasi') === false && stripos($val, 'Satuan Kerja') === false) {
                return $val;
            }
        }

        return '';
    }

    private function detectFormatPerubahan(string $text): bool
    {
        return (bool) (
            preg_match('/Rincian\s+Perhitungan\s+Sebelum/i', $text)
            || preg_match('/Bertambah\s*\/\s*\(Berkurang\)/i', $text)
        );
    }

    private function extractAccounts(
        string $text,
        string $tahunAnggaran,
        string $program,
        string $kegiatan,
        string $subKegiatan,
        string $sumberDana,
        bool $isPerubahan
    ): array {
        $detailSection = $text;
        if (preg_match('/Rincian\s+Anggaran\s+Belanja\s+Sub\s+Kegiatan([\s\S]*)$/i', $text, $secMatch)) {
            $detailSection = $secMatch[1];
        }

        preg_match_all('/(?m)^[ \t]*(?<!\d)(\d\.\d\.\d{2}\.\d{2}\.\d{3}\.\d{4,5})(?!\d)/m', $detailSection, $matches, PREG_OFFSET_CAPTURE);

        if (empty($matches[1])) {
            preg_match_all('/(?<!\d)(\d\.\d\.\d{2}\.\d{2}\.\d{3}\.\d{4,5})(?!\d)/', $detailSection, $matches, PREG_OFFSET_CAPTURE);
        }

        if (empty($matches[1])) {
            return [];
        }

        $accounts = [];
        $count = count($matches[1]);

        for ($i = 0; $i < $count; $i++) {
            $kode = trim($matches[1][$i][0]);
            $startOffset = $matches[1][$i][1];
            $endOffset = ($i + 1 < $count)
                ? $matches[1][$i + 1][1]
                : strlen($detailSection);

            $block = substr($detailSection, $startOffset, $endOffset - $startOffset);

            // Hentikan blok pada baris total akhir atau kode induk 2..5 segmen berikutnya
            if (preg_match('/\n[ \t]*(?:Jumlah\s+Anggaran\s+Sub\s+Kegiatan|Tim\s+Anggaran\s+Pemerintah|5\.\d(?:\.\d{2,3}){1,3}(?![.\d])[ \t]+[A-Za-z])/i', $block, $stopMatch, PREG_OFFSET_CAPTURE)) {
                $block = substr($block, 0, $stopMatch[0][1]);
            }

            $afterCode = substr($block, strlen($kode));

            // Ambil header rekening sebelum marker '[#]', '[ # ]', '[-]', '[ - ]', atau 'Sumber Dana:'
            $headerPart = $afterCode;
            if (preg_match('/(?:\[\s*[#-]\s*\]|Sumber\s+(?:Pendanaan|Dana)\s*:)/i', $afterCode, $markerMatch, PREG_OFFSET_CAPTURE)) {
                $headerPart = substr($afterCode, 0, $markerMatch[0][1]);
            }

            $nama = $this->cleanAccountName($headerPart);
            $pagu = $this->extractAccountPagu($headerPart, $isPerubahan);
            $rincianItems = $this->extractSshItems($afterCode, $isPerubahan, $nama);

            if ($pagu <= 0 && ! empty($rincianItems)) {
                $pagu = array_reduce($rincianItems, fn (float $sum, array $item) => $sum + (float) $item['jumlah'], 0.0);
            }

            $accounts[] = [
                'tahun_anggaran' => $tahunAnggaran,
                'program' => $program,
                'kegiatan' => $kegiatan,
                'sub_kegiatan' => $subKegiatan,
                'sumber_dana' => $sumberDana,
                'kode' => $kode,
                'nama' => $nama !== '' ? $nama : 'Belanja Rekening ' . $kode,
                'pagu' => round($pagu, 2),
                'rincian_items' => $rincianItems,
            ];
        }

        return $accounts;
    }

    private function extractAccountPagu(string $headerPart, bool $isPerubahan): float
    {
        preg_match_all('/(?<![\d.,])(-?\d{1,3}(?:[.,]\d{3})*[.,]\d{2})(?![\d.,])/', $headerPart, $numMatches);

        if (empty($numMatches[1])) {
            return 0.0;
        }

        $amounts = array_map(fn (string $raw) => $this->parseIndonesianNumber($raw), $numMatches[1]);

        if ($isPerubahan) {
            // Pada RKA Perubahan: kolom biasanya [Pagu Sebelum, Pagu Sesudah, Selisih Bertambah/(Berkurang)]
            if (count($amounts) >= 2) {
                return max(0.0, $amounts[1]);
            }
        }

        return max(0.0, $amounts[0]);
    }

    private function extractSshItems(string $afterCode, bool $isPerubahan, string $accountName = ''): array
    {
        $unitPattern = 'Orang\s*\/\s*Paket\s*\/\s*Pekerjaan|Orang\s*\/\s*Jam\s*\/\s*Pelajaran|Orang\s*\/\s*Kegiatan|Orang\s*\/\s*Bulan|Orang\s*\/\s*Kali|Orang\s*\/\s*Jam|Tayang\s*\/\s*Spot|Lembar|Meter|Group|Orang|Buah|Paket|Ls|Unit|Kali|Rim|Kotak|Botol|Dus|Set|Hari|Bulan|Tahun|Kegiatan';

        $workText = $this->normalizeCodes($afterCode);

        // Lewati blok header rekening di awal $afterCode sebelum marker [#] / [-] pertama apabila muncul sebelum Spesifikasi pertama
        $firstSpecPos = stripos($workText, 'Spesifikasi');
        if (preg_match('/(?:\[\s*[#-]\s*\]|[#-]\s*\])/i', $workText, $firstMarkerMatch, PREG_OFFSET_CAPTURE)) {
            if ($firstSpecPos === false || $firstMarkerMatch[0][1] < $firstSpecPos) {
                $workText = substr($workText, $firstMarkerMatch[0][1]);
            }
        } elseif ($firstSpecPos !== false) {
            // Tanpa marker [#]/[-], buang baris pertama (nama rekening + pagu) jika berada sebelum Spesifikasi
            $firstNl = strpos($workText, "\n");
            if ($firstNl !== false && $firstNl < $firstSpecPos) {
                $workText = substr($workText, $firstNl + 1);
            }
        }

        // Bersihkan header tabel yang berulang saat pindah halaman PDF dan baris total akhir
        $cleanLines = $this->stripRepeatedTableHeaderLines($workText);

        // State machine line-by-line untuk mengumpulkan setiap item SSH secara utuh
        $rawItems = [];
        $currentKelompok = '';
        $pendingTitleLines = [];
        $currentItem = null;

        $flushCurrentItem = function () use (&$currentItem, &$rawItems): void {
            if ($currentItem !== null) {
                $rawItems[] = $currentItem;
                $currentItem = null;
            }
        };

        foreach ($cleanLines as $line) {
            // 1) Marker kelompok [#] atau #]
            if (preg_match('/^(?:\[\s*#\s*\]|#\s*\])\s*(.+)$/i', $line, $grpMatch)) {
                $flushCurrentItem();
                $pendingTitleLines = [];
                $foundKelompok = $this->cleanKelompokName($grpMatch[1]);
                if ($foundKelompok !== '') {
                    $currentKelompok = $foundKelompok;
                }
                continue;
            }

            // 2) Marker sub-bagian [-] (mis. "[ - ] disediakan untuk ...") atau "Sumber Dana :"
            if (
                preg_match('/^(?:\[\s*-\s*\]|-\s*\])/', $line)
                || preg_match('/^Sumber\s+(?:Pendanaan|Dana)\s*:/i', $line)
            ) {
                $flushCurrentItem();
                $pendingTitleLines = [];
                continue;
            }

            // 3) Baris mengandung "Spesifikasi :" -> awal item SSH baru
            if (preg_match('/^(.*?)\bSpesifikasi\s*:\s*(.*)$/i', $line, $specMatch)) {
                $flushCurrentItem();

                $inlineTitle = trim($specMatch[1], " \t|-:");
                $specRemainder = trim($specMatch[2]);

                $titleParts = [];
                $carriedBodyLines = [];

                foreach ($pendingTitleLines as $pendingLine) {
                    [$leftTitle, $rightData] = $this->splitTitleAndNumericColumns($pendingLine, $unitPattern);
                    if ($leftTitle !== '') {
                        $titleParts[] = $leftTitle;
                    }
                    if ($rightData !== '') {
                        $carriedBodyLines[] = $rightData;
                    }
                }
                $pendingTitleLines = [];

                if ($inlineTitle !== '') {
                    [$leftInline, $rightInline] = $this->splitTitleAndNumericColumns($inlineTitle, $unitPattern);
                    if ($leftInline !== '') {
                        $titleParts[] = $leftInline;
                    }
                    if ($rightInline !== '') {
                        $carriedBodyLines[] = $rightInline;
                    }
                }

                $uraian = preg_replace('/\s+/', ' ', trim(implode(' ', $titleParts), " \t|-:"));

                $specLines = [];
                $hasDataStarted = ! empty($carriedBodyLines);
                if ($specRemainder !== '') {
                    [$leftSpec, $rightSpecData] = $this->splitTitleAndNumericColumns($specRemainder, $unitPattern);
                    if ($leftSpec !== '') {
                        $specLines[] = $leftSpec;
                    }
                    if ($rightSpecData !== '') {
                        $carriedBodyLines[] = $rightSpecData;
                        $hasDataStarted = true;
                    }
                }

                $initialMoneyCount = $this->countMoneyTokens(implode(' ', $carriedBodyLines));

                $currentItem = [
                    'kelompok' => $currentKelompok,
                    'uraian' => $uraian,
                    'spec_lines' => $specLines,
                    'body_lines' => $carriedBodyLines,
                    'has_data_started' => $hasDataStarted,
                    'has_money' => $initialMoneyCount > 0,
                    'money_count' => $initialMoneyCount,
                ];
                continue;
            }

            // 4) Baris di luar item aktif ($currentItem === null)
            if ($currentItem === null) {
                // Lewati baris subtotal angka murni milik [#] / [-]
                if ($this->isPureMoneyOrDashLine($line)) {
                    continue;
                }
                $pendingTitleLines[] = $line;
                if (count($pendingTitleLines) > 2) {
                    array_shift($pendingTitleLines);
                }
                continue;
            }

            // 5) Baris di dalam item aktif ($currentItem !== null)
            if ($this->isSshDataLine($line)) {
                $currentItem['has_data_started'] = true;
                $currentItem['body_lines'][] = $line;
                $addedMoney = $this->countMoneyTokens($line);
                if ($addedMoney > 0) {
                    $currentItem['has_money'] = true;
                    $currentItem['money_count'] += $addedMoney;
                }
                continue;
            }

            // Teks lanjutan spesifikasi multi-baris sebelum kolom angka dimulai
            if (! $currentItem['has_data_started']) {
                [$leftSpec, $rightSpecData] = $this->splitTitleAndNumericColumns($line, $unitPattern);
                if ($leftSpec !== '') {
                    $currentItem['spec_lines'][] = $leftSpec;
                }
                if ($rightSpecData !== '') {
                    $currentItem['has_data_started'] = true;
                    $currentItem['body_lines'][] = $rightSpecData;
                    $addedMoney = $this->countMoneyTokens($rightSpecData);
                    if ($addedMoney > 0) {
                        $currentItem['has_money'] = true;
                        $currentItem['money_count'] += $addedMoney;
                    }
                }
                continue;
            }

            // Jika item aktif sudah memiliki data uang lalu muncul baris teks non-data, berarti judul item SSH berikutnya
            if ($currentItem['has_money']) {
                $flushCurrentItem();
                $pendingTitleLines = [$line];
                continue;
            }

            // Fallback sebelum angka muncul namun has_data_started sudah true (mis. lanjutan teks di kolom kiri pdftotext)
            $currentItem['spec_lines'][] = $line;
        }

        $flushCurrentItem();

        // Parse nilai koefisien, satuan, harga_satuan, dan jumlah dari setiap raw item
        $items = [];
        foreach ($rawItems as $rawItem) {
            $parsed = $this->parseCollectedSshItem($rawItem, $isPerubahan, $unitPattern, $accountName);
            if ($parsed !== null) {
                $items[] = $parsed;
            }
        }

        return $items;
    }

    /**
     * Hapus baris header tabel SIPD yang berulang pada pergantian halaman PDF.
     */
    private function stripRepeatedTableHeaderLines(string $text): array
    {
        $rawLines = explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
        $result = [];

        foreach ($rawLines as $rawLine) {
            $line = preg_replace('/[ \t]+/', ' ', trim($rawLine));
            if ($line === '') {
                continue;
            }

            // Hentikan bila mencapai total akhir sub kegiatan
            if (preg_match('/^(?:Jumlah\s+Anggaran\s+Sub\s+Kegiatan|Tim\s+Anggaran\s+Pemerintah)/i', $line)) {
                break;
            }

            $isTableHeader = (bool) (
                preg_match('/^Rincian\s+Anggaran\s+Belanja\s+(?:Sub\s+)?Kegiatan$/i', $line)
                || preg_match('/^Satuan\s+Kerja\s+Perangkat\s+Daerah$/i', $line)
                || preg_match('/^Kode\s+Rekening\s+Uraian\b/i', $line)
                || preg_match('/^Rincian\s+Perhitungan(?:\s+Sebelum|\s+Sesudah)?\b/i', $line)
                || preg_match('/^Bertambah\s*\/(?:\s*\(Berkurang\))?$/i', $line)
                || preg_match('/^\(Berkurang\)$/i', $line)
                || preg_match('/^(?:\(Rp\)\s*)?Koefisien\s*Satuan\b/i', $line)
                || preg_match('/^PPN\s*Jumlah\s*\(Rp\)/i', $line)
                || preg_match('/^(?:Harga|\(Rp\)|Jumlah\s*\(Rp\)|Koefisien|Satuan|PPN|Uraian)$/i', $line)
            );

            if ($isTableHeader) {
                continue;
            }

            $result[] = $line;
        }

        return $result;
    }

    private function isPureMoneyOrDashLine(string $line): bool
    {
        $stripped = preg_replace('/(?<![\d.,])(?:Rp\.?\s*)?-?\d{1,3}(?:\.\d{3})*,\d{2}(?![\d.,])/i', '', $line);
        $stripped = preg_replace('/[\s\-|%]+/', '', (string) $stripped);

        return $stripped === '';
    }

    private function isSshDataLine(string $line): bool
    {
        // 1) Baris yang diawali angka (koefisien / nominal), tanda minus/dash, atau '/' (lanjutan satuan pecah baris)
        if (preg_match('/^(?:\d|-|\/)/', $line)) {
            return true;
        }

        // 2) Baris yang hanya berisi kata satuan pecah baris, atau diawali satuan lalu diikuti nominal uang
        // (mis. "Orang / Kali 16.000,00 - 16.000.000,00", "Orang / Kegiatan 700.000,00 - 7.000.000,00", "Lembar 2.600,00 - 5.200.000,00")
        $unitWord = '(?:Orang|Paket|Pekerjaan|Jam|Pelajaran|Kegiatan|Bulan|Kali|Tayang|Spot|Lembar|Meter|Group|Buah|Ls|Unit|Rim|Kotak|Botol|Dus|Set|Hari|Tahun)';
        if (preg_match('/^(?:\/?\s*' . $unitWord . '\s*(?:\/\s*)?)+(?:\s*(?:Rp\.?\s*)?-?\d{1,3}(?:\.\d{3})*,\d{2}.*)?$/i', $line)) {
            return true;
        }

        return false;
    }

    private function countMoneyTokens(string $text): int
    {
        if (trim($text) === '') {
            return 0;
        }

        return (int) preg_match_all('/(?<![\d.,])-?\d{1,3}(?:\.\d{3})*,\d{2}(?![\d.,])/', $text);
    }

    /**
     * Pisahkan bagian teks kiri (judul/spesifikasi) dari kolom kanan angka/koefisien jika berada pada 1 baris (mis. pdftotext -layout).
     *
     * @return array{0: string, 1: string}
     */
    private function splitTitleAndNumericColumns(string $line, string $unitPattern): array
    {
        $trimmed = trim($line);
        if ($trimmed === '') {
            return ['', ''];
        }

        $splitPos = null;

        // Cek kemunculan pasangan koefisien + satuan di dalam baris (didahului spasi/pipe, bukan di awal kata biasa)
        if (preg_match('/(?:^|[\s|])(\d+(?:[.,]\d+)?\s+(?:' . $unitPattern . ')\b)/i', $trimmed, $m, PREG_OFFSET_CAPTURE)) {
            $pos = $m[1][1];
            if ($pos === 0 || preg_match('/(?<![\d.,])-?\d{1,3}(?:\.\d{3})*,\d{2}(?![\d.,])/', substr($trimmed, $pos))) {
                $splitPos = $pos;
            }
        }

        // Cek kemunculan nominal uang pertama pada baris
        if (preg_match('/(?<![\d.,])(?:Rp\.?\s*)?-?\d{1,3}(?:\.\d{3})*,\d{2}(?![\d.,])/i', $trimmed, $mMoney, PREG_OFFSET_CAPTURE)) {
            $moneyPos = $mMoney[0][1];
            if ($splitPos === null || $moneyPos < $splitPos) {
                $splitPos = $moneyPos;
            }
        }

        if ($splitPos === null) {
            return [trim($trimmed, " \t|"), ''];
        }

        $left = trim(substr($trimmed, 0, $splitPos), " \t|-");
        $right = trim(substr($trimmed, $splitPos), " \t|");

        return [$left, $right];
    }

    private function parseCollectedSshItem(array $rawItem, bool $isPerubahan, string $unitPattern, string $accountName): ?array
    {
        $kelompok = trim((string) ($rawItem['kelompok'] ?? ''));

        $spesifikasi = preg_replace('/\s+/', ' ', trim(implode(' ', $rawItem['spec_lines'] ?? [])));
        $spesifikasi = preg_replace('/(?<![\d.,])(?:Rp\.?\s*)?-?\d{1,3}(?:\.\d{3})*,\d{2}(?![\d.,]).*$/', '', (string) $spesifikasi);
        $spesifikasi = preg_replace('/\s+/', ' ', trim((string) $spesifikasi, " \t|"));

        $uraian = preg_replace('/\bSpesifikasi\s*:.*$/i', '', (string) ($rawItem['uraian'] ?? ''));
        $uraian = preg_replace('/(?<![\d.,])(?:Rp\.?\s*)?-?\d{1,3}(?:\.\d{3})*,\d{2}(?![\d.,]).*$/', '', (string) $uraian);
        $uraian = preg_replace('/\s+/', ' ', trim((string) $uraian, " \t|-:"));

        if ($uraian === '') {
            if ($spesifikasi !== '' && $spesifikasi !== '-') {
                $uraian = $spesifikasi;
            } elseif (trim($accountName) !== '') {
                $uraian = trim($accountName);
            }
        }

        // Normalisasi baris-baris angka & satuan pada body item
        $bodyText = implode("\n", $rawItem['body_lines'] ?? []);
        for ($n = 0; $n < 3; $n++) {
            $bodyText = (string) preg_replace('/\s*\/\s*\n\s*/', ' / ', $bodyText);
            $bodyText = (string) preg_replace('/\n\s*\/\s*/', ' / ', $bodyText);
        }
        $bodyText = (string) preg_replace('/([x×])\s*\n\s*(\d+)/iu', '$1 $2', $bodyText);
        $bodyText = (string) preg_replace('/(\d+(?:[.,]\d+)?)\s*\n\s*(?=' . $unitPattern . '\b)/i', '$1 ', $bodyText);
        $bodyText = (string) preg_replace('/\s+/', ' ', trim($bodyText));

        // Ekstrak seluruh nilai uang dari body item ini saja
        preg_match_all('/(?<![\d.,])(-?\d{1,3}(?:\.\d{3})*,\d{2})(?![\d.,])/', $bodyText, $moneyMatches);
        $v = array_map(fn (string $raw) => $this->parseIndonesianNumber($raw), $moneyMatches[1] ?? []);

        // Ekstrak seluruh pasangan koefisien + satuan
        $koefFactorPattern = '/(?<![\d.,])(\d+(?:[.,]\d+)?)\s+(' . $unitPattern . ')\b/i';
        $koefExprPattern = '/(?<![\d.,])(\d+(?:[.,]\d+)?)\s+(' . $unitPattern . ')(?:\s*[x×]\s*(\d+(?:[.,]\d+)?)\s+(?:' . $unitPattern . '))*\b/i';

        $hasKoefMatch = false;
        $koefisien = 1.0;
        $satuan = 'unit';

        if (preg_match_all($koefExprPattern, $bodyText, $koefMatches, PREG_SET_ORDER)) {
            $hasKoefMatch = true;
            $chosen = $isPerubahan ? end($koefMatches) : $koefMatches[0];
            $exprText = $chosen[0];

            if (preg_match_all($koefFactorPattern, $exprText, $factors, PREG_SET_ORDER)) {
                $product = 1.0;
                $unitsFound = [];
                foreach ($factors as $fac) {
                    $product *= $this->parseIndonesianNumber($fac[1]);
                    $unitsFound[] = $this->normalizeUnitLabel($fac[2]);
                }
                $koefisien = round($product, 4);
                if (count($unitsFound) >= 2 && strcasecmp($unitsFound[0], 'Orang') === 0) {
                    $satuan = 'Orang/' . $unitsFound[1];
                } else {
                    $satuan = $unitsFound[0];
                }
            } else {
                $koefisien = $this->parseIndonesianNumber($chosen[1]);
                $satuan = $this->normalizeUnitLabel($chosen[2]);
            }
        } elseif (preg_match('/\b(' . $unitPattern . ')\b/i', $bodyText, $unitOnlyMatch)) {
            $satuan = $this->normalizeUnitLabel($unitOnlyMatch[1]);
        }

        // Penentuan (hargaSatuan, jumlah) anti-tertukar dengan kolom Selisih
        $hargaSatuan = 0.0;
        $jumlah = 0.0;
        $cnt = count($v);

        if ($isPerubahan) {
            if ($cnt >= 5) {
                // Urutan standar 5 kolom: [0: HargaSeb, 1: JumlahSeb, 2: HargaSes, 3: JumlahSes, 4: Selisih]
                $cand = array_slice($v, 0, 5);
                if ($cnt > 5) {
                    $tail5 = array_slice($v, -5);
                    $headMatches = abs(($cand[3] - $cand[1]) - $cand[4]) <= 2.0;
                    $tailMatches = abs(($tail5[3] - $tail5[1]) - $tail5[4]) <= 2.0;
                    if (! $headMatches && $tailMatches) {
                        $cand = $tail5;
                    }
                }
                $hargaSatuan = max(0.0, $cand[2]);
                $jumlah = max(0.0, $cand[3]);
            } elseif ($cnt === 4) {
                // Cek apakah Jumlah Sebelum terlewat sehingga pola menjadi [0: HargaSeb, 1: HargaSes, 2: JumlahSes, 3: Selisih]
                $matchesMiddle = $koefisien > 0
                    && $v[1] > 0
                    && $v[2] >= 0
                    && abs(($v[1] * $koefisien) - $v[2]) <= max(2.0, $v[2] * 0.001);
                $matchesTail = $koefisien > 0
                    && $v[2] > 0
                    && $v[3] >= 0
                    && abs(($v[2] * $koefisien) - $v[3]) <= max(2.0, $v[3] * 0.001);

                if ($matchesMiddle && ! $matchesTail) {
                    $hargaSatuan = max(0.0, $v[1]);
                    $jumlah = max(0.0, $v[2]);
                } else {
                    $hargaSatuan = max(0.0, $v[2]);
                    $jumlah = max(0.0, $v[3]);
                }
            } elseif ($cnt === 3) {
                if ($v[0] == 0.0 && $v[1] > 0 && $v[2] > 0) {
                    $hargaSatuan = max(0.0, $v[1]);
                    $jumlah = max(0.0, $v[2]);
                } elseif ($koefisien > 0 && $v[0] > 0 && abs(($v[0] * $koefisien) - $v[1]) <= max(2.0, $v[1] * 0.001)) {
                    $hargaSatuan = max(0.0, $v[0]);
                    $jumlah = max(0.0, $v[1]);
                } else {
                    $hargaSatuan = max(0.0, $v[0]);
                    $jumlah = max(0.0, $v[1]);
                }
            } elseif ($cnt === 2) {
                $hargaSatuan = max(0.0, $v[0]);
                $jumlah = max(0.0, $v[1]);
            } elseif ($cnt === 1) {
                $jumlah = max(0.0, $v[0]);
                $hargaSatuan = $koefisien > 0 ? round($jumlah / $koefisien, 2) : 0.0;
            }
        } else {
            // RKA Murni: standar 2 kolom [0: Harga, 1: Jumlah]
            if ($cnt >= 2) {
                $hargaSatuan = max(0.0, $v[0]);
                $jumlah = max(0.0, $v[1]);
            } elseif ($cnt === 1) {
                $jumlah = max(0.0, $v[0]);
                $hargaSatuan = $koefisien > 0 ? round($jumlah / $koefisien, 2) : 0.0;
            }
        }

        // Tangani item yang dihapus / berjumlah 0 pada kolom Sesudah (RKA Perubahan)
        $isZeroItem = ($hasKoefMatch && $koefisien <= 0.0)
            || ($isPerubahan && $cnt >= 4 && $jumlah <= 0.0)
            || (! $isPerubahan && $cnt >= 2 && $jumlah <= 0.0);

        if ($isZeroItem) {
            $koefisien = 0;
            $jumlah = 0.0;
        } elseif ($koefisien > 0.0) {
            if ($hargaSatuan == 0.0 && $jumlah > 0.0) {
                $hargaSatuan = round($jumlah / $koefisien, 2);
            } elseif ($jumlah == 0.0 && $hargaSatuan > 0.0) {
                $jumlah = round($hargaSatuan * $koefisien, 2);
            } elseif ($hargaSatuan > 0.0 && $jumlah > 0.0) {
                $tolerance = max(2.0, $jumlah * 0.001);
                if (abs(($hargaSatuan * $koefisien) - $jumlah) > $tolerance) {
                    $matchesPpn = abs(($hargaSatuan * $koefisien * 1.11) - $jumlah) <= max(2.0, $jumlah * 0.01)
                        || abs(($hargaSatuan * $koefisien * 1.10) - $jumlah) <= max(2.0, $jumlah * 0.01)
                        || abs(($hargaSatuan * $koefisien * 1.12) - $jumlah) <= max(2.0, $jumlah * 0.01);

                    if (! $matchesPpn) {
                        $ratio = $jumlah / $hargaSatuan;
                        if ($jumlah >= $hargaSatuan && $ratio >= 1 && abs($ratio - round($ratio)) < 0.001) {
                            $koefisien = round($ratio);
                        } else {
                            $hargaSatuan = round($jumlah / $koefisien, 2);
                        }
                    }
                }
            }
        }

        if ($uraian === '' || (! $isZeroItem && $jumlah <= 0 && $hargaSatuan <= 0)) {
            return null;
        }

        return [
            'kelompok' => $kelompok,
            'uraian' => $uraian,
            'spesifikasi' => $spesifikasi,
            'koefisien' => $isZeroItem ? 0 : (fmod((float) $koefisien, 1.0) === 0.0 ? (int) $koefisien : round((float) $koefisien, 4)),
            'satuan' => $satuan,
            'harga_satuan' => round($hargaSatuan, 2),
            'jumlah' => $isZeroItem ? 0.0 : round($jumlah, 2),
            'is_zero' => $isZeroItem,
        ];
    }

    private function normalizeUnitLabel(string $rawUnit): string
    {
        $clean = preg_replace('/\s+/', ' ', trim($rawUnit));
        $clean = preg_replace('/\s*\/\s*/', '/', (string) $clean);

        return trim((string) $clean, " \t/");
    }

    private function cleanKelompokName(string $raw): string
    {
        $clean = preg_split('/(?:\[\s*[#-]\s*\]|Sumber\s+(?:Pendanaan|Dana)\s*:)/i', $raw)[0];
        $clean = preg_replace('/(?<![\d.,])(?:Rp\.?\s*)?-?\d{1,3}(?:[.,]\d{3})*[.,]\d{2}(?![\d.,])/', ' ', (string) $clean);
        $clean = preg_replace('/\b(?:Sumber\s+(?:Pendanaan|Dana)|PENDAPATAN\s+ASLI\s+DAERAH|DANA\s+TRANSFER|DAU|DAK|PAD)\b.*$/i', '', (string) $clean);
        $clean = preg_replace('/\(\s*\)/', ' ', (string) $clean);

        return preg_replace('/\s+/', ' ', trim((string) $clean, " \t\n\r\0\x0B|-:"));
    }

    private function parseIndonesianNumber(string $raw): float
    {
        $clean = trim($raw);
        $isNegative = str_starts_with($clean, '-') || (str_starts_with($clean, '(') && str_ends_with($clean, ')'));
        $clean = trim($clean, '()- ');

        if (preg_match('/[.,](\d{1,2})$/', $clean, $decMatch)) {
            $decLen = strlen($decMatch[1]);
            $integerPart = preg_replace('/\D/', '', substr($clean, 0, -($decLen + 1)));
            $value = (float) ($integerPart . '.' . $decMatch[1]);
        } else {
            $value = (float) preg_replace('/\D/', '', $clean);
        }

        return $isNegative ? -$value : $value;
    }
}
