<?php

namespace App\Http\Controllers;

use App\Models\RekananSpj;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RekananSpjController extends Controller
{
    public function index(): JsonResponse
    {
        $items = RekananSpj::orderBy('kategori')
            ->orderBy('nama_rekanan')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kategori' => 'required|string|max:50',
            'nama_rekanan' => 'required|string|max:255',
            'nama_pimpinan' => 'nullable|string|max:255',
            'jabatan_instansi' => 'nullable|string|max:255',
            'golongan' => 'nullable|string|max:30',
            'has_npwp' => 'nullable|boolean',
            'npwp' => 'nullable|string|max:50',
            'nik_nip' => 'nullable|string|max:50',
            'nama_bank' => 'nullable|string|max:100',
            'nomor_rekening' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $hasNpwp = array_key_exists('has_npwp', $validated)
            ? (bool) $validated['has_npwp']
            : trim((string) ($validated['npwp'] ?? '')) !== '';

        $npwp = $hasNpwp ? $this->nullableTrim($validated['npwp'] ?? null) : null;

        $item = RekananSpj::create([
            'kategori' => trim($validated['kategori']),
            'nama_rekanan' => trim($validated['nama_rekanan']),
            'nama_pimpinan' => $this->nullableTrim($validated['nama_pimpinan'] ?? null),
            'jabatan_instansi' => $this->nullableTrim($validated['jabatan_instansi'] ?? null),
            'golongan' => $this->nullableTrim($validated['golongan'] ?? null) ?: 'Non-ASN',
            'has_npwp' => $hasNpwp,
            'npwp' => $npwp,
            'nik_nip' => $this->nullableTrim($validated['nik_nip'] ?? null),
            'nama_bank' => $this->nullableTrim($validated['nama_bank'] ?? null) ?: 'Bank Kalsel',
            'nomor_rekening' => $this->nullableTrim($validated['nomor_rekening'] ?? null),
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return response()->json([
            'success' => true,
            'data' => $item->fresh(),
        ], 201);
    }

    public function update(Request $request, RekananSpj $rekananSpj): JsonResponse
    {
        $validated = $request->validate([
            'kategori' => 'required|string|max:50',
            'nama_rekanan' => 'required|string|max:255',
            'nama_pimpinan' => 'nullable|string|max:255',
            'jabatan_instansi' => 'nullable|string|max:255',
            'golongan' => 'nullable|string|max:30',
            'has_npwp' => 'nullable|boolean',
            'npwp' => 'nullable|string|max:50',
            'nik_nip' => 'nullable|string|max:50',
            'nama_bank' => 'nullable|string|max:100',
            'nomor_rekening' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $hasNpwp = array_key_exists('has_npwp', $validated)
            ? (bool) $validated['has_npwp']
            : $rekananSpj->has_npwp;

        $npwp = $hasNpwp ? $this->nullableTrim($validated['npwp'] ?? null) : null;

        $rekananSpj->update([
            'kategori' => trim($validated['kategori']),
            'nama_rekanan' => trim($validated['nama_rekanan']),
            'nama_pimpinan' => $this->nullableTrim($validated['nama_pimpinan'] ?? null),
            'jabatan_instansi' => $this->nullableTrim($validated['jabatan_instansi'] ?? null),
            'golongan' => $this->nullableTrim($validated['golongan'] ?? null) ?: 'Non-ASN',
            'has_npwp' => $hasNpwp,
            'npwp' => $npwp,
            'nik_nip' => $this->nullableTrim($validated['nik_nip'] ?? null),
            'nama_bank' => $this->nullableTrim($validated['nama_bank'] ?? null) ?: 'Bank Kalsel',
            'nomor_rekening' => $this->nullableTrim($validated['nomor_rekening'] ?? null),
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $rekananSpj->is_active,
        ]);

        return response()->json([
            'success' => true,
            'data' => $rekananSpj->fresh(),
        ]);
    }

    public function destroy(RekananSpj $rekananSpj): JsonResponse
    {
        $rekananSpj->delete();

        return response()->json([
            'success' => true,
        ]);
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
