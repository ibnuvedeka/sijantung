<?php

namespace App\Http\Controllers;

use App\Models\Rka;
use App\Models\SpjDocument;
use App\Models\TransaksiKartuKendali;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpjDocumentController extends Controller
{
    public function save(Request $request): JsonResponse
    {
        // Normalisasi ID non-numerik (mis. preset_makan_minum) menjadi null sebelum validasi
        $request->merge([
            'spj_id' => is_numeric($request->input('spj_id')) ? (int) $request->input('spj_id') : null,
            'transaksi_id' => is_numeric($request->input('transaksi_id')) ? (int) $request->input('transaksi_id') : null,
            'rka_id' => is_numeric($request->input('rka_id')) ? (int) $request->input('rka_id') : null,
        ]);

        $validTemplates = implode(',', array_keys(SpjDocument::TEMPLATE_ROUTES));
        $validStatuses = implode(',', SpjDocument::VALID_STATUSES);

        $validated = $request->validate([
            'spj_id' => 'nullable|integer|exists:spj_documents,id',
            'transaksi_id' => 'nullable|integer|exists:transaksi_kartu_kendalis,id',
            'rka_id' => 'nullable|integer|exists:rkas,id',
            'template_spj' => 'required|string|max:50|in:' . $validTemplates,
            'nomor_spj' => 'nullable|string|max:150',
            'nomor_bku' => 'nullable|string|max:100',
            'tanggal_spj' => 'nullable|date',
            'kode_rekening' => 'nullable|string|max:50',
            'sub_kegiatan' => 'nullable|string|max:500',
            'perihal' => 'nullable|string|max:2000',
            'nama_penerima' => 'nullable|string|max:255',
            'total_bruto' => 'nullable|numeric|min:0',
            'total_pajak' => 'nullable|numeric|min:0',
            'rincian_pajak' => 'nullable|array',
            'rincian_pajak.pph21' => 'nullable|numeric|min:0',
            'rincian_pajak.pph22' => 'nullable|numeric|min:0',
            'rincian_pajak.pph23' => 'nullable|numeric|min:0',
            'rincian_pajak.ppn' => 'nullable|numeric|min:0',
            'rincian_pajak.pb1' => 'nullable|numeric|min:0',
            'total_bersih' => 'nullable|numeric|min:0',
            'status' => 'nullable|string|in:' . $validStatuses,
            'payload' => 'required|array',
        ], [
            'template_spj.required' => 'Jenis template SPJ wajib diisi.',
            'template_spj.in' => 'Jenis template SPJ tidak valid.',
            'payload.required' => 'Data isian SPJ wajib dikirim.',
            'payload.array' => 'Format data isian SPJ tidak valid.',
        ]);

        $cleanPayload = $this->sanitizePayload($validated['payload']);
        if (! is_array($cleanPayload)) {
            $cleanPayload = [];
        }
        $cleanPayload['_saved_at'] = now()->toIso8601String();
        $cleanPayload['_template'] = $validated['template_spj'];

        $rawNomorBku = $validated['nomor_bku'] ?? ($cleanPayload['nomorBku'] ?? null);
        $nomorBku = is_string($rawNomorBku) ? trim($rawNomorBku) : null;
        $nomorBku = ($nomorBku !== null && $nomorBku !== '') ? mb_substr($nomorBku, 0, 100) : null;

        $totalPajak = round((float) ($validated['total_pajak'] ?? 0), 2);
        $rincianPajak = $this->normalizeRincianPajak($validated['rincian_pajak'] ?? null);

        $result = DB::transaction(function () use ($validated, $cleanPayload, $nomorBku, $totalPajak, $rincianPajak) {
            $transaksi = ! empty($validated['transaksi_id'])
                ? TransaksiKartuKendali::find($validated['transaksi_id'])
                : null;

            $rkaId = $validated['rka_id'] ?? $transaksi?->rka_id;
            if ($rkaId && ! Rka::whereKey($rkaId)->exists()) {
                $rkaId = null;
            }

            $existing = null;
            if (! empty($validated['spj_id'])) {
                $existing = SpjDocument::lockForUpdate()->find($validated['spj_id']);
            } elseif ($transaksi) {
                $existing = SpjDocument::lockForUpdate()
                    ->where('transaksi_id', $transaksi->id)
                    ->latest('id')
                    ->first();
            }

            if ($existing && (bool) $existing->is_locked) {
                return ['locked' => true, 'doc' => $existing];
            }

            if ($totalPajak <= 0) {
                $statusSetorPajak = 'bebas_pajak';
            } elseif ($existing && $existing->status_setor_pajak === 'sudah_disetor') {
                $statusSetorPajak = 'sudah_disetor';
            } else {
                $statusSetorPajak = 'belum_disetor';
            }

            $attributes = [
                'transaksi_id' => $transaksi?->id,
                'rka_id' => $rkaId,
                'template_spj' => $validated['template_spj'],
                'nomor_spj' => isset($validated['nomor_spj']) ? trim((string) $validated['nomor_spj']) : null,
                'nomor_bku' => $nomorBku,
                'tanggal_spj' => $validated['tanggal_spj'] ?? null,
                'kode_rekening' => isset($validated['kode_rekening']) ? trim((string) $validated['kode_rekening']) : null,
                'sub_kegiatan' => isset($validated['sub_kegiatan']) ? trim((string) $validated['sub_kegiatan']) : null,
                'perihal' => isset($validated['perihal']) ? trim((string) $validated['perihal']) : null,
                'nama_penerima' => isset($validated['nama_penerima']) ? trim((string) $validated['nama_penerima']) : null,
                'total_bruto' => round((float) ($validated['total_bruto'] ?? 0), 2),
                'total_pajak' => $totalPajak,
                'rincian_pajak' => $rincianPajak,
                'status_setor_pajak' => $statusSetorPajak,
                'total_bersih' => round((float) ($validated['total_bersih'] ?? 0), 2),
                'payload' => $cleanPayload,
            ];

            if ($existing) {
                if (! empty($validated['status'])) {
                    $attributes['status'] = $validated['status'];
                }
                $existing->update($attributes);
                $doc = $existing;
            } else {
                $attributes['status'] = $validated['status'] ?? 'draft';
                $attributes['created_by'] = auth()->id();
                $doc = SpjDocument::create($attributes);
            }

            if ($transaksi) {
                $syncPayload = $cleanPayload;
                $syncPayload['_spj_document_id'] = $doc->id;
                $transaksi->update([
                    'template_spj' => $doc->template_spj,
                    'spj_payload' => $syncPayload,
                ]);
            }

            return [
                'locked' => false,
                'doc' => $doc->fresh(['transaksi', 'rka', 'creator:id,name', 'verifier:id,name']),
            ];
        });

        if (! empty($result['locked'])) {
            return response()->json([
                'success' => false,
                'locked' => true,
                'message' => 'Dokumen SPJ ini sudah berstatus VALID dan terkunci. Buka kunci terlebih dahulu melalui Monitoring Audit untuk mengubahnya.',
            ], 423);
        }

        return response()->json([
            'success' => true,
            'message' => 'Dokumen SPJ berhasil disimpan.',
            'data' => $result['doc'],
        ]);
    }

    public function updateStatus(Request $request, SpjDocument $spjDocument): JsonResponse
    {
        $validStatuses = implode(',', SpjDocument::VALID_STATUSES);

        $validated = $request->validate([
            'status' => 'required|string|in:' . $validStatuses,
            'catatan_revisi' => 'nullable|string|max:2000',
            'checklist_berkas' => 'nullable|array',
            'checklist_berkas.*' => 'string|max:255',
        ], [
            'status.required' => 'Status dokumen wajib dipilih.',
            'status.in' => 'Status dokumen tidak valid.',
        ]);

        $status = $validated['status'];
        $catatan = isset($validated['catatan_revisi']) ? trim((string) $validated['catatan_revisi']) : null;

        $updateData = [
            'status' => $status,
            'catatan_revisi' => $catatan !== '' ? $catatan : null,
            'is_locked' => $status === 'valid',
        ];

        if ($request->has('checklist_berkas')) {
            $items = array_values(array_unique(array_filter(
                array_map(fn ($v) => trim((string) $v), $validated['checklist_berkas'] ?? []),
                fn (string $v) => $v !== ''
            )));
            $updateData['checklist_berkas'] = $items;
        }

        if (in_array($status, ['valid', 'revisi'], true)) {
            $updateData['verified_by'] = auth()->id();
            $updateData['verified_at'] = now();
        }

        $spjDocument->update($updateData);

        return response()->json([
            'success' => true,
            'message' => $status === 'valid'
                ? 'Dokumen SPJ disahkan sebagai VALID dan otomatis dikunci.'
                : 'Status verifikasi dokumen SPJ berhasil diperbarui.',
            'data' => $spjDocument->fresh(['transaksi', 'rka', 'creator:id,name', 'verifier:id,name']),
        ]);
    }

    public function toggleLock(Request $request, SpjDocument $spjDocument): JsonResponse
    {
        $validated = $request->validate([
            'is_locked' => 'nullable|boolean',
            'catatan_revisi' => 'nullable|string|max:2000',
        ]);

        $targetLock = $request->has('is_locked')
            ? $request->boolean('is_locked')
            : ! (bool) $spjDocument->is_locked;

        if ($targetLock) {
            if ($spjDocument->status !== 'valid') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya dokumen SPJ berstatus VALID yang dapat dikunci.',
                ], 422);
            }

            $spjDocument->update(['is_locked' => true]);

            return response()->json([
                'success' => true,
                'message' => 'Dokumen SPJ berhasil dikunci kembali.',
                'data' => $spjDocument->fresh(['transaksi', 'rka', 'creator:id,name', 'verifier:id,name']),
            ]);
        }

        $updateData = [
            'is_locked' => false,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ];

        $reason = isset($validated['catatan_revisi']) ? trim((string) $validated['catatan_revisi']) : '';
        if ($spjDocument->status === 'valid') {
            $updateData['status'] = 'revisi';
            $actor = auth()->user()?->name ?? 'Pemeriksa';
            $timestamp = now()->format('d/m/Y H:i');
            $autoNote = $reason !== ''
                ? "[Buka Kunci {$timestamp} oleh {$actor}] {$reason}"
                : "[Buka Kunci {$timestamp} oleh {$actor}] Kunci dokumen dibuka untuk perbaikan/revisi.";

            $existingNote = trim((string) ($spjDocument->catatan_revisi ?? ''));
            $updateData['catatan_revisi'] = $existingNote !== ''
                ? ($existingNote . "\n" . $autoNote)
                : $autoNote;
        } elseif ($reason !== '') {
            $updateData['catatan_revisi'] = $reason;
        }

        $spjDocument->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Kunci dokumen SPJ dibuka dan status diarahkan ke Perlu Revisi agar dapat diedit kembali.',
            'data' => $spjDocument->fresh(['transaksi', 'rka', 'creator:id,name', 'verifier:id,name']),
        ]);
    }

    public function uploadFinalPdf(Request $request, SpjDocument $spjDocument): JsonResponse
    {
        $request->validate([
            'file_spj_final' => 'required|file|mimes:pdf|max:15360',
        ], [
            'file_spj_final.required' => 'Pilih file PDF SPJ final terlebih dahulu.',
            'file_spj_final.file' => 'Berkas yang diunggah tidak valid.',
            'file_spj_final.mimes' => 'Arsip SPJ final wajib berformat PDF (.pdf).',
            'file_spj_final.max' => 'Ukuran file PDF maksimal 15 MB.',
        ]);

        $targetDir = public_path('uploads/spj_final');
        File::ensureDirectoryExists($targetDir);

        $this->deleteStoredFinalPdfFile($spjDocument->file_spj_final);

        $file = $request->file('file_spj_final');
        $filename = 'spj_' . $spjDocument->id . '_' . now()->format('Ymd_His') . '_' . Str::lower(Str::random(6)) . '.pdf';
        $file->move($targetDir, $filename);

        $relativePath = 'uploads/spj_final/' . $filename;
        $spjDocument->update(['file_spj_final' => $relativePath]);

        return response()->json([
            'success' => true,
            'message' => 'PDF arsip SPJ final berhasil diunggah.',
            'file_url' => asset($relativePath),
            'data' => $spjDocument->fresh(['transaksi', 'rka', 'creator:id,name', 'verifier:id,name']),
        ]);
    }

    public function deleteFinalPdf(SpjDocument $spjDocument): JsonResponse
    {
        $this->deleteStoredFinalPdfFile($spjDocument->file_spj_final);
        $spjDocument->update(['file_spj_final' => null]);

        return response()->json([
            'success' => true,
            'message' => 'Arsip PDF SPJ final berhasil dihapus.',
            'data' => $spjDocument->fresh(['transaksi', 'rka', 'creator:id,name', 'verifier:id,name']),
        ]);
    }

    public function updateSetoranPajak(Request $request, SpjDocument $spjDocument): JsonResponse
    {
        $validTaxStatuses = implode(',', SpjDocument::VALID_TAX_STATUSES);

        $validated = $request->validate([
            'status_setor_pajak' => 'required|string|in:' . $validTaxStatuses,
            'ntpn_billing' => 'nullable|string|max:100',
            'tanggal_setor_pajak' => 'nullable|date',
        ], [
            'status_setor_pajak.required' => 'Status setoran pajak wajib dipilih.',
            'status_setor_pajak.in' => 'Status setoran pajak tidak valid.',
        ]);

        $ntpn = isset($validated['ntpn_billing']) ? trim((string) $validated['ntpn_billing']) : null;

        $spjDocument->update([
            'status_setor_pajak' => $validated['status_setor_pajak'],
            'ntpn_billing' => ($ntpn !== null && $ntpn !== '') ? $ntpn : null,
            'tanggal_setor_pajak' => $validated['tanggal_setor_pajak'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data setoran pajak & NTPN berhasil disimpan.',
            'data' => $spjDocument->fresh(['transaksi', 'rka', 'creator:id,name', 'verifier:id,name']),
        ]);
    }

    public function exportRekapPajakCsv(Request $request): StreamedResponse
    {
        $tahun = is_numeric($request->query('tahun')) ? (int) $request->query('tahun') : null;
        $bulan = is_numeric($request->query('bulan')) ? (int) $request->query('bulan') : null;
        $triwulan = is_numeric($request->query('triwulan')) ? (int) $request->query('triwulan') : null;
        $statusSetor = $request->query('status_setor_pajak');

        $query = SpjDocument::query()->where('total_pajak', '>', 0);

        if ($tahun && $tahun >= 2000 && $tahun <= 2100) {
            $query->where(function ($q) use ($tahun) {
                $q->whereYear('tanggal_spj', $tahun)
                    ->orWhere(function ($q2) use ($tahun) {
                        $q2->whereNull('tanggal_spj')->whereYear('created_at', $tahun);
                    });
            });
        }

        if ($bulan && $bulan >= 1 && $bulan <= 12) {
            $query->where(function ($q) use ($bulan) {
                $q->whereMonth('tanggal_spj', $bulan)
                    ->orWhere(function ($q2) use ($bulan) {
                        $q2->whereNull('tanggal_spj')->whereMonth('created_at', $bulan);
                    });
            });
        } elseif ($triwulan && $triwulan >= 1 && $triwulan <= 4) {
            $startMonth = (($triwulan - 1) * 3) + 1;
            $endMonth = $triwulan * 3;
            $months = range($startMonth, $endMonth);
            $query->where(function ($q) use ($months) {
                $q->where(function ($q1) use ($months) {
                    $q1->whereNotNull('tanggal_spj')
                        ->where(function ($mq) use ($months) {
                            foreach ($months as $m) {
                                $mq->orWhereMonth('tanggal_spj', $m);
                            }
                        });
                })->orWhere(function ($q2) use ($months) {
                    $q2->whereNull('tanggal_spj')
                        ->where(function ($mq) use ($months) {
                            foreach ($months as $m) {
                                $mq->orWhereMonth('created_at', $m);
                            }
                        });
                });
            });
        }

        if (is_string($statusSetor) && in_array($statusSetor, SpjDocument::VALID_TAX_STATUSES, true)) {
            $query->where('status_setor_pajak', $statusSetor);
        }

        $rows = $query->orderBy('tanggal_spj')->orderBy('id')->get();

        $periodeParts = [];
        if ($tahun) {
            $periodeParts[] = (string) $tahun;
        }
        if ($bulan && $bulan >= 1 && $bulan <= 12) {
            $periodeParts[] = 'Bulan_' . str_pad((string) $bulan, 2, '0', STR_PAD_LEFT);
        } elseif ($triwulan && $triwulan >= 1 && $triwulan <= 4) {
            $periodeParts[] = 'TW' . $triwulan;
        }
        $periodeSuffix = count($periodeParts) > 0 ? implode('_', $periodeParts) : now()->format('Ymd');
        $filename = "Rekap_Pajak_SPJ_{$periodeSuffix}.csv";

        $statusLabels = [
            'belum_disetor' => 'Belum Disetor',
            'sudah_disetor' => 'Sudah Disetor',
            'bebas_pajak' => 'Bebas Pajak',
        ];

        return response()->streamDownload(function () use ($rows, $statusLabels) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar rapi langsung di Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'No',
                'Tanggal SPJ',
                'Nomor SPJ',
                'Nomor BKU',
                'Jenis SPJ',
                'Kode Rekening',
                'Penerima',
                'Total Bruto',
                'PPh 21',
                'PPh 22',
                'PPh 23',
                'PPN',
                'PB1',
                'Total Pajak',
                'Status Setor',
                'NTPN / Kode Billing',
                'Tanggal Setor',
            ]);

            $sumBruto = 0.0;
            $sumPph21 = 0.0;
            $sumPph22 = 0.0;
            $sumPph23 = 0.0;
            $sumPpn = 0.0;
            $sumPb1 = 0.0;
            $sumTotalPajak = 0.0;

            foreach ($rows as $idx => $doc) {
                $rincian = $this->resolveRincianPajak($doc);
                $bruto = (float) $doc->total_bruto;
                $totalPajak = (float) $doc->total_pajak;

                $sumBruto += $bruto;
                $sumPph21 += $rincian['pph21'];
                $sumPph22 += $rincian['pph22'];
                $sumPph23 += $rincian['pph23'];
                $sumPpn += $rincian['ppn'];
                $sumPb1 += $rincian['pb1'];
                $sumTotalPajak += $totalPajak;

                fputcsv($out, [
                    $idx + 1,
                    $doc->tanggal_spj ? $doc->tanggal_spj->format('Y-m-d') : '-',
                    $doc->nomor_spj ?: '-',
                    $doc->nomor_bku ?: '-',
                    SpjDocument::TEMPLATE_LABELS[$doc->template_spj] ?? $doc->template_spj,
                    $doc->kode_rekening ?: '-',
                    $doc->nama_penerima ?: '-',
                    round($bruto, 2),
                    round($rincian['pph21'], 2),
                    round($rincian['pph22'], 2),
                    round($rincian['pph23'], 2),
                    round($rincian['ppn'], 2),
                    round($rincian['pb1'], 2),
                    round($totalPajak, 2),
                    $statusLabels[$doc->status_setor_pajak] ?? ($doc->status_setor_pajak ?: 'Belum Disetor'),
                    $doc->ntpn_billing ?: '-',
                    $doc->tanggal_setor_pajak ? $doc->tanggal_setor_pajak->format('Y-m-d') : '-',
                ]);
            }

            fputcsv($out, [
                '',
                '',
                '',
                '',
                '',
                '',
                'TOTAL',
                round($sumBruto, 2),
                round($sumPph21, 2),
                round($sumPph22, 2),
                round($sumPph23, 2),
                round($sumPpn, 2),
                round($sumPb1, 2),
                round($sumTotalPajak, 2),
                '',
                '',
                '',
            ]);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function duplicate(SpjDocument $spjDocument): JsonResponse
    {
        $today = now()->toDateString();
        $payload = is_array($spjDocument->payload) ? $spjDocument->payload : [];
        if (array_key_exists('tglKuitansi', $payload)) {
            $payload['tglKuitansi'] = $today;
        }
        if (array_key_exists('nomorBku', $payload)) {
            $payload['nomorBku'] = '';
        }
        unset($payload['_spj_document_id']);
        $payload['_saved_at'] = now()->toIso8601String();

        $totalPajak = (float) $spjDocument->total_pajak;

        $copy = SpjDocument::create([
            'transaksi_id' => null,
            'rka_id' => $spjDocument->rka_id,
            'template_spj' => $spjDocument->template_spj,
            'nomor_spj' => $spjDocument->nomor_spj ? ($spjDocument->nomor_spj . ' (Salinan)') : null,
            'nomor_bku' => null,
            'tanggal_spj' => $today,
            'kode_rekening' => $spjDocument->kode_rekening,
            'sub_kegiatan' => $spjDocument->sub_kegiatan,
            'perihal' => $spjDocument->perihal,
            'nama_penerima' => $spjDocument->nama_penerima,
            'total_bruto' => $spjDocument->total_bruto,
            'total_pajak' => $totalPajak,
            'rincian_pajak' => $spjDocument->rincian_pajak,
            'status_setor_pajak' => $totalPajak > 0 ? 'belum_disetor' : 'bebas_pajak',
            'ntpn_billing' => null,
            'tanggal_setor_pajak' => null,
            'total_bersih' => $spjDocument->total_bersih,
            'status' => 'draft',
            'is_locked' => false,
            'catatan_revisi' => null,
            'checklist_berkas' => null,
            'file_spj_final' => null,
            'payload' => $payload,
            'created_by' => auth()->id(),
            'verified_by' => null,
            'verified_at' => null,
        ]);

        $copy->load(['transaksi', 'rka', 'creator:id,name', 'verifier:id,name']);

        return response()->json([
            'success' => true,
            'message' => 'Dokumen SPJ berhasil diduplikasi sebagai draft baru.',
            'data' => $copy,
            'edit_url' => route($copy->routeName(), ['spj_id' => $copy->id]),
        ]);
    }

    public function destroy(SpjDocument $spjDocument): JsonResponse
    {
        $this->deleteStoredFinalPdfFile($spjDocument->file_spj_final);
        $spjDocument->delete();

        return response()->json([
            'success' => true,
            'message' => 'Arsip dokumen SPJ berhasil dihapus.',
        ]);
    }

    private function normalizeRincianPajak(mixed $raw): array
    {
        $arr = is_array($raw) ? $raw : [];

        return [
            'pph21' => round(max(0, (float) ($arr['pph21'] ?? 0)), 2),
            'pph22' => round(max(0, (float) ($arr['pph22'] ?? 0)), 2),
            'pph23' => round(max(0, (float) ($arr['pph23'] ?? 0)), 2),
            'ppn' => round(max(0, (float) ($arr['ppn'] ?? 0)), 2),
            'pb1' => round(max(0, (float) ($arr['pb1'] ?? 0)), 2),
        ];
    }

    private function resolveRincianPajak(SpjDocument $doc): array
    {
        $saved = $this->normalizeRincianPajak($doc->rincian_pajak);
        $savedSum = $saved['pph21'] + $saved['pph22'] + $saved['pph23'] + $saved['ppn'] + $saved['pb1'];
        if ($savedSum > 0) {
            return $saved;
        }

        $totalPajak = round(max(0, (float) $doc->total_pajak), 2);
        if ($totalPajak <= 0) {
            return $saved;
        }

        // Fallback aman untuk dokumen lama sebelum kolom rincian_pajak ditambahkan
        if (in_array($doc->template_spj, ['spj_narasumber', 'spj_moderator', 'spj_honor_pbj', 'spj_tenaga_pendukung'], true)) {
            $saved['pph21'] = $totalPajak;
        } elseif ($doc->template_spj === 'spj_barang') {
            $saved['pph22'] = $totalPajak;
        } else {
            $saved['pph23'] = $totalPajak;
        }

        return $saved;
    }

    private function deleteStoredFinalPdfFile(?string $relativePath): void
    {
        if (! is_string($relativePath) || trim($relativePath) === '') {
            return;
        }

        $normalized = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if (! str_starts_with($normalized, 'uploads/spj_final/')) {
            return;
        }

        $fullPath = public_path($normalized);
        if (File::isFile($fullPath)) {
            File::delete($fullPath);
        }
    }

    private function sanitizePayload(mixed $value): mixed
    {
        if (is_array($value)) {
            $sanitized = [];
            foreach ($value as $key => $item) {
                if (is_string($key) && preg_match('/^(?:foto|fotos|spjImages|fotoPreviews|lampiranFoto|buktiFoto|dokumentasiFotos|images?|base64)$/i', $key)) {
                    continue;
                }

                $cleaned = $this->sanitizePayload($item);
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
}
