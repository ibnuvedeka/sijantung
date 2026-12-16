<?php

namespace App\Http\Controllers;

use App\Models\PejabatSpj;
use App\Models\Rka;
use App\Models\SpjDocument;
use App\Models\TransaksiKartuKendali;
use App\Services\SipdRkaPdfParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KartuKendaliController extends Controller
{
    private const VALID_SPJ_TEMPLATES = 'spj,spj_narasumber,spj_moderator,spj_hki,spj_barang,spj_tenaga_ahli,spj_tenaga_pendukung,spj_event_publikasi,spj_honor_pbj,spj_hadiah_lomba';

    public function index()
    {
        $rkas = Rka::orderBy('tahun_anggaran', 'desc')
            ->orderBy('kegiatan')
            ->orderBy('sub_kegiatan')
            ->orderBy('kode')
            ->get();

        $transaksis = TransaksiKartuKendali::select([
            'id',
            'rka_id',
            'tanggal',
            'kode',
            'uraian',
            'ssh_usage',
            'template_spj',
            'jumlah',
            'sisa_akhir',
            DB::raw('CASE WHEN spj_payload IS NOT NULL THEN 1 ELSE 0 END as has_spj_payload'),
        ])
            ->orderBy('tanggal', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        try {
            $spjDocsByTrx = SpjDocument::whereNotNull('transaksi_id')
                ->orderBy('id', 'asc')
                ->get(['id', 'transaksi_id', 'template_spj', 'status', 'total_bruto', 'nomor_spj', 'catatan_revisi'])
                ->keyBy('transaksi_id');
        } catch (\Throwable) {
            $spjDocsByTrx = collect();
        }

        $transaksis->each(function (TransaksiKartuKendali $trx) use ($spjDocsByTrx) {
            $doc = $spjDocsByTrx->get($trx->id);
            $trx->setAttribute('spj_document', $doc ? [
                'id' => $doc->id,
                'status' => $doc->status,
                'total_bruto' => (float) $doc->total_bruto,
                'nomor_spj' => $doc->nomor_spj,
                'template_spj' => $doc->template_spj,
                'catatan_revisi' => $doc->catatan_revisi,
            ] : null);
        });

        $pejabatPresets = $this->loadDefaultPejabatPresets();

        return view('kartu_kendali.index', compact('rkas', 'transaksis', 'spjDocsByTrx', 'pejabatPresets'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required_without:rka_id|integer|exists:rkas,id',
            'rka_id' => 'required_without:id|integer|exists:rkas,id',
            'kode' => 'nullable|string|max:50',
            'tanggal' => 'required|date',
            'uraian' => 'required|string|max:1000',
            'ssh_usage' => 'nullable|array',
            'ssh_usage.*.item_index' => 'nullable|integer|min:0',
            'ssh_usage.*.uraian' => 'required_with:ssh_usage|string|max:500',
            'ssh_usage.*.spesifikasi' => 'nullable|string|max:500',
            'ssh_usage.*.satuan' => 'nullable|string|max:100',
            'ssh_usage.*.volume' => 'required_with:ssh_usage|numeric|min:0',
            'ssh_usage.*.harga_satuan' => 'nullable|numeric|min:0',
            'ssh_usage.*.subtotal' => 'nullable|numeric|min:0',
            'template_spj' => 'nullable|string|max:50|in:' . self::VALID_SPJ_TEMPLATES,
            'jumlah' => 'required|numeric|min:1',
        ], [
            'id.required_without' => 'Rekening RKA wajib dipilih.',
            'id.exists' => 'Rekening RKA yang dipilih tidak ditemukan.',
            'rka_id.required_without' => 'Rekening RKA wajib dipilih.',
            'rka_id.exists' => 'Rekening RKA yang dipilih tidak ditemukan.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'tanggal.date' => 'Format tanggal transaksi tidak valid.',
            'uraian.required' => 'Uraian belanja wajib diisi.',
            'uraian.max' => 'Uraian belanja maksimal 1.000 karakter.',
            'jumlah.required' => 'Nominal transaksi wajib diisi.',
            'jumlah.numeric' => 'Nominal transaksi harus berupa angka.',
            'jumlah.min' => 'Nominal transaksi minimal Rp 1.',
        ]);

        $rkaId = $validated['rka_id'] ?? $validated['id'];
        $sshUsage = $this->normalizeSshUsage($validated['ssh_usage'] ?? null);

        $result = DB::transaction(function () use ($rkaId, $validated, $sshUsage) {
            $rka = Rka::lockForUpdate()->findOrFail($rkaId);
            $totalTerpakai = (float) $rka->transaksis()->lockForUpdate()->sum('jumlah');
            $availableSisa = max(0.0, (float) $rka->pagu - $totalTerpakai);

            if ((float) $validated['jumlah'] > $availableSisa) {
                return ['error' => 'Saldo tidak mencukupi! Sisa saldo rekening: Rp ' . number_format($availableSisa, 0, ',', '.')];
            }

            $transaksi = TransaksiKartuKendali::create([
                'rka_id' => $rka->id,
                'tanggal' => $validated['tanggal'],
                'kode' => ! empty($validated['kode']) ? $validated['kode'] : $rka->kode,
                'uraian' => trim($validated['uraian']),
                'ssh_usage' => $sshUsage,
                'template_spj' => $validated['template_spj'] ?? null,
                'jumlah' => round((float) $validated['jumlah'], 2),
                'sisa_akhir' => $availableSisa - round((float) $validated['jumlah'], 2),
            ]);

            $this->recalculateRkaLedger($rka);

            return [
                'transaksi' => $transaksi->fresh(),
                'rka' => $rka->fresh(),
                'rka_transaksis' => $rka->transaksis()->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get(),
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $result['transaksi'],
            'rka' => $result['rka'],
            'rka_transaksis' => $result['rka_transaksis'],
        ]);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'uraian' => 'required|string|max:1000',
            'ssh_usage' => 'nullable|array',
            'ssh_usage.*.item_index' => 'nullable|integer|min:0',
            'ssh_usage.*.uraian' => 'required_with:ssh_usage|string|max:500',
            'ssh_usage.*.spesifikasi' => 'nullable|string|max:500',
            'ssh_usage.*.satuan' => 'nullable|string|max:100',
            'ssh_usage.*.volume' => 'required_with:ssh_usage|numeric|min:0',
            'ssh_usage.*.harga_satuan' => 'nullable|numeric|min:0',
            'ssh_usage.*.subtotal' => 'nullable|numeric|min:0',
            'template_spj' => 'nullable|string|max:50|in:' . self::VALID_SPJ_TEMPLATES,
            'jumlah' => 'required|numeric|min:1',
            'confirm_revisi_spj' => 'nullable|boolean',
        ], [
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'tanggal.date' => 'Format tanggal transaksi tidak valid.',
            'uraian.required' => 'Uraian belanja wajib diisi.',
            'uraian.max' => 'Uraian belanja maksimal 1.000 karakter.',
            'jumlah.required' => 'Nominal transaksi wajib diisi.',
            'jumlah.numeric' => 'Nominal transaksi harus berupa angka.',
            'jumlah.min' => 'Nominal transaksi minimal Rp 1.',
        ]);

        $confirmRevisiSpj = $request->boolean('confirm_revisi_spj');
        $hasSshUsageParam = $request->has('ssh_usage');
        $sshUsage = $hasSshUsageParam ? $this->normalizeSshUsage($validated['ssh_usage'] ?? null) : null;

        $result = DB::transaction(function () use ($id, $validated, $confirmRevisiSpj, $hasSshUsageParam, $sshUsage) {
            $transaksi = TransaksiKartuKendali::lockForUpdate()->findOrFail($id);
            $rka = Rka::lockForUpdate()->findOrFail($transaksi->rka_id);

            $otherTerpakai = (float) $rka->transaksis()
                ->where('id', '!=', $transaksi->id)
                ->lockForUpdate()
                ->sum('jumlah');

            $availableBalance = max(0.0, (float) $rka->pagu - $otherTerpakai);
            $oldJumlah = round((float) $transaksi->jumlah, 2);
            $newJumlah = round((float) $validated['jumlah'], 2);

            if ($newJumlah > $availableBalance) {
                return ['error' => 'Saldo tidak mencukupi untuk perubahan ini! Maksimal: Rp ' . number_format($availableBalance, 0, ',', '.')];
            }

            $spjDocs = Schema::hasTable('spj_documents')
                ? SpjDocument::where('transaksi_id', $transaksi->id)->orderBy('id', 'asc')->lockForUpdate()->get()
                : collect();

            $latestSpj = $spjDocs->last();
            $nominalChanged = abs($oldJumlah - $newJumlah) >= 0.01;
            $hasValidSpj = $spjDocs->contains(fn (SpjDocument $doc) => $doc->status === 'valid');

            if ($nominalChanged && $hasValidSpj && ! $confirmRevisiSpj) {
                return [
                    'requires_confirmation' => true,
                    'message' => 'Transaksi ini sudah memiliki SPJ berstatus VALID. Mengubah nominal akan otomatis mengubah status SPJ menjadi Perlu Revisi. Lanjutkan?',
                ];
            }

            $updateAttrs = [
                'tanggal' => $validated['tanggal'],
                'uraian' => trim($validated['uraian']),
                'template_spj' => array_key_exists('template_spj', $validated) ? $validated['template_spj'] : $transaksi->template_spj,
                'jumlah' => $newJumlah,
            ];
            if ($hasSshUsageParam) {
                $updateAttrs['ssh_usage'] = $sshUsage;
            }
            $transaksi->update($updateAttrs);

            $this->recalculateRkaLedger($rka);

            $spjAutoRevisi = false;
            if ($nominalChanged && $spjDocs->isNotEmpty()) {
                $autoNote = sprintf(
                    '[Otomatis] Nominal transaksi Kartu Kendali diubah dari Rp %s menjadi Rp %s pada %s. Mohon sesuaikan rincian SPJ.',
                    number_format($oldJumlah, 0, ',', '.'),
                    number_format($newJumlah, 0, ',', '.'),
                    now()->format('d/m/Y')
                );

                foreach ($spjDocs as $doc) {
                    $shouldRevisi = $doc->status === 'valid'
                        || abs((float) $doc->total_bruto - $newJumlah) >= 0.01;

                    if ($shouldRevisi) {
                        $existingNote = trim((string) ($doc->catatan_revisi ?? ''));
                        $doc->update([
                            'status' => 'revisi',
                            'catatan_revisi' => $existingNote !== '' ? ($existingNote . "\n" . $autoNote) : $autoNote,
                        ]);
                        $spjAutoRevisi = true;
                    }
                }

                $latestSpj = $latestSpj?->fresh();
            }

            return [
                'transaksi' => $transaksi->fresh(),
                'rka' => $rka->fresh(),
                'rka_transaksis' => $rka->transaksis()->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get(),
                'spj_auto_revisi' => $spjAutoRevisi,
                'spj_document' => $latestSpj ? [
                    'id' => $latestSpj->id,
                    'transaksi_id' => $latestSpj->transaksi_id,
                    'template_spj' => $latestSpj->template_spj,
                    'status' => $latestSpj->status,
                    'total_bruto' => (float) $latestSpj->total_bruto,
                    'nomor_spj' => $latestSpj->nomor_spj,
                    'catatan_revisi' => $latestSpj->catatan_revisi,
                ] : null,
            ];
        });

        if (! empty($result['requires_confirmation'])) {
            return response()->json([
                'requires_confirmation' => true,
                'message' => $result['message'],
            ], 409);
        }

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $result['transaksi'],
            'rka' => $result['rka'],
            'rka_transaksis' => $result['rka_transaksis'],
            'spj_auto_revisi' => $result['spj_auto_revisi'],
            'spj_document' => $result['spj_document'],
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $confirmDeleteValidSpj = $request->boolean('confirm_delete_valid_spj');

        $result = DB::transaction(function () use ($id, $confirmDeleteValidSpj) {
            $transaksi = TransaksiKartuKendali::lockForUpdate()->findOrFail($id);
            $rka = Rka::lockForUpdate()->findOrFail($transaksi->rka_id);

            $spjDocs = Schema::hasTable('spj_documents')
                ? SpjDocument::where('transaksi_id', $transaksi->id)->lockForUpdate()->get()
                : collect();

            $hasValidSpj = $spjDocs->contains(fn (SpjDocument $doc) => $doc->status === 'valid');

            if ($hasValidSpj && ! $confirmDeleteValidSpj) {
                return [
                    'requires_confirmation' => true,
                    'message' => 'Transaksi ini memiliki SPJ berstatus VALID. Menghapus transaksi akan melepas relasi dan menandai SPJ menjadi Perlu Revisi. Yakin hapus?',
                ];
            }

            $spjAutoRevisi = false;
            if ($spjDocs->isNotEmpty()) {
                $autoNote = sprintf(
                    '[Otomatis] Transaksi Kartu Kendali asal telah dihapus pada %s.',
                    now()->format('d/m/Y')
                );

                foreach ($spjDocs as $doc) {
                    $existingNote = trim((string) ($doc->catatan_revisi ?? ''));
                    $doc->update([
                        'status' => 'revisi',
                        'transaksi_id' => null,
                        'catatan_revisi' => $existingNote !== '' ? ($existingNote . "\n" . $autoNote) : $autoNote,
                    ]);
                    $spjAutoRevisi = true;
                }
            }

            $transaksi->delete();
            $this->recalculateRkaLedger($rka);

            return [
                'rka' => $rka->fresh(),
                'rka_transaksis' => $rka->transaksis()->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get(),
                'spj_auto_revisi' => $spjAutoRevisi,
            ];
        });

        if (! empty($result['requires_confirmation'])) {
            return response()->json([
                'requires_confirmation' => true,
                'message' => $result['message'],
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => $result['spj_auto_revisi']
                ? 'Transaksi dihapus dan dokumen SPJ terkait otomatis ditandai Perlu Revisi.'
                : 'Transaksi berhasil dihapus.',
            'rka' => $result['rka'],
            'rka_transaksis' => $result['rka_transaksis'],
            'spj_auto_revisi' => $result['spj_auto_revisi'],
        ]);
    }

    public function saveSpjDraft(Request $request, $id)
    {
        $validated = $request->validate([
            'template_spj' => 'nullable|string|max:50|in:' . self::VALID_SPJ_TEMPLATES,
            'spj_payload' => 'required|array',
        ], [
            'template_spj.in' => 'Jenis template SPJ tidak valid.',
            'spj_payload.required' => 'Data draft SPJ wajib diisi.',
            'spj_payload.array' => 'Format data draft SPJ tidak valid.',
        ]);

        $transaksi = TransaksiKartuKendali::findOrFail($id);
        $cleanPayload = $this->sanitizeSpjPayload($validated['spj_payload']);

        if (! is_array($cleanPayload)) {
            $cleanPayload = [];
        }

        $cleanPayload['_saved_at'] = now()->toIso8601String();
        if (! empty($validated['template_spj'])) {
            $cleanPayload['_template'] = $validated['template_spj'];
        }

        $updateData = [
            'spj_payload' => $cleanPayload,
        ];

        if (! empty($validated['template_spj'])) {
            $updateData['template_spj'] = $validated['template_spj'];
        }

        $transaksi->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Draft SPJ berhasil disimpan.',
            'data' => $transaksi->fresh(),
        ]);
    }

    public function exportCsv(Request $request)
    {
        $periodeTipe = strtolower(trim((string) $request->input('periode_tipe', 'semua')));
        $triwulan = is_numeric($request->input('triwulan')) ? (int) $request->input('triwulan') : null;
        $bulan = is_numeric($request->input('bulan')) ? (int) $request->input('bulan') : null;

        if (! in_array($periodeTipe, ['semua', 'triwulan', 'bulan'], true)) {
            $periodeTipe = 'semua';
        }

        $periodMonths = null;
        $periodeSuffix = '';
        $periodeLabel = 'Semua Periode';
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        if ($periodeTipe === 'bulan' && $bulan && $bulan >= 1 && $bulan <= 12) {
            $periodMonths = [$bulan];
            $periodeSuffix = 'Bulan_' . str_pad((string) $bulan, 2, '0', STR_PAD_LEFT) . '-';
            $periodeLabel = 'Bulan ' . ($monthNames[$bulan] ?? (string) $bulan);
        } elseif ($periodeTipe === 'triwulan' && $triwulan && $triwulan >= 1 && $triwulan <= 4) {
            $startM = (($triwulan - 1) * 3) + 1;
            $periodMonths = [$startM, $startM + 1, $startM + 2];
            $periodeSuffix = 'TW' . $triwulan . '-';
            $periodeLabel = 'Triwulan ' . ['', 'I', 'II', 'III', 'IV'][$triwulan];
        }

        $query = Rka::query()->withSum(['transaksis' => function ($q) use ($periodMonths) {
            if (is_array($periodMonths) && ! empty($periodMonths)) {
                $q->where(function ($mq) use ($periodMonths) {
                    foreach ($periodMonths as $m) {
                        $mq->orWhereMonth('tanggal', $m);
                    }
                });
            }
        }], 'jumlah');

        $tahun = trim((string) ($request->input('tahun_anggaran') ?? $request->input('tahun') ?? ''));
        $program = trim((string) $request->input('program', ''));
        $kegiatan = trim((string) $request->input('kegiatan', ''));
        $subKegiatan = trim((string) $request->input('sub_kegiatan', ''));
        $rkaId = $request->filled('rka_id') ? $request->integer('rka_id') : null;

        if ($tahun !== '') {
            $query->where('tahun_anggaran', $tahun);
        }
        if ($program !== '') {
            $query->where('program', $program);
        }
        if ($kegiatan !== '') {
            $query->where('kegiatan', $kegiatan);
        }
        if ($subKegiatan !== '') {
            $query->where('sub_kegiatan', $subKegiatan);
        }
        if ($rkaId) {
            $query->where('id', $rkaId);
        }

        $rkas = $query
            ->orderBy('tahun_anggaran', 'desc')
            ->orderBy('program')
            ->orderBy('kegiatan')
            ->orderBy('sub_kegiatan')
            ->orderBy('kode')
            ->get();

        $fileName = 'rekap-kartu-kendali-' . ($tahun !== '' ? $tahun . '-' : '') . $periodeSuffix . now()->format('Ymd-His') . '.csv';
        $isPeriodFiltered = is_array($periodMonths) && ! empty($periodMonths);

        return response()->streamDownload(function () use ($rkas, $isPeriodFiltered, $periodeLabel) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar karakter dan kolom rapi saat dibuka langsung di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No',
                'Tahun Anggaran',
                'Periode',
                'Program',
                'Kegiatan',
                'Sub Kegiatan',
                'Kode Rekening',
                'Nama Rekening',
                'Pagu Murni (Rp)',
                'Pagu (Rp)',
                'Total Realisasi (Rp)',
                'Sisa Saldo (Rp)',
                'Serapan (%)',
            ]);

            $grandPaguMurni = 0.0;
            $grandPagu = 0.0;
            $grandRealisasi = 0.0;
            $grandSisa = 0.0;

            foreach ($rkas as $index => $rka) {
                $pagu = (float) $rka->pagu;
                $paguMurni = $rka->pagu_murni !== null ? (float) $rka->pagu_murni : $pagu;
                if ($isPeriodFiltered) {
                    $realisasi = (float) ($rka->transaksis_sum_jumlah ?? 0.0);
                } else {
                    $realisasi = $rka->transaksis_sum_jumlah !== null
                        ? (float) $rka->transaksis_sum_jumlah
                        : max(0.0, $pagu - (float) $rka->sisa);
                }
                $sisa = max(0.0, $pagu - $realisasi);
                $serapan = $pagu > 0 ? round(min(100.0, ($realisasi / $pagu) * 100), 2) : 0.0;

                $grandPaguMurni += $paguMurni;
                $grandPagu += $pagu;
                $grandRealisasi += $realisasi;
                $grandSisa += $sisa;

                fputcsv($handle, [
                    $index + 1,
                    $rka->tahun_anggaran ?: date('Y'),
                    $periodeLabel,
                    $rka->program ?: '-',
                    $rka->kegiatan ?: '-',
                    $rka->sub_kegiatan ?: '-',
                    $rka->kode,
                    $rka->nama,
                    number_format($paguMurni, 2, '.', ''),
                    number_format($pagu, 2, '.', ''),
                    number_format($realisasi, 2, '.', ''),
                    number_format($sisa, 2, '.', ''),
                    number_format($serapan, 2, '.', '') . '%',
                ]);
            }

            $grandSerapan = $grandPagu > 0
                ? round(min(100.0, ($grandRealisasi / $grandPagu) * 100), 2)
                : 0.0;

            fputcsv($handle, [
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'TOTAL',
                number_format($grandPaguMurni, 2, '.', ''),
                number_format($grandPagu, 2, '.', ''),
                number_format($grandRealisasi, 2, '.', ''),
                number_format($grandSisa, 2, '.', ''),
                number_format($grandSerapan, 2, '.', '') . '%',
            ]);

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function previewPdf(Request $request, SipdRkaPdfParser $parser)
    {
        $request->validate([
            'files' => 'required_without:file|array',
            'files.*' => 'file|mimes:pdf|max:20480',
            'file' => 'required_without:files|file|mimes:pdf|max:20480',
        ], [
            'files.required_without' => 'Harap pilih minimal satu file PDF untuk diproses.',
            'files.*.mimes' => 'Semua file yang diunggah harus berformat PDF.',
            'files.*.max' => 'Ukuran setiap file PDF maksimal 20 MB.',
            'file.required_without' => 'Harap pilih file PDF untuk diproses.',
            'file.mimes' => 'File yang diunggah harus berformat PDF.',
            'file.max' => 'Ukuran file PDF maksimal 20 MB.',
        ]);

        $uploadedFiles = $request->hasFile('files')
            ? $request->file('files')
            : [$request->file('file')];

        $documents = [];
        $records = [];

        foreach ($uploadedFiles as $uploadedFile) {
            $parsed = $parser->parseFile(
                $uploadedFile->getRealPath(),
                $uploadedFile->getClientOriginalName()
            );

            $cleanProgram = $this->cleanHierarchyLabel($parsed['program'] ?? '', 'program');
            $cleanKegiatan = $this->cleanHierarchyLabel($parsed['kegiatan'] ?? '', 'kegiatan');
            $cleanSubKegiatan = $this->cleanHierarchyLabel($parsed['sub_kegiatan'] ?? '', 'sub_kegiatan');

            $documents[] = [
                'file_name' => $parsed['file_name'],
                'tahun_anggaran' => $parsed['tahun_anggaran'],
                'program' => $cleanProgram,
                'kegiatan' => $cleanKegiatan,
                'sub_kegiatan' => $cleanSubKegiatan,
                'sumber_dana' => $parsed['sumber_dana'],
                'format_perubahan' => $parsed['format_perubahan'],
                'accounts_count' => count($parsed['accounts']),
                'total_pagu' => $parsed['total_pagu'],
                'warnings' => $parsed['warnings'],
            ];

            foreach ($parsed['accounts'] as $acc) {
                $acc['program'] = $this->cleanHierarchyLabel($acc['program'] ?? $cleanProgram, 'program');
                $acc['kegiatan'] = $this->cleanHierarchyLabel($acc['kegiatan'] ?? $cleanKegiatan, 'kegiatan');
                $acc['sub_kegiatan'] = $this->cleanHierarchyLabel($acc['sub_kegiatan'] ?? $cleanSubKegiatan, 'sub_kegiatan');
                $acc['nama'] = $parser->cleanAccountName((string) ($acc['nama'] ?? ''));

                $existing = Rka::where('sub_kegiatan', $acc['sub_kegiatan'])
                    ->where('kode', $acc['kode'])
                    ->first();

                $existingRealisasi = $existing ? (float) $existing->transaksis()->sum('jumlah') : 0.0;
                $acc['exists_in_db'] = (bool) $existing;
                $acc['existing_pagu'] = $existing ? (float) $existing->pagu : null;
                $acc['existing_realisasi'] = $existingRealisasi;
                $acc['projected_sisa'] = max(0.0, (float) $acc['pagu'] - $existingRealisasi);
                $acc['source_file'] = $parsed['file_name'];

                $records[] = $acc;
            }
        }

        return response()->json([
            'success' => true,
            'documents' => $documents,
            'records' => $records,
            'summary' => [
                'files_count' => count($documents),
                'records_count' => count($records),
                'total_pagu' => array_reduce($records, fn (float $sum, array $r) => $sum + (float) $r['pagu'], 0.0),
            ],
        ]);
    }

    public function importRka(Request $request, SipdRkaPdfParser $parser)
    {
        $validated = $request->validate([
            'records' => 'required|array|min:1',
            'records.*.tahun_anggaran' => 'nullable|string|max:4',
            'records.*.program' => 'required|string|max:500',
            'records.*.kegiatan' => 'required|string|max:500',
            'records.*.sub_kegiatan' => 'required|string|max:500',
            'records.*.sumber_dana' => 'nullable|string|max:255',
            'records.*.kode' => 'required|string|max:50',
            'records.*.nama' => 'required|string|max:500',
            'records.*.pagu' => 'required|numeric|min:0',
            'records.*.rincian_items' => 'nullable|array',
        ], [
            'records.required' => 'Tidak ada data rekening RKA yang dipilih untuk diimpor.',
            'records.min' => 'Pilih minimal satu rekening RKA untuk diimpor.',
            'records.*.program.required' => 'Nama Program pada data impor wajib diisi.',
            'records.*.kegiatan.required' => 'Nama Kegiatan pada data impor wajib diisi.',
            'records.*.sub_kegiatan.required' => 'Nama Sub Kegiatan pada data impor wajib diisi.',
            'records.*.kode.required' => 'Kode Rekening pada data impor wajib diisi.',
            'records.*.nama.required' => 'Nama Rekening pada data impor wajib diisi.',
            'records.*.pagu.required' => 'Pagu Anggaran pada data impor wajib diisi.',
            'records.*.pagu.numeric' => 'Pagu Anggaran harus berupa angka.',
            'records.*.pagu.min' => 'Pagu Anggaran tidak boleh bernilai negatif.',
        ]);

        $cleanedRecords = array_map(function (array $rec) use ($parser) {
            $rec['program'] = $this->cleanHierarchyLabel($rec['program'], 'program');
            $rec['kegiatan'] = $this->cleanHierarchyLabel($rec['kegiatan'], 'kegiatan');
            $rec['sub_kegiatan'] = $this->cleanHierarchyLabel($rec['sub_kegiatan'], 'sub_kegiatan');
            $rec['kode'] = trim($rec['kode']);
            $rec['nama'] = $parser->cleanAccountName($rec['nama']);

            return $rec;
        }, $validated['records']);

        $summary = $parser->commitImport($cleanedRecords);

        return response()->json([
            'success' => true,
            'message' => "Impor selesai: {$summary['created']} rekening baru ditambahkan, {$summary['updated']} rekening diperbarui.",
            'summary' => $summary,
            'rkas' => Rka::orderBy('tahun_anggaran', 'desc')
                ->orderBy('kegiatan')
                ->orderBy('sub_kegiatan')
                ->orderBy('kode')
                ->get(),
        ]);
    }

    public function storeRka(Request $request, SipdRkaPdfParser $parser)
    {
        $validated = $request->validate($this->rkaValidationRules(), $this->rkaValidationMessages());

        $result = DB::transaction(function () use ($validated, $parser) {
            $subKegiatan = $this->cleanHierarchyLabel($validated['sub_kegiatan'], 'sub_kegiatan');
            $kode = trim($validated['kode']);

            $exists = Rka::where('sub_kegiatan', $subKegiatan)
                ->where('kode', $kode)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                return ['error' => 'Kode rekening pada sub kegiatan tersebut sudah terdaftar di Master RKA.'];
            }

            $pagu = round((float) $validated['pagu'], 2);

            $rka = Rka::create([
                'tahun_anggaran' => trim((string) ($validated['tahun_anggaran'] ?? '2026')) ?: '2026',
                'program' => $this->cleanHierarchyLabel($validated['program'], 'program'),
                'kegiatan' => $this->cleanHierarchyLabel($validated['kegiatan'], 'kegiatan'),
                'sub_kegiatan' => $subKegiatan,
                'sumber_dana' => isset($validated['sumber_dana']) && trim($validated['sumber_dana']) !== '' ? trim($validated['sumber_dana']) : null,
                'kode' => $kode,
                'nama' => $parser->cleanAccountName($validated['nama']),
                'rincian_items' => [],
                'pagu' => $pagu,
                'pagu_murni' => $pagu,
                'pagu_history' => [[
                    'tanggal' => now()->toDateTimeString(),
                    'sumber' => 'Input Manual RKA',
                    'pagu_sebelum' => 0.0,
                    'pagu_sesudah' => $pagu,
                    'selisih' => $pagu,
                    'keterangan' => 'Pagu Awal Input Manual',
                ]],
                'sisa' => $pagu,
            ]);

            return ['rka' => $rka];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $result['rka'],
            'message' => 'Data RKA berhasil ditambahkan.',
        ]);
    }

    public function updateRka(Request $request, Rka $rka, SipdRkaPdfParser $parser)
    {
        $validated = $request->validate($this->rkaValidationRules(), $this->rkaValidationMessages());

        $result = DB::transaction(function () use ($rka, $validated, $parser) {
            $lockedRka = Rka::lockForUpdate()->findOrFail($rka->id);
            $subKegiatan = $this->cleanHierarchyLabel($validated['sub_kegiatan'], 'sub_kegiatan');
            $kode = trim($validated['kode']);

            $duplicate = Rka::where('sub_kegiatan', $subKegiatan)
                ->where('kode', $kode)
                ->where('id', '!=', $lockedRka->id)
                ->lockForUpdate()
                ->exists();

            if ($duplicate) {
                return ['error' => 'Kode rekening pada sub kegiatan tersebut sudah terdaftar pada data RKA lain.'];
            }

            $totalRealisasi = (float) $lockedRka->transaksis()->lockForUpdate()->sum('jumlah');
            $newPagu = round((float) $validated['pagu'], 2);

            if ($newPagu < $totalRealisasi) {
                return [
                    'error' => 'Pagu baru (Rp ' . number_format($newPagu, 0, ',', '.') . ') tidak boleh lebih kecil dari total realisasi yang sudah ada (Rp ' . number_format($totalRealisasi, 0, ',', '.') . ').',
                ];
            }

            $oldPagu = round((float) $lockedRka->pagu, 2);
            $paguMurni = $lockedRka->pagu_murni !== null
                ? round((float) $lockedRka->pagu_murni, 2)
                : $oldPagu;
            $history = is_array($lockedRka->pagu_history) ? $lockedRka->pagu_history : [];

            if (abs($oldPagu - $newPagu) >= 0.01) {
                $selisih = round($newPagu - $oldPagu, 2);
                $history[] = [
                    'tanggal' => now()->toDateTimeString(),
                    'sumber' => 'Edit Manual Master RKA',
                    'pagu_sebelum' => $oldPagu,
                    'pagu_sesudah' => $newPagu,
                    'selisih' => $selisih,
                    'keterangan' => $newPagu > $oldPagu ? 'Penambahan Pagu' : 'Pengurangan / Efisiensi Pagu',
                ];
            }

            $lockedRka->update([
                'tahun_anggaran' => trim((string) ($validated['tahun_anggaran'] ?? '2026')) ?: '2026',
                'program' => $this->cleanHierarchyLabel($validated['program'], 'program'),
                'kegiatan' => $this->cleanHierarchyLabel($validated['kegiatan'], 'kegiatan'),
                'sub_kegiatan' => $subKegiatan,
                'sumber_dana' => isset($validated['sumber_dana']) && trim($validated['sumber_dana']) !== '' ? trim($validated['sumber_dana']) : null,
                'kode' => $kode,
                'nama' => $parser->cleanAccountName($validated['nama']),
                'pagu' => $newPagu,
                'pagu_murni' => $paguMurni,
                'pagu_history' => $history,
            ]);

            $this->recalculateRkaLedger($lockedRka);

            return [
                'rka' => $lockedRka->fresh(),
                'rka_transaksis' => $lockedRka->transaksis()->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get(),
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $result['rka'],
            'rka_transaksis' => $result['rka_transaksis'],
            'message' => 'Data RKA berhasil diperbarui.',
        ]);
    }

    public function destroyRka(Request $request, Rka $rka)
    {
        $force = $request->boolean('force');

        $result = DB::transaction(function () use ($rka, $force) {
            $lockedRka = Rka::lockForUpdate()->findOrFail($rka->id);
            $trxCount = $lockedRka->transaksis()->lockForUpdate()->count();

            if ($trxCount > 0 && ! $force) {
                return [
                    'error' => "Rekening ini masih memiliki {$trxCount} transaksi. Konfirmasi hapus paksa untuk menghapus semuanya.",
                ];
            }

            $lockedRka->transaksis()->delete();
            $lockedRka->delete();

            return ['trxCount' => $trxCount];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        $trxCount = $result['trxCount'];

        return response()->json([
            'success' => true,
            'message' => $trxCount > 0
                ? "RKA beserta {$trxCount} transaksi terkait berhasil dihapus."
                : 'RKA berhasil dihapus.',
        ]);
    }

    public function destroySelectedRka(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:rkas,id',
            'force' => 'nullable|boolean',
        ], [
            'ids.required' => 'Pilih minimal satu data RKA untuk dihapus.',
            'ids.array' => 'Format daftar RKA yang dipilih tidak valid.',
            'ids.min' => 'Pilih minimal satu data RKA untuk dihapus.',
            'ids.*.integer' => 'ID RKA tidak valid.',
            'ids.*.exists' => 'Salah satu data RKA yang dipilih tidak ditemukan.',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $force = $request->boolean('force');

        $result = DB::transaction(function () use ($ids, $force) {
            $lockedRkas = Rka::whereIn('id', $ids)->lockForUpdate()->get();
            $lockedIds = $lockedRkas->pluck('id')->all();

            if (empty($lockedIds)) {
                return ['error' => 'Data RKA yang dipilih tidak ditemukan.'];
            }

            $trxCount = TransaksiKartuKendali::whereIn('rka_id', $lockedIds)
                ->lockForUpdate()
                ->count();

            if ($trxCount > 0 && ! $force) {
                return [
                    'error' => count($lockedIds) . " rekening terpilih masih memiliki {$trxCount} transaksi. Konfirmasi penghapusan paksa untuk menghapus semuanya.",
                ];
            }

            TransaksiKartuKendali::whereIn('rka_id', $lockedIds)->delete();
            Rka::whereIn('id', $lockedIds)->delete();

            return [
                'deleted_ids' => $lockedIds,
                'rka_count' => count($lockedIds),
                'trx_count' => $trxCount,
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        $rkaCount = $result['rka_count'];
        $trxCount = $result['trx_count'];

        return response()->json([
            'success' => true,
            'deleted_ids' => $result['deleted_ids'],
            'message' => $trxCount > 0
                ? "{$rkaCount} data RKA terpilih beserta {$trxCount} transaksi terkait berhasil dihapus."
                : "{$rkaCount} data RKA terpilih berhasil dihapus.",
        ]);
    }

    public function destroyAllRka()
    {
        abort_unless(
            auth()->check() && auth()->user()->canAny(['kelola kartu kendali', 'import rka sipd']),
            403,
            'Anda tidak memiliki izin untuk menghapus data RKA.'
        );

        $result = DB::transaction(function () {
            $lockedRkas = Rka::lockForUpdate()->get();
            $rkaCount = $lockedRkas->count();

            if ($rkaCount === 0) {
                return ['error' => 'Tidak ada data RKA untuk dihapus.'];
            }

            $trxCount = TransaksiKartuKendali::lockForUpdate()->count();
            TransaksiKartuKendali::query()->delete();
            Rka::query()->delete();

            return [
                'rkaCount' => $rkaCount,
                'trxCount' => $trxCount,
            ];
        });

        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error'],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Semua ({$result['rkaCount']}) data RKA beserta {$result['trxCount']} transaksi terkait berhasil dihapus.",
        ]);
    }

    private function rkaValidationRules(): array
    {
        return [
            'tahun_anggaran' => 'nullable|string|max:4',
            'program' => 'required|string|max:500',
            'kegiatan' => 'required|string|max:500',
            'sub_kegiatan' => 'required|string|max:500',
            'sumber_dana' => 'nullable|string|max:255',
            'kode' => 'required|string|max:50',
            'nama' => 'required|string|max:500',
            'pagu' => 'required|numeric|min:0',
        ];
    }

    private function rkaValidationMessages(): array
    {
        return [
            'tahun_anggaran.max' => 'Tahun Anggaran maksimal 4 karakter.',
            'program.required' => 'Nama Program wajib diisi.',
            'program.max' => 'Nama Program maksimal 500 karakter.',
            'kegiatan.required' => 'Nama Kegiatan wajib diisi.',
            'kegiatan.max' => 'Nama Kegiatan maksimal 500 karakter.',
            'sub_kegiatan.required' => 'Nama Sub Kegiatan wajib diisi.',
            'sub_kegiatan.max' => 'Nama Sub Kegiatan maksimal 500 karakter.',
            'sumber_dana.max' => 'Sumber Dana maksimal 255 karakter.',
            'kode.required' => 'Kode Rekening wajib diisi.',
            'kode.max' => 'Kode Rekening maksimal 50 karakter.',
            'nama.required' => 'Nama Rekening wajib diisi.',
            'nama.max' => 'Nama Rekening maksimal 500 karakter.',
            'pagu.required' => 'Pagu Anggaran wajib diisi.',
            'pagu.numeric' => 'Pagu Anggaran harus berupa angka.',
            'pagu.min' => 'Pagu Anggaran tidak boleh bernilai negatif.',
        ];
    }

    /**
     * Clean Program, Kegiatan, and Sub Kegiatan labels so trailing SIPD table columns
     * (e.g. SPM, Jenis Layanan, Sumber Pendanaan, Lokasi, Keluaran) are never included.
     */
    private function cleanHierarchyLabel(?string $value, string $type): string
    {
        $clean = preg_replace('/(\d)\s*\.\s*(\d)/', '$1.$2', (string) $value);
        $clean = preg_replace('/\s+/', ' ', trim($clean));

        if ($clean === '') {
            return '';
        }

        if ($type === 'program') {
            $clean = preg_split(
                '/\b(?:Kegiatan|Sub\s*Kegiatan|SPM|Jenis\s*Layanan|Sumber\s*(?:Pendanaan|Dana)|Lokasi|Waktu\s*Pelaksanaan|Kelompok\s*Sasaran|Alokasi\s*20\d{2})\b/i',
                $clean
            )[0];
        } elseif ($type === 'kegiatan') {
            $clean = preg_split(
                '/\b(?:Sub\s*Kegiatan|SPM|Jenis\s*Layanan|Sumber\s*(?:Pendanaan|Dana)|Lokasi|Waktu\s*Pelaksanaan|Kelompok\s*Sasaran|Alokasi\s*20\d{2})\b/i',
                $clean
            )[0];
        } elseif ($type === 'sub_kegiatan') {
            $clean = preg_split(
                '/\b(?:SPM|Jenis\s*Layanan|Sumber\s*(?:Pendanaan|Dana)|Lokasi|Keluaran\s*Sub\s*Kegiatan|Keluaran|Waktu\s*Pelaksanaan|Keterangan|Kelompok\s*Sasaran|Alokasi\s*20\d{2}|PENDAPATAN\s*ASLI\s*DAERAH|DANA\s*TRANSFER|Semua\s*Kota\/Kab|Januari\s*s\.d)\b/i',
                $clean
            )[0];
            $clean = (string) preg_replace('/\b([\p{L}\p{N}]+)(?:\s+\1)+\b/iu', '$1', $clean);
        }

        return preg_replace('/\s+/', ' ', trim($clean, " \t\n\r\0\x0B|-:"));
    }

    /**
     * Recursively strip base64 image blobs so spj_payload JSON stays compact in database.
     */
    private function sanitizeSpjPayload(mixed $value): mixed
    {
        if (is_array($value)) {
            $sanitized = [];
            foreach ($value as $key => $item) {
                if (is_string($key) && preg_match('/^(?:foto|fotos|fotoPreviews|lampiranFoto|buktiFoto|dokumentasiFotos|images?|base64)$/i', $key)) {
                    continue;
                }

                $cleaned = $this->sanitizeSpjPayload($item);
                if ($cleaned !== '__STRIPPED_BINARY__') {
                    $sanitized[$key] = $cleaned;
                }
            }

            return $sanitized;
        }

        if (is_string($value)) {
            $trimmed = ltrim($value);
            if (str_starts_with($trimmed, 'data:image/') || str_starts_with($trimmed, 'data:application/')) {
                return '__STRIPPED_BINARY__';
            }
        }

        return $value;
    }

    /**
     * Recalculate chronological sisa_akhir for every transaction and sync Rka::sisa.
     */
    private function recalculateRkaLedger(Rka $rka): void
    {
        $runningBalance = (float) $rka->pagu;

        $transaksis = $rka->transaksis()
            ->orderBy('tanggal', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        foreach ($transaksis as $trx) {
            $runningBalance -= (float) $trx->jumlah;
            if ((float) $trx->sisa_akhir !== $runningBalance) {
                $trx->update(['sisa_akhir' => $runningBalance]);
            }
        }

        $rka->sisa = max(0.0, $runningBalance);
        $rka->save();
    }

    private function normalizeSshUsage(?array $items): ?array
    {
        if (! is_array($items) || empty($items)) {
            return null;
        }

        $clean = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $uraian = trim((string) ($item['uraian'] ?? ''));
            $volume = round(max(0.0, (float) ($item['volume'] ?? 0)), 4);
            if ($uraian === '' || $volume <= 0) {
                continue;
            }
            $hargaSatuan = round(max(0.0, (float) ($item['harga_satuan'] ?? 0)), 2);
            $subtotal = isset($item['subtotal']) && is_numeric($item['subtotal'])
                ? round(max(0.0, (float) $item['subtotal']), 2)
                : round($volume * $hargaSatuan, 2);

            $clean[] = [
                'item_index' => isset($item['item_index']) && is_numeric($item['item_index']) ? (int) $item['item_index'] : null,
                'uraian' => mb_substr($uraian, 0, 500),
                'spesifikasi' => isset($item['spesifikasi']) ? mb_substr(trim((string) $item['spesifikasi']), 0, 500) : '',
                'satuan' => isset($item['satuan']) ? mb_substr(trim((string) $item['satuan']), 0, 100) : '',
                'volume' => $volume,
                'harga_satuan' => $hargaSatuan,
                'subtotal' => $subtotal,
            ];
        }

        return empty($clean) ? null : $clean;
    }

    private function loadDefaultPejabatPresets(): array
    {
        $fallback = [
            'pa' => [
                'nama' => 'Dr. H. MEIDY HARRIS PRAYOGA, S.E., M.E., CGRE.',
                'pangkat' => 'Pembina Tingkat I / IV/b',
                'nip' => '198405222008031001',
            ],
            'pptk' => [
                'nama' => 'SITI NUR AZIZAH, S.Kom.',
                'pangkat' => '',
                'nip' => '198501122009042004',
            ],
            'bendahara' => [
                'nama' => 'MUHAMMAD SYAHDANI, S.Ak.',
                'pangkat' => '',
                'nip' => '197509012009011006',
            ],
        ];

        try {
            $pejabats = PejabatSpj::where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('nama')
                ->get(['id', 'peran', 'nama', 'pangkat_golongan', 'nip', 'is_default']);
        } catch (\Throwable) {
            return $fallback;
        }

        $presets = [];
        foreach (['pa', 'pptk', 'bendahara'] as $peran) {
            $chosen = $pejabats->first(fn ($p) => $p->peran === $peran && (bool) $p->is_default)
                ?? $pejabats->first(fn ($p) => $p->peran === $peran);

            $presets[$peran] = $chosen
                ? [
                    'nama' => (string) $chosen->nama,
                    'pangkat' => (string) ($chosen->pangkat_golongan ?? ''),
                    'nip' => (string) ($chosen->nip ?? ''),
                ]
                : $fallback[$peran];
        }

        return $presets;
    }
}
