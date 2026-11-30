<?php

namespace App\Http\Controllers;

use App\Models\Rka;
use App\Models\TransaksiKartuKendali;
use App\Services\SipdRkaPdfParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KartuKendaliController extends Controller
{
    public function index()
    {
        $rkas = Rka::orderBy('tahun_anggaran', 'desc')
            ->orderBy('kegiatan')
            ->orderBy('sub_kegiatan')
            ->orderBy('kode')
            ->get();

        $transaksis = TransaksiKartuKendali::orderBy('tanggal', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return view('kartu_kendali.index', compact('rkas', 'transaksis'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required_without:rka_id|integer|exists:rkas,id',
            'rka_id' => 'required_without:id|integer|exists:rkas,id',
            'kode' => 'nullable|string|max:50',
            'tanggal' => 'required|date',
            'uraian' => 'required|string|max:1000',
            'jumlah' => 'required|numeric|min:1',
        ]);

        $rkaId = $validated['rka_id'] ?? $validated['id'];

        $result = DB::transaction(function () use ($rkaId, $validated) {
            $rka = Rka::lockForUpdate()->findOrFail($rkaId);
            $totalTerpakai = (float) $rka->transaksis()->lockForUpdate()->sum('jumlah');
            $availableSisa = max(0.0, (float) $rka->pagu - $totalTerpakai);

            if ((float) $validated['jumlah'] > $availableSisa) {
                return ['error' => 'Saldo tidak mencukupi! Sisa saldo rekening: Rp ' . number_format($availableSisa, 0, ',', '.')];
            }

            $transaksi = TransaksiKartuKendali::create([
                'rka_id' => $rka->id,
                'tanggal' => $validated['tanggal'],
                'kode' => $validated['kode'] ?: $rka->kode,
                'uraian' => $validated['uraian'],
                'jumlah' => $validated['jumlah'],
                'sisa_akhir' => $availableSisa - (float) $validated['jumlah'],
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
            'jumlah' => 'required|numeric|min:1',
        ]);

        $result = DB::transaction(function () use ($id, $validated) {
            $transaksi = TransaksiKartuKendali::lockForUpdate()->findOrFail($id);
            $rka = Rka::lockForUpdate()->findOrFail($transaksi->rka_id);

            $otherTerpakai = (float) $rka->transaksis()
                ->where('id', '!=', $transaksi->id)
                ->lockForUpdate()
                ->sum('jumlah');

            $availableBalance = max(0.0, (float) $rka->pagu - $otherTerpakai);

            if ((float) $validated['jumlah'] > $availableBalance) {
                return ['error' => 'Saldo tidak mencukupi untuk perubahan ini! Maksimal: Rp ' . number_format($availableBalance, 0, ',', '.')];
            }

            $transaksi->update([
                'tanggal' => $validated['tanggal'],
                'uraian' => $validated['uraian'],
                'jumlah' => $validated['jumlah'],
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

    public function destroy($id)
    {
        $rka = DB::transaction(function () use ($id) {
            $transaksi = TransaksiKartuKendali::lockForUpdate()->findOrFail($id);
            $rka = Rka::lockForUpdate()->findOrFail($transaksi->rka_id);

            $transaksi->delete();
            $this->recalculateRkaLedger($rka);

            return [
                'rka' => $rka->fresh(),
                'rka_transaksis' => $rka->transaksis()->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil dihapus.',
            'rka' => $rka['rka'],
            'rka_transaksis' => $rka['rka_transaksis'],
        ]);
    }

    public function previewPdf(Request $request, SipdRkaPdfParser $parser)
    {
        $request->validate([
            'files' => 'required_without:file|array',
            'files.*' => 'file|mimes:pdf|max:20480',
            'file' => 'required_without:files|file|mimes:pdf|max:20480',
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
            $documents[] = [
                'file_name' => $parsed['file_name'],
                'tahun_anggaran' => $parsed['tahun_anggaran'],
                'program' => $parsed['program'],
                'kegiatan' => $parsed['kegiatan'],
                'sub_kegiatan' => $parsed['sub_kegiatan'],
                'sumber_dana' => $parsed['sumber_dana'],
                'format_perubahan' => $parsed['format_perubahan'],
                'accounts_count' => count($parsed['accounts']),
                'total_pagu' => $parsed['total_pagu'],
                'warnings' => $parsed['warnings'],
            ];

            foreach ($parsed['accounts'] as $acc) {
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
        ]);

        $summary = $parser->commitImport($validated['records']);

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

    public function storeRka(Request $request)
    {
        $validated = $request->validate([
            'tahun_anggaran' => 'nullable|string|max:4',
            'program' => 'required|string|max:500',
            'kegiatan' => 'required|string|max:500',
            'sub_kegiatan' => 'required|string|max:500',
            'sumber_dana' => 'nullable|string|max:255',
            'kode' => 'required|string|max:50',
            'nama' => 'required|string|max:500',
            'pagu' => 'required|numeric|min:0',
        ]);

        $result = DB::transaction(function () use ($validated) {
            $exists = Rka::where('sub_kegiatan', trim($validated['sub_kegiatan']))
                ->where('kode', trim($validated['kode']))
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                return ['error' => 'Kode rekening pada sub kegiatan tersebut sudah terdaftar di Master RKA.'];
            }

            $pagu = round((float) $validated['pagu'], 2);

            $rka = Rka::create([
                'tahun_anggaran' => trim((string) ($validated['tahun_anggaran'] ?? '2026')) ?: '2026',
                'program' => trim($validated['program']),
                'kegiatan' => trim($validated['kegiatan']),
                'sub_kegiatan' => trim($validated['sub_kegiatan']),
                'sumber_dana' => isset($validated['sumber_dana']) && trim($validated['sumber_dana']) !== '' ? trim($validated['sumber_dana']) : null,
                'kode' => trim($validated['kode']),
                'nama' => trim($validated['nama']),
                'rincian_items' => [],
                'pagu' => $pagu,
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

    public function destroyRka(Request $request, Rka $rka)
    {
    $trxCount = TransaksiKartuKendali::where('rka_id', $rka->id)->count();

    if ($trxCount > 0 && ! $request->boolean('force')) {
        return response()->json([
            'message' => "Rekening ini masih memiliki {$trxCount} transaksi. Konfirmasi hapus paksa untuk menghapus semuanya.",
        ], 422);
    }

    DB::transaction(function () use ($rka) {
        TransaksiKartuKendali::where('rka_id', $rka->id)->delete();
        $rka->delete();
    });

    return response()->json([
        'message' => $trxCount > 0
            ? "RKA beserta {$trxCount} transaksi terkait berhasil dihapus."
            : 'RKA berhasil dihapus.',
    ]);
    }

    public function destroyAllRka()
    {
    abort_unless(
        auth()->check() && auth()->user()->canAny(['kelola kartu kendali', 'import rka sipd']),
        403,
        'Anda tidak memiliki izin untuk menghapus data RKA.'
    );

    $rkaCount = Rka::count();
    $trxCount = TransaksiKartuKendali::count();

    if ($rkaCount === 0) {
        return response()->json([
            'message' => 'Tidak ada data RKA untuk dihapus.',
        ], 422);
    }

    DB::transaction(function () {
        TransaksiKartuKendali::query()->delete();
        Rka::query()->delete();
    });

    return response()->json([
        'message' => "Semua ({$rkaCount}) data RKA beserta {$trxCount} transaksi terkait berhasil dihapus.",
    ]);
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
}
