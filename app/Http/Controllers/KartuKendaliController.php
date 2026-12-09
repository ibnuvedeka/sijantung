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
                'uraian' => trim($validated['uraian']),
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
            'jumlah' => 'required|numeric|min:1',
        ], [
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'tanggal.date' => 'Format tanggal transaksi tidak valid.',
            'uraian.required' => 'Uraian belanja wajib diisi.',
            'uraian.max' => 'Uraian belanja maksimal 1.000 karakter.',
            'jumlah.required' => 'Nominal transaksi wajib diisi.',
            'jumlah.numeric' => 'Nominal transaksi harus berupa angka.',
            'jumlah.min' => 'Nominal transaksi minimal Rp 1.',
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
                'uraian' => trim($validated['uraian']),
                'jumlah' => round((float) $validated['jumlah'], 2),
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
                $accProgram = $this->cleanHierarchyLabel($acc['program'] ?? '', 'program');
                $accKegiatan = $this->cleanHierarchyLabel($acc['kegiatan'] ?? '', 'kegiatan');
                $accSubKegiatan = $this->cleanHierarchyLabel($acc['sub_kegiatan'] ?? '', 'sub_kegiatan');

                $acc['program'] = $accProgram !== '' ? $accProgram : $cleanProgram;
                $acc['kegiatan'] = $accKegiatan !== '' ? $accKegiatan : $cleanKegiatan;
                $acc['sub_kegiatan'] = $accSubKegiatan !== '' ? $accSubKegiatan : $cleanSubKegiatan;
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
            'records.*.tahun_anggaran.max' => 'Tahun Anggaran pada baris ke-:position maksimal 4 karakter.',
            'records.*.program.required' => 'Nama Program pada baris ke-:position wajib diisi.',
            'records.*.program.max' => 'Nama Program pada baris ke-:position maksimal 500 karakter.',
            'records.*.kegiatan.required' => 'Nama Kegiatan pada baris ke-:position wajib diisi.',
            'records.*.kegiatan.max' => 'Nama Kegiatan pada baris ke-:position maksimal 500 karakter.',
            'records.*.sub_kegiatan.required' => 'Nama Sub Kegiatan pada baris ke-:position wajib diisi.',
            'records.*.sub_kegiatan.max' => 'Nama Sub Kegiatan pada baris ke-:position maksimal 500 karakter.',
            'records.*.sumber_dana.max' => 'Sumber Dana pada baris ke-:position maksimal 255 karakter.',
            'records.*.kode.required' => 'Kode Rekening pada baris ke-:position wajib diisi.',
            'records.*.kode.max' => 'Kode Rekening pada baris ke-:position maksimal 50 karakter.',
            'records.*.nama.required' => 'Nama Rekening pada baris ke-:position wajib diisi.',
            'records.*.nama.max' => 'Nama Rekening pada baris ke-:position maksimal 500 karakter.',
            'records.*.pagu.required' => 'Pagu Anggaran pada baris ke-:position wajib diisi.',
            'records.*.pagu.numeric' => 'Pagu Anggaran pada baris ke-:position harus berupa angka.',
            'records.*.pagu.min' => 'Pagu Anggaran pada baris ke-:position tidak boleh bernilai negatif.',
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

            $lockedRka->update([
                'tahun_anggaran' => trim((string) ($validated['tahun_anggaran'] ?? '2026')) ?: '2026',
                'program' => $this->cleanHierarchyLabel($validated['program'], 'program'),
                'kegiatan' => $this->cleanHierarchyLabel($validated['kegiatan'], 'kegiatan'),
                'sub_kegiatan' => $subKegiatan,
                'sumber_dana' => isset($validated['sumber_dana']) && trim($validated['sumber_dana']) !== '' ? trim($validated['sumber_dana']) : null,
                'kode' => $kode,
                'nama' => $parser->cleanAccountName($validated['nama']),
                'pagu' => $newPagu,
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
        $clean = preg_replace('/\s+/', ' ', trim($clean, " \t\n\r\0\x0B|-:"));

        if ($clean === '') {
            return '';
        }

        // Satukan pemisah ':' atau '|' setelah kode rekening agar tidak memotong judul yang sah
        $clean = (string) preg_replace(
            '/^(\d{1,2}\.\d{2}\.\d{2}(?:\.\d{1,2}\.\d{2}(?:\.\d{4,5})?)?)\s*[:|]+\s*/',
            '$1 ',
            $clean
        );

        $commonStopPattern = '\s*:\s*Rp\.?|\bRp\.?\s*\d|\b(?:SPM|Jenis\s*Layanan|Sumber\s*(?:Pendanaan|Dana)|Lokasi|Waktu\s*Pelaksanaan|Kelompok\s*Sasaran|Alokasi\s*20\d{2}|Alokasi\s*:|Indikator|Tol[ao]k\s+Ukur|Keluaran\s*Sub\s*Kegiatan|Rincian\s+Anggaran)\b';

        if ($type === 'program') {
            $clean = preg_split(
                '/(?:' . $commonStopPattern . '|\s*:|\b(?:Sebelum|Sesudah|Capaian\s+Program|Masukan|Keluaran|Hasil|Target\s+Kinerja|Dana\s+yang\s+dibutuhkan|Jumlah\s+Anggaran|Kegiatan(?:\s*:|\s+\d{1,2}\.\d{2})|Sub\s*Kegiatan(?:\s*:|\s+\d{1,2}\.\d{2}))\b)/i',
                $clean
            )[0];
        } elseif ($type === 'kegiatan') {
            $clean = preg_split(
                '/(?:' . $commonStopPattern . '|\b(?:Sebelum|Sesudah|Capaian\s+Program|Masukan|Keluaran|Hasil|Target\s+Kinerja|Dana\s+yang\s+dibutuhkan|Jumlah\s+Anggaran|Sub\s*Kegiatan(?:\s*:|\s+\d{1,2}\.\d{2}))\b)/i',
                $clean
            )[0];
        } elseif ($type === 'sub_kegiatan') {
            $clean = preg_split(
                '/(?:' . $commonStopPattern . '|\b(?:Keterangan|PENDAPATAN\s*ASLI\s*DAERAH|DANA\s*TRANSFER|Semua\s*Kota\/Kab|Januari\s*s\.d)\b)/i',
                $clean
            )[0];
        }

        return preg_replace('/\s+/', ' ', trim((string) $clean, " \t\n\r\0\x0B|-:"));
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
