<?php

namespace App\Services;

use App\Models\Rka;
use Illuminate\Support\Facades\DB;
use Smalot\PdfParser\Parser;
use Symfony\Component\Process\Process;

class SipdRkaPdfParser
{
    public function parseFile(string $filePath, ?string $originalName = null): array
    {
        $fileName = $originalName ?: basename($filePath);
        $warnings = [];

        $rawText = $this->extractTextWithPhpParser($filePath);
        $normalizedText = $this->normalizeCodes($rawText);

        // Fallback ke pdftotext apabila PHP parser gagal mengekstrak teks atau tidak menemukan rekening 6-segmen
        if (trim($normalizedText) === '' || ! $this->hasSixSegmentAccount($normalizedText)) {
            $fallbackText = $this->extractTextWithPdfToText($filePath);
            $fallbackNormalized = $this->normalizeCodes($fallbackText);

            if ($fallbackNormalized !== '' && (trim($normalizedText) === '' || $this->hasSixSegmentAccount($fallbackNormalized))) {
                $rawText = $fallbackText;
                $normalizedText = $fallbackNormalized;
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
            $warnings[] = 'Nama Program tidak terdeteksi otomatis; periksa atau lengkapi setelah impor.';
        }

        if ($subKegiatan === '') {
            $warnings[] = 'Nama Sub Kegiatan tidak terdeteksi otomatis; periksa atau lengkapi setelah impor.';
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
                $subKegiatan = preg_replace('/\s+/', ' ', trim((string) ($rec['sub_kegiatan'] ?? '')));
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
                        'sisa' => $newSisa,
                    ]);

                    $updated++;
                } else {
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
        $clean = preg_replace('/(?:Rp\.?\s*)?-?\d{1,3}(?:[.,]\d{3})+(?:[.,]\d{2})\b/', ' ', $clean);
        $clean = preg_replace(
            '/\b(?:Rincian\s+Perhitungan|Sebelum|Sesudah|Koefisien|Satuan|Harga\s*\(Rp\)|PPN|Jumlah\s*\(Rp\)|Bertambah\s*\/|\(Berkurang\)|Kode\s+Rekening|Uraian)\b/i',
            ' ',
            $clean
        );

        return preg_replace('/\s+/', ' ', trim($clean, " \t\n\r\0\x0B|-:"));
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
            $text = preg_replace('/(\d)\s*\.\s*(\d)/', '$1.$2', $text);
        }

        return $text;
    }

    private function hasSixSegmentAccount(string $text): bool
    {
        return (bool) preg_match('/\b\d\.\d\.\d{2}\.\d{2}\.\d{3}\.\d{4,5}\b/', $text);
    }

    /**
     * Pangkas kolom kanan pada blok header SIPD (SPM, Jenis Layanan, Sumber Pendanaan, Lokasi, dll.)
     * agar tidak menempel pada baris Program, Kegiatan, maupun Sub Kegiatan.
     */
    private function stripRightHeaderColumns(string $text): string
    {
        $headerPart = $text;
        if (preg_match('/Rincian\s+Anggaran\s+Belanja\s+Sub\s+Kegiatan/i', $text, $m, PREG_OFFSET_CAPTURE)) {
            $headerPart = substr($text, 0, $m[0][1]);
        }

        return preg_replace(
            '/(?m)[ \t]*\|?[ \t]*\b(?:SPM|Jenis\s*Layanan|Sumber\s*(?:Pendanaan|Dana)|Lokasi|Waktu\s*Pelaksanaan|Kelompok\s*Sasaran|Alokasi\s*20\d{2})\b.*$/i',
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
        $leftHeader = $this->stripRightHeaderColumns($text);
        $stopPattern = '(?:Kegiatan\b|\d\.\d{2}\.\d{2}\.\d\.\d{2}\b|Sub\s*Kegiatan\b|Unit\s*Organisasi\b|Sub\s*Unit\b|SPM\b|Jenis\s*Layanan\b|Sumber\s*(?:Pendanaan|Dana)\b|Lokasi\b|Waktu\s*Pelaksanaan\b|Kelompok\s*Sasaran\b|Alokasi\b)';

        if (preg_match(
            '/\b(\d\.\d{2}\.\d{2})\s+(PROGRAM\b[^\n]*(?:\n(?!\s*' . $stopPattern . ')[^\n]*)*)/i',
            $leftHeader,
            $m
        )) {
            $title = preg_split('/\b' . $stopPattern . '/i', $m[2])[0];

            return preg_replace('/\s+/', ' ', trim($m[1] . ' ' . $title, " \t\n\r\0\x0B|-:"));
        }

        return '';
    }

    private function extractKegiatan(string $text): string
    {
        $leftHeader = $this->stripRightHeaderColumns($text);
        $stopPattern = '(?:Sub\s*Kegiatan\b|\d\.\d{2}\.\d{2}\.\d\.\d{2}\.\d{4,5}\b|SPM\b|Jenis\s*Layanan\b|Sumber\s*(?:Pendanaan|Dana)\b|Lokasi\b|Waktu\s*Pelaksanaan\b|Kelompok\s*Sasaran\b|Alokasi\b)';

        if (preg_match(
            '/\b(\d\.\d{2}\.\d{2}\.\d\.\d{2})\s+([^\n]+(?:\n(?!\s*' . $stopPattern . ')[^\n]+)*)/i',
            $leftHeader,
            $m
        )) {
            $title = preg_split('/\b' . $stopPattern . '/i', $m[2])[0];

            return preg_replace('/\s+/', ' ', trim($m[1] . ' ' . $title, " \t\n\r\0\x0B|-:"));
        }

        return '';
    }

    private function extractSubKegiatan(string $text): string
    {
        $leftHeader = $this->stripRightHeaderColumns($text);
        $stopPattern = '(?:SPM\b|Jenis\s*Layanan\b|Sumber\s*(?:Pendanaan|Dana)\b|Lokasi\b|Keluaran\s*Sub\s*Kegiatan\b|Keluaran\b|Waktu\s*Pelaksanaan\b|Keterangan\b|Kelompok\s*Sasaran\b|Alokasi\s*20\d{2}\b|Rincian\s*Anggaran\b|PENDAPATAN\s*ASLI\b|DANA\s*TRANSFER\b|Semua\s*Kota\b|Januari\s*s\.d\b|Indikator\b|Formulir\b|\d\.\d{2}\.\d{2}\b)';

        if (preg_match(
            '/\b(\d\.\d{2}\.\d{2}\.\d\.\d{2}\.\d{4,5})\s+([^\n]+(?:\n(?!\s*' . $stopPattern . ')[^\n]+)*)/i',
            $leftHeader,
            $m
        )) {
            $title = preg_split('/\b' . $stopPattern . '/i', $m[2])[0];

            return preg_replace('/\s+/', ' ', trim($m[1] . ' ' . $title, " \t\n\r\0\x0B|-:"));
        }

        return '';
    }

    private function extractSumberDana(string $text): string
    {
        if (preg_match('/Sumber\s+(?:Pendanaan|Dana)\s*:?\s*\n?\s*([A-Z][A-Z0-9\s\(\)\-\/]+?)(?=\n|Lokasi\b|Keluaran\b|Waktu\b|\[\s*[#-]\s*\]|$)/i', $text, $m)) {
            $val = preg_replace('/\s+/', ' ', trim($m[1]));
            if ($val !== '' && stripos($val, 'Lokasi') === false) {
                return $val;
            }
        }

        if (preg_match('/(PENDAPATAN ASLI DAERAH \(PAD\)|DANA TRANSFER UMUM[^\n]*|DANA ALOKASI UMUM[^\n]*|DANA ALOKASI KHUSUS[^\n]*)/i', $text, $m)) {
            return preg_replace('/\s+/', ' ', trim($m[1]));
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

        preg_match_all('/(?m)^[ \t]*(\d\.\d\.\d{2}\.\d{2}\.\d{3}\.\d{4,5})\b/m', $detailSection, $matches, PREG_OFFSET_CAPTURE);

        if (empty($matches[1])) {
            preg_match_all('/\b(\d\.\d\.\d{2}\.\d{2}\.\d{3}\.\d{4,5})\b/', $detailSection, $matches, PREG_OFFSET_CAPTURE);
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

            // Hentikan blok pada baris total akhir atau kode induk 4/5 segmen berikutnya
            if (preg_match('/\n[ \t]*(?:Jumlah\s+Anggaran\s+Sub\s+Kegiatan|Tim\s+Anggaran\s+Pemerintah|5\.\d(?:\.\d{2}){1,3}[ \t]+[A-Z])/i', $block, $stopMatch, PREG_OFFSET_CAPTURE)) {
                $block = substr($block, 0, $stopMatch[0][1]);
            }

            $afterCode = substr($block, strlen($kode));

            // Ambil header rekening sebelum marker '[#]', '[ # ]', '[-]', '[ - ]', atau 'Sumber Dana:'
            $headerPart = $afterCode;
            if (preg_match('/(?:\[\s*#\s*\]|\[\s*-\s*\]|Sumber\s+(?:Pendanaan|Dana)\s*:)/i', $afterCode, $markerMatch, PREG_OFFSET_CAPTURE)) {
                $headerPart = substr($afterCode, 0, $markerMatch[0][1]);
            }

            $nama = $this->cleanAccountName($headerPart);
            $pagu = $this->extractAccountPagu($headerPart, $isPerubahan);
            $rincianItems = $this->extractSshItems($afterCode, $isPerubahan);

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
        preg_match_all('/(-?\d{1,3}(?:[.,]\d{3})+[.,]\d{2})\b/', $headerPart, $numMatches);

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

    private function extractSshItems(string $afterCode, bool $isPerubahan): array
    {
        $items = [];
        $chunks = preg_split('/\n(?=[ \t]*[^\n]*?\bSpesifikasi\s*:)/i', $afterCode);

        foreach ($chunks as $chunk) {
            if (! preg_match('/Spesifikasi\s*:/i', $chunk)) {
                continue;
            }

            $lines = array_values(array_filter(array_map('trim', explode("\n", $chunk)), fn ($l) => $l !== ''));
            if (empty($lines)) {
                continue;
            }

            $uraianRaw = preg_replace('/(?:Rp\.?\s*)?-?\d{1,3}(?:[.,]\d{3})+(?:[.,]\d{2}).*$/', '', $lines[0]);
            $uraian = preg_replace('/\s+/', ' ', trim($uraianRaw, " \t|-:"));

            $spesifikasi = '';
            if (preg_match('/Spesifikasi\s*:\s*([^\n|]+)/i', $chunk, $specMatch)) {
                $spesifikasi = preg_replace('/(?:Rp\.?\s*)?-?\d{1,3}(?:[.,]\d{3})+(?:[.,]\d{2}).*$/', '', $specMatch[1]);
                $spesifikasi = preg_replace('/\s+/', ' ', trim($spesifikasi));
            }

            $koefisien = 1.0;
            $satuan = 'unit';
            if (preg_match_all('/(\d+(?:[.,]\d+)?)\s+(Orang\s*\/\s*Kali|Orang\s*\/\s*Jam|Orang\s*\/\s*Bulan|Orang\s*\/\s*Kegiatan|Lembar|Buah|Paket|Ls|Unit|Kali|Rim|Kotak|Botol|Dus|Set|Hari|Bulan|Tahun|Kegiatan)/i', $chunk, $koefMatches, PREG_SET_ORDER)) {
                $chosen = $isPerubahan ? end($koefMatches) : $koefMatches[0];
                $koefisien = $this->parseIndonesianNumber($chosen[1]);
                $satuan = preg_replace('/\s+/', ' ', trim($chosen[2]));
            }

            preg_match_all('/(-?\d{1,3}(?:[.,]\d{3})+[.,]\d{2})\b/', $chunk, $moneyMatches);
            $moneyValues = array_map(fn (string $v) => $this->parseIndonesianNumber($v), $moneyMatches[1] ?? []);

            $hargaSatuan = 0.0;
            $jumlah = 0.0;

            if ($isPerubahan && count($moneyValues) >= 4) {
                $hargaSatuan = max(0.0, $moneyValues[2]);
                $jumlah = max(0.0, $moneyValues[3]);
            } elseif (count($moneyValues) >= 2) {
                $hargaSatuan = max(0.0, $moneyValues[0]);
                $jumlah = max(0.0, $moneyValues[1]);
            } elseif (count($moneyValues) === 1) {
                $jumlah = max(0.0, $moneyValues[0]);
                $hargaSatuan = $koefisien > 0 ? round($jumlah / $koefisien, 2) : $jumlah;
            }

            if ($uraian !== '' && ($jumlah > 0 || $hargaSatuan > 0)) {
                $items[] = [
                    'uraian' => $uraian,
                    'spesifikasi' => $spesifikasi,
                    'koefisien' => $koefisien > 0 ? $koefisien : 1,
                    'satuan' => $satuan,
                    'harga_satuan' => round($hargaSatuan, 2),
                    'jumlah' => round($jumlah, 2),
                ];
            }
        }

        return $items;
    }

    private function parseIndonesianNumber(string $raw): float
    {
        $clean = trim($raw);
        $isNegative = str_starts_with($clean, '-') || (str_starts_with($clean, '(') && str_ends_with($clean, ')'));
        $clean = trim($clean, '()- ');

        if (preg_match('/[.,](\d{2})$/', $clean, $decMatch)) {
            $decimalPart = $decMatch[1];
            $integerPart = preg_replace('/\D/', '', substr($clean, 0, -3));
            $value = (float) ($integerPart . '.' . $decimalPart);
        } else {
            $value = (float) preg_replace('/\D/', '', $clean);
        }

        return $isNegative ? -$value : $value;
    }
}