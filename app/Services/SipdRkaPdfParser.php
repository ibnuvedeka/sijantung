<?php

namespace App\Services;

use App\Models\Rka;
use Illuminate\Support\Facades\DB;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;

class SipdRkaPdfParser
{
    private Parser $parser;

    /**
     * Regex for leaf 6-segment SIPD Rekening Belanja codes (e.g., 5.1.02.01.001.00052).
     */
    private const LEAF_CODE_REGEX = '/\b(\d+\.\d+\.\d{2}\.\d{2}\.\d{3}\.\d{5})\b/';

    /**
     * Regex for parent summary codes (e.g., 5 BELANJA, 5.1, 5.1.02, 5.1.02.01, 5.1.02.01.001).
     */
    private const PARENT_CODE_REGEX = '/^\s*(?:5\s+BELANJA\b|5(?:\.\d{1,3}){1,4}\s+[A-Za-z])/u';

    public function __construct(?Parser $parser = null)
    {
        if ($parser) {
            $this->parser = $parser;
        } else {
            $config = new Config();
            $config->setHorizontalOffset("\t");
            $config->setRetainImageContent(false);
            $this->parser = new Parser([], $config);
        }
    }

    /**
     * Parse an uploaded SIPD RKA-BELANJA SKPD PDF into structured preview data.
     */
    public function parseFile(string $filePath, ?string $originalFilename = null): array
    {
        $filename = $originalFilename ?: basename($filePath);
        $pdf = $this->parser->parseFile($filePath);
        $pages = $pdf->getPages();

        $allLines = [];
        $pageTexts = [];

        foreach ($pages as $page) {
            $text = $page->getText();
            $pageTexts[] = $text;
            $split = preg_split('/\r\n|\r|\n/', $text) ?: [];
            foreach ($split as $line) {
                $trimmed = trim($line, " \r\n\0\x0B");
                if ($trimmed !== '') {
                    $allLines[] = $trimmed;
                }
            }
        }

        $fullText = implode("\n", $pageTexts);
        $meta = $this->extractMetadata($allLines, $fullText, $filename);
        $hasSebelumSesudah = $this->detectSebelumSesudah($fullText);

        $accounts = $this->extractAccountsAndItems($allLines, $meta, $hasSebelumSesudah);

        $warnings = [];
        if ($meta['program'] === '') {
            $warnings[] = 'Metadata Program tidak terdeteksi otomatis, silakan periksa kembali.';
        }
        if ($meta['sub_kegiatan'] === '') {
            $warnings[] = 'Metadata Sub Kegiatan tidak terdeteksi otomatis.';
        }
        if (empty($accounts)) {
            $warnings[] = 'Tidak ditemukan kode rekening 6-segmen (mis. 5.1.02.01.001.00052) dalam PDF ini.';
        }

        $totalPagu = array_reduce($accounts, fn (float $sum, array $acc) => $sum + (float) $acc['pagu'], 0.0);

        return [
            'file_name' => $filename,
            'tahun_anggaran' => $meta['tahun_anggaran'],
            'program' => $meta['program'],
            'kegiatan' => $meta['kegiatan'],
            'sub_kegiatan' => $meta['sub_kegiatan'],
            'sumber_dana' => $meta['sumber_dana'],
            'format_perubahan' => $hasSebelumSesudah,
            'accounts' => $accounts,
            'total_pagu' => $totalPagu,
            'warnings' => $warnings,
        ];
    }

    /**
     * Commit verified RKA records via smart upsert keyed on (sub_kegiatan, kode).
     */
    public function commitImport(array $records): array
    {
        return DB::transaction(function () use ($records) {
            $created = 0;
            $updated = 0;
            $savedIds = [];

            foreach ($records as $record) {
                $tahunAnggaran = substr(trim((string) ($record['tahun_anggaran'] ?? '2026')), 0, 4) ?: '2026';
                $program = $this->normalizeSpaces((string) ($record['program'] ?? ''));
                $kegiatan = $this->normalizeSpaces((string) ($record['kegiatan'] ?? ''));
                $subKegiatan = $this->normalizeSpaces((string) ($record['sub_kegiatan'] ?? ''));
                $sumberDana = isset($record['sumber_dana']) && trim((string) $record['sumber_dana']) !== ''
                    ? $this->normalizeSpaces((string) $record['sumber_dana'])
                    : null;
                $kode = trim((string) ($record['kode'] ?? ''));
                $nama = $this->normalizeSpaces((string) ($record['nama'] ?? ''));
                $newPagu = max(0.0, round((float) ($record['pagu'] ?? 0), 2));
                $rincianItems = is_array($record['rincian_items'] ?? null)
                    ? $this->sanitizeRincianItems($record['rincian_items'])
                    : [];

                if ($kode === '' || $subKegiatan === '') {
                    continue;
                }

                $existing = Rka::where('sub_kegiatan', $subKegiatan)
                    ->where('kode', $kode)
                    ->lockForUpdate()
                    ->first();

                if (!$existing) {
                    $rka = Rka::create([
                        'tahun_anggaran' => $tahunAnggaran,
                        'program' => $program,
                        'kegiatan' => $kegiatan,
                        'sub_kegiatan' => $subKegiatan,
                        'sumber_dana' => $sumberDana,
                        'kode' => $kode,
                        'nama' => $nama,
                        'rincian_items' => $rincianItems,
                        'pagu' => $newPagu,
                        'sisa' => $newPagu,
                    ]);
                    $created++;
                    $savedIds[] = $rka->id;
                } else {
                    $existingTransaksis = $existing->transaksis()
                        ->orderBy('tanggal', 'asc')
                        ->orderBy('id', 'asc')
                        ->lockForUpdate()
                        ->get();

                    $runningSisa = $newPagu;
                    $totalExistingTransaksi = 0.0;

                    foreach ($existingTransaksis as $trx) {
                        $trxJumlah = (float) $trx->jumlah;
                        $totalExistingTransaksi += $trxJumlah;
                        $runningSisa -= $trxJumlah;
                        $trx->update(['sisa_akhir' => $runningSisa]);
                    }

                    $newSisa = max(0.0, $newPagu - $totalExistingTransaksi);

                    $existing->update([
                        'tahun_anggaran' => $tahunAnggaran,
                        'program' => $program,
                        'kegiatan' => $kegiatan,
                        'nama' => $nama,
                        'sumber_dana' => $sumberDana ?? $existing->sumber_dana,
                        'rincian_items' => $rincianItems,
                        'pagu' => $newPagu,
                        'sisa' => $newSisa,
                    ]);
                    $updated++;
                    $savedIds[] = $existing->id;
                }
            }

            return [
                'created' => $created,
                'updated' => $updated,
                'total' => $created + $updated,
                'saved_ids' => $savedIds,
            ];
        });
    }

    /**
     * Extract header metadata: tahun_anggaran, program, kegiatan, sub_kegiatan, sumber_dana.
     */
    private function extractMetadata(array $lines, string $fullText, string $filename): array
    {
        $tahunAnggaran = '2026';
        if (preg_match('/(?:Tahun\s+Anggaran|TAHUN\s+ANGGARAN)\s*:?\s*(20\d{2})\b/iu', $fullText, $m)) {
            $tahunAnggaran = $m[1];
        } elseif (preg_match('/\bTA\.?\s*(20\d{2})\b/iu', $fullText, $m)) {
            $tahunAnggaran = $m[1];
        }

        $program = '';
        $kegiatan = '';
        $subKegiatan = '';
        $sumberDana = '';

        $stopLabelPattern = '/^(?:Urusan(?:\s+Pemerintahan)?|Bidang\s+Urusan|Organisasi|Unit(?:\s+Organisasi)?|Program|Kegiatan|Sub\s*Kegiatan|Sumber\s+(?:Pendanaan|Dana)|Lokasi(?:\s+Kegiatan)?|Waktu\s+Pelaksanaan|Kelompok\s+Sasaran|Indikator|Capaian|Keluaran|Hasil|Target|Alokasi\s+Tahun|Rincian\s+Belanja|Kode\s+Rekening|Jumlah\s+Anggaran)\b/iu';

        $count = count($lines);
        for ($i = 0; $i < $count; $i++) {
            $line = $this->normalizeSpaces(str_replace("\t", ' ', $lines[$i]));

            if ($program === '' && preg_match('/^Program\s*:?\s*(.*)$/iu', $line, $m)) {
                $val = $this->collectMultilineMeta($lines, $i, trim($m[1]), $stopLabelPattern);
                if (preg_match('/\d+\.\d{2}\.\d{2}/', $val)) {
                    $program = $this->cleanHierarchyValue($val);
                }
            } elseif ($kegiatan === '' && preg_match('/^Kegiatan\s*:?\s*(.*)$/iu', $line, $m)) {
                $val = $this->collectMultilineMeta($lines, $i, trim($m[1]), $stopLabelPattern);
                if (preg_match('/\d+\.\d{2}\.\d{2}\.\d+\.\d{2}/', $val)) {
                    $kegiatan = $this->cleanHierarchyValue($val);
                }
            } elseif ($subKegiatan === '' && preg_match('/^Sub\s*Kegiatan\s*:?\s*(.*)$/iu', $line, $m)) {
                $val = $this->collectMultilineMeta($lines, $i, trim($m[1]), $stopLabelPattern);
                if (preg_match('/\d+\.\d{2}\.\d{2}\.\d+\.\d{2}\.\d{4}/', $val)) {
                    $subKegiatan = $this->cleanHierarchyValue($val);
                }
            } elseif ($sumberDana === '' && preg_match('/^Sumber\s+(?:Pendanaan|Dana)\s*:?\s*(.*)$/iu', $line, $m)) {
                $val = $this->collectMultilineMeta($lines, $i, trim($m[1]), $stopLabelPattern);
                $val = trim(ltrim($val, ': '));
                if ($val !== '') {
                    $sumberDana = $val;
                }
            }
        }

        // Fallbacks when PDF splits label/colon across table columns arbitrarily
        if ($program === '' && preg_match('/\b(\d+\.\d{2}\.\d{2}\s+(?:PROGRAM\s+)?[A-Z][^\r\n]{4,})/u', str_replace("\t", ' ', $fullText), $m)) {
            $program = $this->cleanHierarchyValue($m[1]);
        }
        if ($kegiatan === '' && preg_match('/\b(\d+\.\d{2}\.\d{2}\.\d+\.\d{2}\s+[^\r\n]{4,})/u', str_replace("\t", ' ', $fullText), $m)) {
            $kegiatan = $this->cleanHierarchyValue($m[1]);
        }
        if ($subKegiatan === '' && preg_match('/\b(\d+\.\d{2}\.\d{2}\.\d+\.\d{2}\.\d{4}\s+[^\r\n]{4,})/u', str_replace("\t", ' ', $fullText), $m)) {
            $subKegiatan = $this->cleanHierarchyValue($m[1]);
        }
        if ($sumberDana === '' && preg_match('/Sumber\s+(?:Pendanaan|Dana)\s*:?\s*([^\r\n\t]+)/iu', $fullText, $m)) {
            $sumberDana = $this->normalizeSpaces(ltrim($m[1], ': '));
        }

        // Clean trailing amount or label leakage from sub_kegiatan/kegiatan
        $subKegiatan = preg_replace('/\s+(?:Sumber\s+(?:Pendanaan|Dana)|Lokasi|Rp\.?\s*[\d.,]+).*$/iu', '', $subKegiatan);
        $kegiatan = preg_replace('/\s+(?:Sub\s*Kegiatan|Sumber\s+(?:Pendanaan|Dana)).*$/iu', '', $kegiatan);

        if ($subKegiatan === '') {
            $base = pathinfo($filename, PATHINFO_FILENAME);
            $subKegiatan = str_replace('_', ' ', $base);
        }

        return [
            'tahun_anggaran' => $tahunAnggaran,
            'program' => trim((string) $program),
            'kegiatan' => trim((string) $kegiatan),
            'sub_kegiatan' => trim((string) $subKegiatan),
            'sumber_dana' => trim((string) $sumberDana),
        ];
    }

    private function collectMultilineMeta(array $lines, int &$index, string $initial, string $stopPattern): string
    {
        $parts = [];
        $cleanInit = trim(ltrim($initial, ': '));
        if ($cleanInit !== '') {
            $parts[] = $cleanInit;
        }

        $maxLookahead = min(count($lines) - 1, $index + 3);
        for ($j = $index + 1; $j <= $maxLookahead; $j++) {
            $next = $this->normalizeSpaces(str_replace("\t", ' ', $lines[$j]));
            if ($next === '' || preg_match($stopPattern, $next)) {
                break;
            }
            if (preg_match('/^[-:]\s*$/', $next)) {
                continue;
            }
            // Do not absorb monetary totals or standalone dates
            if (preg_match('/^(?:Rp\.?\s*[\d.,]+|Halaman\s+\d+|Formulir\s+RKA)/iu', $next)) {
                break;
            }
            $parts[] = ltrim($next, ': ');
            $index = $j;
        }

        return $this->normalizeSpaces(implode(' ', $parts));
    }

    private function cleanHierarchyValue(string $value): string
    {
        $val = $this->normalizeSpaces(ltrim($value, ': -'));
        return trim((string) preg_replace('/^(\d+(?:\.\d+)+)\s*[-:]+\s*/', '$1 ', $val));
    }

    private function detectSebelumSesudah(string $fullText): bool
    {
        $hasSebelum = (bool) preg_match('/\bSebelum\b/iu', $fullText);
        $hasSesudah = (bool) preg_match('/\bSesudah\b/iu', $fullText);
        $hasBertambah = (bool) preg_match('/Bertambah\s*\/?\s*\(?\s*Berkurang\s*\)?/iu', $fullText);

        return ($hasSebelum && $hasSesudah) || $hasBertambah;
    }

    /**
     * Extract leaf accounts (6-segment code) and nested SSH/SBU components.
     */
    private function extractAccountsAndItems(array $lines, array $meta, bool $hasSebelumSesudah): array
    {
        $accounts = [];
        $currentIndex = null;
        $pendingUraian = [];
        $pendingSpesifikasi = '';
        $inRincianSection = false;
        $justCreatedAccount = false;

        $count = count($lines);
        for ($i = 0; $i < $count; $i++) {
            $rawLine = $lines[$i];
            $flatLine = $this->normalizeSpaces(str_replace("\t", ' ', $rawLine));

            if ($flatLine === '') {
                continue;
            }

            // Skip page/table chrome and footers
            if ($this->isNoiseOrHeaderLine($flatLine)) {
                $justCreatedAccount = false;
                continue;
            }

            if ($this->isFooterBoundaryLine($flatLine)) {
                $currentIndex = null;
                $pendingUraian = [];
                $pendingSpesifikasi = '';
                $justCreatedAccount = false;
                continue;
            }

            // 1. Detect leaf 6-segment Rekening Belanja code (e.g., 5.1.02.01.001.00052)
            if (preg_match(self::LEAF_CODE_REGEX, $rawLine, $codeMatch)) {
                $kode = $codeMatch[1];
                $pos = strpos($rawLine, $kode);
                $afterKode = trim(substr($rawLine, $pos + strlen($kode)));

                $parsedAccountRow = $this->parseLeafAccountRow($afterKode, $hasSebelumSesudah);
                $nama = $parsedAccountRow['nama'];
                $pagu = $parsedAccountRow['pagu'];

                // Check wrapped continuation line on i+1 for account name or amounts
                if ($i + 1 < $count) {
                    $nextRaw = $lines[$i + 1];
                    $nextFlat = $this->normalizeSpaces(str_replace("\t", ' ', $nextRaw));

                    if ($this->shouldAbsorbIntoAccountHeader($nama, $pagu, $nextRaw, $nextFlat, $lines[$i + 2] ?? null)) {
                        $cont = $this->parseLeafAccountRow($nextRaw, $hasSebelumSesudah);
                        if ($cont['nama'] !== '') {
                            $nama = trim($nama . (str_ends_with($nama, '-') ? '' : ' ') . $cont['nama']);
                        }
                        if ($cont['pagu'] !== null && ($pagu === null || $cont['pagu'] > 0)) {
                            $pagu = $cont['pagu'];
                        }
                        $i++;
                    }
                }

                // Merge if same leaf code appears again cleanly
                $existingKey = $this->findAccountIndexByKode($accounts, $kode);
                if ($existingKey !== null) {
                    $currentIndex = $existingKey;
                    if ($pagu !== null && $pagu > 0 && $accounts[$currentIndex]['pagu'] <= 0) {
                        $accounts[$currentIndex]['pagu'] = $pagu;
                    }
                } else {
                    $accounts[] = [
                        'tahun_anggaran' => $meta['tahun_anggaran'],
                        'program' => $meta['program'],
                        'kegiatan' => $meta['kegiatan'],
                        'sub_kegiatan' => $meta['sub_kegiatan'],
                        'sumber_dana' => $meta['sumber_dana'],
                        'kode' => $kode,
                        'nama' => $this->normalizeSpaces($nama) ?: "Rekening {$kode}",
                        'pagu' => (float) ($pagu ?? 0.0),
                        'rincian_items' => [],
                    ];
                    $currentIndex = count($accounts) - 1;
                }

                $pendingUraian = [];
                $pendingSpesifikasi = '';
                $inRincianSection = true;
                $justCreatedAccount = true;
                continue;
            }

            $justCreatedAccount = false;

            // 2. Detect parent summary rows (e.g., 5 BELANJA, 5.1, 5.1.02, 5.1.02.01, 5.1.02.01.001) and close active child collection
            if (preg_match(self::PARENT_CODE_REGEX, $flatLine)) {
                $currentIndex = null;
                $pendingUraian = [];
                $pendingSpesifikasi = '';
                continue;
            }

            if ($currentIndex === null || !$inRincianSection) {
                continue;
            }

            // 3. Handle SIPD grouping rows: [#] ... and [-] ...
            if (preg_match('/^\[#\]\s*(.*)$/u', $flatLine, $hashMatch)) {
                if (preg_match('/Sumber\s+Dana\s*:\s*(.+)$/iu', $hashMatch[1], $sdMatch)) {
                    $sdVal = trim(preg_replace('/\s+Rp\.?\s*[\d.,]+.*$/iu', '', $sdMatch[1]));
                    if ($accounts[$currentIndex]['sumber_dana'] === '' && $sdVal !== '') {
                        $accounts[$currentIndex]['sumber_dana'] = $sdVal;
                    }
                }
                $pendingUraian = [];
                $pendingSpesifikasi = '';
                continue;
            }

            if (preg_match('/^\[-\]\s*(.*)$/u', $flatLine)) {
                $pendingUraian = [];
                $pendingSpesifikasi = '';
                continue;
            }

            // 4. Handle "Spesifikasi : ..." line (before or on a metrics row)
            if (preg_match('/^Spesifikasi\s*:\s*(.*)$/iu', $flatLine, $specMatch)) {
                $metricsCheck = $this->parseItemMetrics($rawLine, $hasSebelumSesudah);
                if ($metricsCheck !== null) {
                    $specOnly = trim((string) preg_replace('/.*?Spesifikasi\s*:\s*/iu', '', $metricsCheck['prefix']));
                    $uraian = !empty($pendingUraian) ? implode(' ', $pendingUraian) : $specOnly;
                    $this->appendItem($accounts[$currentIndex], [
                        'uraian' => $this->normalizeSpaces($uraian),
                        'spesifikasi' => $this->normalizeSpaces($specOnly),
                        'koefisien' => $metricsCheck['koefisien'],
                        'satuan' => $metricsCheck['satuan'],
                        'harga_satuan' => $metricsCheck['harga_satuan'],
                        'jumlah' => $metricsCheck['jumlah'],
                    ]);
                    $pendingUraian = [];
                    $pendingSpesifikasi = '';
                } else {
                    $specText = trim($specMatch[1]);
                    // If previous item had no spesifikasi and no pending uraian exists, attach to last item
                    if (empty($pendingUraian) && !empty($accounts[$currentIndex]['rincian_items'])) {
                        $lastIdx = count($accounts[$currentIndex]['rincian_items']) - 1;
                        if ($accounts[$currentIndex]['rincian_items'][$lastIdx]['spesifikasi'] === '') {
                            $accounts[$currentIndex]['rincian_items'][$lastIdx]['spesifikasi'] = $this->normalizeSpaces($specText);
                            continue;
                        }
                    }
                    $pendingSpesifikasi = $specText;
                }
                continue;
            }

            // 5. Try extracting SSH/SBU item metrics row
            $parsedItem = $this->parseItemMetrics($rawLine, $hasSebelumSesudah);
            if ($parsedItem !== null) {
                $prefix = trim($parsedItem['prefix']);
                $inlineSpec = '';
                $inlineUraian = $prefix;

                if (preg_match('/^(.*?)\bSpesifikasi\s*:\s*(.+)$/iu', $prefix, $sp)) {
                    $inlineUraian = rtrim(trim($sp[1]), " \t|");
                    $inlineSpec = trim($sp[2]);
                } elseif (str_contains($prefix, '|')) {
                    [$uPart, $sPart] = array_pad(explode('|', $prefix, 2), 2, '');
                    $inlineUraian = trim($uPart);
                    $inlineSpec = trim($sPart);
                }

                $uraian = trim(implode(' ', array_filter([...$pendingUraian, $inlineUraian])));
                $spesifikasi = $inlineSpec !== '' ? $inlineSpec : $pendingSpesifikasi;

                if ($uraian === '' && $spesifikasi !== '') {
                    $uraian = $spesifikasi;
                }

                if ($uraian !== '' && ($parsedItem['jumlah'] > 0 || $parsedItem['harga_satuan'] > 0)) {
                    $this->appendItem($accounts[$currentIndex], [
                        'uraian' => $this->normalizeSpaces($uraian),
                        'spesifikasi' => $this->normalizeSpaces($spesifikasi),
                        'koefisien' => $parsedItem['koefisien'],
                        'satuan' => $parsedItem['satuan'],
                        'harga_satuan' => $parsedItem['harga_satuan'],
                        'jumlah' => $parsedItem['jumlah'],
                    ]);
                }

                $pendingUraian = [];
                $pendingSpesifikasi = '';
                continue;
            }

            // 6. Plain descriptive text inside an active account: accumulate as pending uraian (or spesifikasi continuation)
            if (!preg_match('/^(?:Rp\.?\s*[\d.,]+|\d+(?:\.\d+)*\s*)$/', $flatLine)) {
                if ($pendingSpesifikasi !== '') {
                    $pendingSpesifikasi .= ' ' . $flatLine;
                } else {
                    $pendingUraian[] = $flatLine;
                    // Guard against runaway text buffers across unexpected sections
                    if (count($pendingUraian) > 4) {
                        array_shift($pendingUraian);
                    }
                }
            }
        }

        // Fallback: if any account header failed to capture pagu directly, derive from summed items
        foreach ($accounts as &$acc) {
            if ($acc['pagu'] <= 0 && !empty($acc['rincian_items'])) {
                $acc['pagu'] = array_reduce(
                    $acc['rincian_items'],
                    fn (float $sum, array $item) => $sum + (float) $item['jumlah'],
                    0.0
                );
            }
        }
        unset($acc);

        return $accounts;
    }

    private function parseLeafAccountRow(string $text, bool $hasSebelumSesudah): array
    {
        $moneyMatches = $this->extractMonetaryMatches($text);

        // If tabs/multi-spaces hold standalone zero before currency values (e.g. "Nama\t0\t15.250.000,00")
        $firstMoneyPos = !empty($moneyMatches) ? $moneyMatches[0]['offset'] : null;

        $namaPart = $firstMoneyPos !== null ? substr($text, 0, $firstMoneyPos) : $text;
        $namaPart = preg_replace('/(?:\t|\s{2,})(?:0|-)\s*$/', '', rtrim($namaPart));
        $nama = $this->normalizeSpaces(str_replace("\t", ' ', $namaPart));

        $amounts = array_map(fn (array $m) => $m['value'], $moneyMatches);

        // Also include leading zero column right before first currency if tabs separate columns
        if ($firstMoneyPos !== null && preg_match('/(?:\t|\s{2,})0\s*$/', substr($text, 0, $firstMoneyPos))) {
            array_unshift($amounts, 0.0);
        }

        $pagu = $this->selectAccountAmount($amounts, $hasSebelumSesudah);

        return [
            'nama' => $nama,
            'pagu' => $pagu,
        ];
    }

    private function selectAccountAmount(array $amounts, bool $hasSebelumSesudah): ?float
    {
        $count = count($amounts);
        if ($count === 0) {
            return null;
        }
        if ($count === 1) {
            return max(0.0, (float) $amounts[0]);
        }

        // Prioritize "Sesudah" amount when both Sebelum & Sesudah columns exist
        if ($hasSebelumSesudah || $count >= 3) {
            return max(0.0, (float) $amounts[1]);
        }

        return max(0.0, (float) $amounts[$count - 1]);
    }

    private function shouldAbsorbIntoAccountHeader(string $currentNama, ?float $currentPagu, string $nextRaw, string $nextFlat, ?string $lineAfterNext): bool
    {
        if (preg_match(self::LEAF_CODE_REGEX, $nextRaw) || preg_match(self::PARENT_CODE_REGEX, $nextFlat)) {
            return false;
        }
        if (preg_match('/^(?:\[#\]|\[-\]|Spesifikasi\s*:|Sumber\s+Dana)/iu', $nextFlat)) {
            return false;
        }
        if ($this->isNoiseOrHeaderLine($nextFlat) || $this->isFooterBoundaryLine($nextFlat)) {
            return false;
        }
        // If next line looks like an item metric line, don't merge into account header
        if ($this->parseItemMetrics($nextRaw, false) !== null) {
            return false;
        }

        // Absorb if pagu wasn't on first line and next line provides monetary total (without item koefisien/harga)
        $nextMoney = $this->extractMonetaryMatches($nextRaw);
        if ($currentPagu === null && !empty($nextMoney)) {
            return true;
        }

        // Absorb if account name ended cleanly mid-phrase (e.g. "Kegiatan Kantor-") or next line begins lowercase
        if ($currentNama !== '' && (str_ends_with($currentNama, '-') || str_ends_with($currentNama, '/'))) {
            return empty($nextMoney);
        }

        if (preg_match('/^[a-z]/u', $nextFlat) && empty($nextMoney)) {
            return true;
        }

        return false;
    }

    /**
     * Parse SSH/SBU item metrics row: returns [prefix, koefisien, satuan, harga_satuan, jumlah] or null.
     */
    private function parseItemMetrics(string $rawLine, bool $hasSebelumSesudah): ?array
    {
        $normalized = $this->normalizeSpaces(str_replace("\t", ' | ', $rawLine));

        // Pipe-friendly extraction: check structured tabular form first
        if (str_contains($rawLine, "\t") || str_contains($rawLine, '|')) {
            $cells = array_values(array_filter(
                array_map('trim', preg_split('/\t+|\s*\|\s*/', $rawLine) ?: []),
                fn (string $c) => $c !== ''
            ));

            $parsedFromCells = $this->extractMetricsFromCells($cells, $hasSebelumSesudah);
            if ($parsedFromCells !== null) {
                return $parsedFromCells;
            }
        }

        // Regex-based line tail fallback (handles space-separated PDFs)
        // Look for patterns ending with: <koefisien> <satuan> <harga> [ppn%] <jumlah> [optional selisih]
        $moneyRegex = '(?:\(?\s*(?:Rp\.?\s*)?-?\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?\s*\)?|\(?\s*(?:Rp\.?\s*)?-?\d+,\d{1,2}\s*\)?|(?:Rp\.?\s*)\d+(?:\.\d{3})*(?:,\d{1,2})?)';

        $matches = $this->extractMonetaryMatches($rawLine);
        if (count($matches) < 2) {
            return null;
        }

        // Strip trailing Selisih amount in Perubahan/Pergeseran when 3+ amounts present
        if ($hasSebelumSesudah && count($matches) >= 3) {
            $lastIdx = count($matches) - 1;
            $jmlCandidate = $matches[$lastIdx - 1]['value'];
            $selisihCandidate = $matches[$lastIdx]['value'];

            // Verify Perubahan column invariant if >= 4 monetary tokens exist (harga1, jml1, harga2, jml2, selisih)
            // OR (harga2, jml2, selisih) when Sebelum was zero
            $looksLikeSelisih = false;
            if (count($matches) >= 4) {
                $jmlSebelum = $matches[$lastIdx - 3]['value'];
                if (abs(($jmlCandidate - $jmlSebelum) - $selisihCandidate) < 1.5 || abs(abs($jmlCandidate - $jmlSebelum) - abs($selisihCandidate)) < 1.5) {
                    $looksLikeSelisih = true;
                }
            }
            if (!$looksLikeSelisih && abs($jmlCandidate - $selisihCandidate) < 1.5) {
                $looksLikeSelisih = true;
            }
            if (!$looksLikeSelisih && count($matches) >= 5) {
                $looksLikeSelisih = true;
            }

            if ($looksLikeSelisih) {
                array_pop($matches);
            }
        }

        if (count($matches) < 2) {
            return null;
        }

        $jumlahMatch = $matches[count($matches) - 1];
        $hargaMatch = $matches[count($matches) - 2];

        // Guard against PPN / small spurious numbers: ensure there isn't a tiny percentage between them misleading us
        $betweenHargaAndJumlah = trim(substr(
            $rawLine,
            $hargaMatch['offset'] + strlen($hargaMatch['raw']),
            $jumlahMatch['offset'] - ($hargaMatch['offset'] + strlen($hargaMatch['raw']))
        ));
        if ($betweenHargaAndJumlah !== '' && !preg_match('/^(?:\d{1,2}(?:[.,]\d+)?%?|PPN|-|\|)*$/iu', $betweenHargaAndJumlah)) {
            return null;
        }

        $hargaSatuan = max(0.0, (float) $hargaMatch['value']);
        $jumlah = max(0.0, (float) $jumlahMatch['value']);

        if ($jumlah <= 0 && $hargaSatuan <= 0) {
            return null;
        }

        // Inspect text before Harga Satuan to recover Koefisien and Satuan
        $beforeHarga = rtrim(substr($rawLine, 0, $hargaMatch['offset']));
        // Also strip trailing Sebelum columns if we are in Perubahan mode and beforeHarga ends after an earlier jumlah
        if ($hasSebelumSesudah && count($matches) >= 4) {
            $prevJumlahMatch = $matches[count($matches) - 3];
            $afterPrevJumlah = substr($rawLine, $prevJumlahMatch['offset'] + strlen($prevJumlahMatch['raw']), $hargaMatch['offset'] - ($prevJumlahMatch['offset'] + strlen($prevJumlahMatch['raw'])));
            $beforeHarga = trim($afterPrevJumlah);
            $prefixText = trim(substr($rawLine, 0, $matches[0]['offset']));
            // Strip Sebelum koefisien/satuan from prefixText
            $prefixText = $this->stripTrailingKoefSatuan($prefixText);
        } else {
            [$prefixText, $koefisien, $satuan] = $this->splitPrefixKoefSatuan($beforeHarga, $hargaSatuan, $jumlah);
            return [
                'prefix' => $prefixText,
                'koefisien' => $koefisien,
                'satuan' => $satuan,
                'harga_satuan' => $hargaSatuan,
                'jumlah' => $jumlah,
            ];
        }

        [, $koefisien, $satuan] = $this->splitPrefixKoefSatuan($beforeHarga, $hargaSatuan, $jumlah);

        return [
            'prefix' => $prefixText,
            'koefisien' => $koefisien,
            'satuan' => $satuan,
            'harga_satuan' => $hargaSatuan,
            'jumlah' => $jumlah,
        ];
    }

    private function extractMetricsFromCells(array $cells, bool $hasSebelumSesudah): ?array
    {
        $n = count($cells);
        if ($n < 3) {
            return null;
        }

        // Identify monetary/numeric indices from the right
        $workCells = $cells;
        if ($hasSebelumSesudah && count($workCells) >= 5) {
            $lastVal = $this->parseIndonesianCurrency($workCells[count($workCells) - 1]);
            $prevVal = $this->parseIndonesianCurrency($workCells[count($workCells) - 2]);
            // Last column in Perubahan is Bertambah/(Berkurang) when preceded by Jumlah Sesudah
            if ($lastVal !== null && $prevVal !== null) {
                array_pop($workCells);
            }
        }

        $m = count($workCells);
        if ($m < 3) {
            return null;
        }

        $jumlahVal = $this->parseIndonesianCurrency($workCells[$m - 1]);
        if ($jumlahVal === null) {
            return null;
        }

        // Check if cell m-2 is PPN (e.g. "0", "0%", "11%", "11") or Harga
        $hargaIdx = $m - 2;
        $ppnCandidate = trim($workCells[$m - 2]);
        if (preg_match('/^(?:0|10|11|12)%?$/', $ppnCandidate) && $m >= 4) {
            $maybeHarga = $this->parseIndonesianCurrency($workCells[$m - 3]);
            if ($maybeHarga !== null && ($maybeHarga > 100 || $ppnCandidate === '0%' || str_ends_with($ppnCandidate, '%'))) {
                $hargaIdx = $m - 3;
            }
        }

        $hargaVal = $this->parseIndonesianCurrency($workCells[$hargaIdx]);
        if ($hargaVal === null || ($jumlahVal <= 0 && $hargaVal <= 0)) {
            return null;
        }

        // Cells immediately before hargaIdx hold Satuan and Koefisien
        $satuan = '';
        $koefisien = '';
        $prefixEnd = $hargaIdx;

        if ($hargaIdx - 1 >= 0) {
            $cand = trim($workCells[$hargaIdx - 1]);
            // Sometimes koefisien + satuan are combined or separate: "250 Orang/Kali" | "Orang/Kali"
            if (preg_match('/^(\d+(?:[.,]\d+)?(?:\s*[A-Za-z\/]+\s*[x×]\s*\d+(?:[.,]\d+)?(?:\s*[A-Za-z\/]+)?)?)\s+([A-Za-z][A-Za-z0-9\/\s\-]{0,25})$/u', $cand, $cm)) {
                $koefisien = $this->normalizeSpaces($cm[1]);
                $satuan = $this->normalizeSpaces($cm[2]);
                $prefixEnd = $hargaIdx - 1;
            } else {
                $satuan = $cand;
                $prefixEnd = $hargaIdx - 1;

                if ($hargaIdx - 2 >= 0) {
                    $koefCand = trim($workCells[$hargaIdx - 2]);
                    if (preg_match('/^\d+(?:[.,]\d+)?(?:\s*[^\d\t]+\s*[x×]\s*\d+(?:[.,]\d+)?.*)?$|^\d+(?:[.,]\d+)?\s+\S+/u', $koefCand)) {
                        // Extract numeric / multiplier expression cleanly if repeated unit exists
                        if (preg_match('/^(\d+(?:[.,]\d+)?)\s+' . preg_quote($satuan, '/') . '$/iu', $koefCand, $km)) {
                            $koefisien = $km[1];
                        } else {
                            $koefisien = $koefCand;
                        }
                        $prefixEnd = $hargaIdx - 2;
                    }
                }
            }
        }

        // Verify Perubahan boundary in prefix if Sebelum columns remain inside prefixEnd
        if ($hasSebelumSesudah && $prefixEnd > 0) {
            for ($k = $prefixEnd - 1; $k >= 0; $k--) {
                if ($this->parseIndonesianCurrency($workCells[$k]) !== null && $k >= 1) {
                    // Earlier column set ends here; text before first metric/koefisien cell is pure prefix
                    for ($firstMetric = 0; $firstMetric <= $k; $firstMetric++) {
                        $cellTrim = trim($workCells[$firstMetric]);
                        $isKoefOrDash = (bool) preg_match('/^(?:\d+(?:[.,]\d+)?(?:\s*[A-Za-z\/]+\s*[x×]\s*\d+(?:[.,]\d+)?.*|\s+\S+)?|-)$/u', $cellTrim);
                        if ($this->parseIndonesianCurrency($cellTrim) !== null || $isKoefOrDash) {
                            $prefixEnd = min($prefixEnd, $firstMetric);
                            break;
                        }
                    }
                    break;
                }
            }
        }

        $prefixCells = array_slice($workCells, 0, max(0, $prefixEnd));
        $prefix = implode(' | ', $prefixCells);

        return [
            'prefix' => $prefix,
            'koefisien' => $koefisien !== '' ? $koefisien : $this->deriveKoefisien($hargaVal, $jumlahVal),
            'satuan' => $satuan !== '' ? $satuan : 'Paket',
            'harga_satuan' => max(0.0, $hargaVal),
            'jumlah' => max(0.0, $jumlahVal),
        ];
    }

    private function splitPrefixKoefSatuan(string $beforeHarga, float $hargaSatuan, float $jumlah): array
    {
        $clean = trim(str_replace("\t", ' ', $beforeHarga));
        $koefisien = '';
        $satuan = '';
        $prefix = $clean;

        // Match repeated SIPD pattern: "<koef_num> <unit>   <unit>" or "<koef_num> <unit>"
        if (preg_match('/^(.*?)(\d+(?:[.,]\d+)?)\s+([A-Za-z][A-Za-z0-9\/\s\-]{1,25}?)\s+\3\s*$/iu', $clean, $m)) {
            $prefix = trim($m[1]);
            $koefisien = trim($m[2]);
            $satuan = trim($m[3]);
        } elseif (preg_match('/^(.*?)(\d+(?:[.,]\d+)?)\s+([A-Za-z][A-Za-z0-9\/\-]{1,20})\s*$/u', $clean, $m)) {
            $prefix = trim($m[1]);
            $koefisien = trim($m[2]);
            $satuan = trim($m[3]);
        } elseif (preg_match('/^(.*?)\b(\d+(?:[.,]\d+)?)\s*$/u', $clean, $m)) {
            $prefix = trim($m[1]);
            $koefisien = trim($m[2]);
        }

        return [
            $this->normalizeSpaces($prefix),
            $koefisien !== '' ? $koefisien : $this->deriveKoefisien($hargaSatuan, $jumlah),
            $satuan !== '' ? $satuan : 'Paket',
        ];
    }

    private function stripTrailingKoefSatuan(string $text): string
    {
        return trim((string) preg_replace('/\s+\d+(?:[.,]\d+)?(?:\s+[A-Za-z][A-Za-z0-9\/\s\-]{0,25})?\s*$/u', '', $text));
    }

    private function deriveKoefisien(float $harga, float $jumlah): string
    {
        if ($harga > 0 && $jumlah > 0) {
            $ratio = $jumlah / $harga;
            if (abs($ratio - round($ratio)) < 0.01) {
                return (string) ((int) round($ratio));
            }
            return rtrim(rtrim(number_format($ratio, 2, '.', ''), '0'), '.');
        }
        return '1';
    }

    private function appendItem(array &$account, array $item): void
    {
        $account['rincian_items'][] = [
            'uraian' => $item['uraian'],
            'spesifikasi' => $item['spesifikasi'],
            'koefisien' => (string) $item['koefisien'],
            'satuan' => (string) $item['satuan'],
            'harga_satuan' => round((float) $item['harga_satuan'], 2),
            'jumlah' => round((float) $item['jumlah'], 2),
        ];
    }

    private function sanitizeRincianItems(array $items): array
    {
        $sanitized = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $uraian = $this->normalizeSpaces((string) ($item['uraian'] ?? ''));
            if ($uraian === '') {
                continue;
            }
            $sanitized[] = [
                'uraian' => $uraian,
                'spesifikasi' => $this->normalizeSpaces((string) ($item['spesifikasi'] ?? '')),
                'koefisien' => trim((string) ($item['koefisien'] ?? '1')),
                'satuan' => trim((string) ($item['satuan'] ?? 'Paket')),
                'harga_satuan' => round((float) ($item['harga_satuan'] ?? 0), 2),
                'jumlah' => round((float) ($item['jumlah'] ?? 0), 2),
            ];
        }

        return $sanitized;
    }

    private function extractMonetaryMatches(string $text): array
    {
        $pattern = '/(?:\(\s*(?:Rp\.?\s*)?-?\d+(?:\.\d{3})*(?:,\d{1,2})?\s*\)|(?:Rp\.?\s*)-?\d+(?:\.\d{3})*(?:,\d{1,2})?|-?\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?|-?\d+,\d{1,2})/i';
        $results = [];

        if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as $match) {
                $raw = $match[0];
                $offset = $match[1];
                $val = $this->parseIndonesianCurrency($raw);
                if ($val !== null) {
                    $results[] = [
                        'raw' => $raw,
                        'value' => $val,
                        'offset' => $offset,
                    ];
                }
            }
        }

        return $results;
    }

    public function parseIndonesianCurrency(string $raw): ?float
    {
        $clean = trim($raw);
        if ($clean === '' || $clean === '-') {
            return null;
        }

        $isNegative = false;
        if (str_starts_with($clean, '(') && str_ends_with($clean, ')')) {
            $isNegative = true;
            $clean = trim(substr($clean, 1, -1));
        }

        $clean = preg_replace('/^Rp\.?\s*/i', '', $clean);
        if (str_starts_with($clean, '-')) {
            $isNegative = true;
            $clean = trim(substr($clean, 1));
        }

        $clean = trim(str_replace(' ', '', $clean));
        if ($clean === '' || !preg_match('/^\d+(?:\.\d{3})*(?:,\d{1,2})?$|^\d+(?:,\d{1,2})?$/', $clean)) {
            return null;
        }

        $normalized = str_replace('.', '', $clean);
        $normalized = str_replace(',', '.', $normalized);

        $val = (float) $normalized;
        return $isNegative ? -$val : $val;
    }

    private function findAccountIndexByKode(array $accounts, string $kode): ?int
    {
        foreach ($accounts as $idx => $acc) {
            if ($acc['kode'] === $kode) {
                return $idx;
            }
        }
        return null;
    }

    private function isNoiseOrHeaderLine(string $flatLine): bool
    {
        return (bool) preg_match(
            '/^(?:RENCANA\s+KERJA\s+DAN\s+ANGGARAN|SATUAN\s+KERJA\s+PERANGKAT\s+DAERAH|RKA-BELANJA\s+SKPD|Formulir\s+RKA|RINCIAN\s+ANGGARAN\s+BELANJA|Kode\s+Rekening\s+Uraian|Rincian\s+Perhitungan|Koefisien\s+Satuan|Sebelum\s+Sesudah|Bertambah\/?\(?Berkurang\)?|Halaman\s+\d+(?:\s+dari\s+\d+)?|Pemerintah\s+Kabupaten)/iu',
            $flatLine
        );
    }

    private function isFooterBoundaryLine(string $flatLine): bool
    {
        return (bool) preg_match(
            '/^(?:Jumlah\s+Anggaran\s+(?:Sub\s+Kegiatan|Belanja)|Grand\s+Total|Total\s+Anggaran|Tim\s+Anggaran\s+Pemerintah|Tanggal\s+Pembahasan|Catatan\s+Hasil\s+Pembahasan|Pengguna\s+Anggaran|Mengetahui|NIP\.?\s*\d{8})/iu',
            $flatLine
        );
    }

    private function normalizeSpaces(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
