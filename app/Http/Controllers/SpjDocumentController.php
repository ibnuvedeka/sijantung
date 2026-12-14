<?php

namespace App\Http\Controllers;

use App\Models\Rka;
use App\Models\SpjDocument;
use App\Models\TransaksiKartuKendali;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            'tanggal_spj' => 'nullable|date',
            'kode_rekening' => 'nullable|string|max:50',
            'sub_kegiatan' => 'nullable|string|max:500',
            'perihal' => 'nullable|string|max:2000',
            'nama_penerima' => 'nullable|string|max:255',
            'total_bruto' => 'nullable|numeric|min:0',
            'total_pajak' => 'nullable|numeric|min:0',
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

        $doc = DB::transaction(function () use ($validated, $cleanPayload) {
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

            $attributes = [
                'transaksi_id' => $transaksi?->id,
                'rka_id' => $rkaId,
                'template_spj' => $validated['template_spj'],
                'nomor_spj' => isset($validated['nomor_spj']) ? trim((string) $validated['nomor_spj']) : null,
                'tanggal_spj' => $validated['tanggal_spj'] ?? null,
                'kode_rekening' => isset($validated['kode_rekening']) ? trim((string) $validated['kode_rekening']) : null,
                'sub_kegiatan' => isset($validated['sub_kegiatan']) ? trim((string) $validated['sub_kegiatan']) : null,
                'perihal' => isset($validated['perihal']) ? trim((string) $validated['perihal']) : null,
                'nama_penerima' => isset($validated['nama_penerima']) ? trim((string) $validated['nama_penerima']) : null,
                'total_bruto' => round((float) ($validated['total_bruto'] ?? 0), 2),
                'total_pajak' => round((float) ($validated['total_pajak'] ?? 0), 2),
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

            return $doc->fresh(['transaksi', 'rka', 'creator:id,name', 'verifier:id,name']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Dokumen SPJ berhasil disimpan.',
            'data' => $doc,
        ]);
    }

    public function updateStatus(Request $request, SpjDocument $spjDocument): JsonResponse
    {
        $validStatuses = implode(',', SpjDocument::VALID_STATUSES);

        $validated = $request->validate([
            'status' => 'required|string|in:' . $validStatuses,
            'catatan_revisi' => 'nullable|string|max:2000',
        ], [
            'status.required' => 'Status dokumen wajib dipilih.',
            'status.in' => 'Status dokumen tidak valid.',
        ]);

        $status = $validated['status'];
        $catatan = isset($validated['catatan_revisi']) ? trim((string) $validated['catatan_revisi']) : null;

        $updateData = [
            'status' => $status,
            'catatan_revisi' => $catatan !== '' ? $catatan : null,
        ];

        if (in_array($status, ['valid', 'revisi'], true)) {
            $updateData['verified_by'] = auth()->id();
            $updateData['verified_at'] = now();
        }

        $spjDocument->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Status verifikasi dokumen SPJ berhasil diperbarui.',
            'data' => $spjDocument->fresh(['transaksi', 'rka', 'creator:id,name', 'verifier:id,name']),
        ]);
    }

    public function duplicate(SpjDocument $spjDocument): JsonResponse
    {
        $today = now()->toDateString();
        $payload = is_array($spjDocument->payload) ? $spjDocument->payload : [];
        if (array_key_exists('tglKuitansi', $payload)) {
            $payload['tglKuitansi'] = $today;
        }
        unset($payload['_spj_document_id']);
        $payload['_saved_at'] = now()->toIso8601String();

        $copy = SpjDocument::create([
            'transaksi_id' => null,
            'rka_id' => $spjDocument->rka_id,
            'template_spj' => $spjDocument->template_spj,
            'nomor_spj' => $spjDocument->nomor_spj ? ($spjDocument->nomor_spj . ' (Salinan)') : null,
            'tanggal_spj' => $today,
            'kode_rekening' => $spjDocument->kode_rekening,
            'sub_kegiatan' => $spjDocument->sub_kegiatan,
            'perihal' => $spjDocument->perihal,
            'nama_penerima' => $spjDocument->nama_penerima,
            'total_bruto' => $spjDocument->total_bruto,
            'total_pajak' => $spjDocument->total_pajak,
            'total_bersih' => $spjDocument->total_bersih,
            'status' => 'draft',
            'catatan_revisi' => null,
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
        $spjDocument->delete();

        return response()->json([
            'success' => true,
            'message' => 'Arsip dokumen SPJ berhasil dihapus.',
        ]);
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
