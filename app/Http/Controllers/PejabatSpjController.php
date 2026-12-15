<?php

namespace App\Http\Controllers;

use App\Models\PejabatSpj;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PejabatSpjController extends Controller
{
    public function index(): JsonResponse
    {
        $items = PejabatSpj::orderBy('peran')
            ->orderByDesc('is_default')
            ->orderBy('nama')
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
            'peran' => 'required|in:pa,pptk,bendahara',
            'nama' => 'required|string|max:255',
            'pangkat_golongan' => 'nullable|string|max:150',
            'nip' => 'nullable|string|max:50',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $item = DB::transaction(function () use ($validated) {
            $isDefault = (bool) ($validated['is_default'] ?? false);

            if ($isDefault) {
                PejabatSpj::where('peran', $validated['peran'])->update(['is_default' => false]);
            }

            return PejabatSpj::create([
                'peran' => $validated['peran'],
                'nama' => trim($validated['nama']),
                'pangkat_golongan' => trim((string) ($validated['pangkat_golongan'] ?? '')),
                'nip' => $this->nullableTrim($validated['nip'] ?? null),
                'is_default' => $isDefault,
                'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            ]);
        });

        return response()->json([
            'success' => true,
            'data' => $item->fresh(),
        ], 201);
    }

    public function update(Request $request, PejabatSpj $pejabatSpj): JsonResponse
    {
        $validated = $request->validate([
            'peran' => 'required|in:pa,pptk,bendahara',
            'nama' => 'required|string|max:255',
            'pangkat_golongan' => 'nullable|string|max:150',
            'nip' => 'nullable|string|max:50',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($validated, $pejabatSpj) {
            $isDefault = array_key_exists('is_default', $validated)
                ? (bool) $validated['is_default']
                : $pejabatSpj->is_default;

            if ($isDefault) {
                PejabatSpj::where('peran', $validated['peran'])
                    ->where('id', '!=', $pejabatSpj->id)
                    ->update(['is_default' => false]);
            }

            $pejabatSpj->update([
                'peran' => $validated['peran'],
                'nama' => trim($validated['nama']),
                'pangkat_golongan' => trim((string) ($validated['pangkat_golongan'] ?? '')),
                'nip' => $this->nullableTrim($validated['nip'] ?? null),
                'is_default' => $isDefault,
                'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $pejabatSpj->is_active,
            ]);
        });

        return response()->json([
            'success' => true,
            'data' => $pejabatSpj->fresh(),
        ]);
    }

    public function setDefault(PejabatSpj $pejabatSpj): JsonResponse
    {
        DB::transaction(function () use ($pejabatSpj) {
            PejabatSpj::where('peran', $pejabatSpj->peran)
                ->where('id', '!=', $pejabatSpj->id)
                ->update(['is_default' => false]);

            $pejabatSpj->update(['is_default' => true]);
        });

        return response()->json([
            'success' => true,
            'data' => $pejabatSpj->fresh(),
        ]);
    }

    public function destroy(PejabatSpj $pejabatSpj): JsonResponse
    {
        $pejabatSpj->delete();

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
