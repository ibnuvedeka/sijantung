<?php

namespace App\Http\Controllers;

use App\Models\TujuanSurat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TujuanSuratController extends Controller
{
    public function viewUndangan(): View
    {
        $tujuanSurats = Schema::hasTable('tujuan_surats')
            ? TujuanSurat::where('is_active', true)->orderBy('urutan')->orderBy('id')->get()
            : collect();

        return view('template_surat.undangan', compact('tujuanSurats'));
    }

    public function viewKeluarBiasa(): View
    {
        $tujuanSurats = Schema::hasTable('tujuan_surats')
            ? TujuanSurat::where('is_active', true)->orderBy('urutan')->orderBy('id')->get()
            : collect();

        return view('template_surat.keluar_biasa', compact('tujuanSurats'));
    }

    public function index(): JsonResponse
    {
        $items = TujuanSurat::orderBy('urutan')->orderBy('id')->get();

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kategori' => 'required|string|max:50',
            'is_plt' => 'nullable|boolean',
            'jabatan' => 'nullable|string|max:100',
            'nama_instansi' => 'required|string|max:255',
            'urutan' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $jabatan = isset($validated['jabatan']) ? trim($validated['jabatan']) : null;
        if ($jabatan === '') {
            $jabatan = null;
        }

        $urutan = isset($validated['urutan']) && $validated['urutan'] !== null
            ? (int) $validated['urutan']
            : ((int) TujuanSurat::max('urutan') + 1);

        $item = TujuanSurat::create([
            'kategori' => trim($validated['kategori']),
            'is_plt' => (bool) ($validated['is_plt'] ?? false),
            'jabatan' => $jabatan,
            'nama_instansi' => trim($validated['nama_instansi']),
            'urutan' => $urutan,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return response()->json([
            'success' => true,
            'data' => $item->fresh(),
        ], 201);
    }

    public function update(Request $request, TujuanSurat $tujuanSurat): JsonResponse
    {
        $validated = $request->validate([
            'kategori' => 'required|string|max:50',
            'is_plt' => 'nullable|boolean',
            'jabatan' => 'nullable|string|max:100',
            'nama_instansi' => 'required|string|max:255',
            'urutan' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $jabatan = isset($validated['jabatan']) ? trim($validated['jabatan']) : null;
        if ($jabatan === '') {
            $jabatan = null;
        }

        $tujuanSurat->update([
            'kategori' => trim($validated['kategori']),
            'is_plt' => (bool) ($validated['is_plt'] ?? false),
            'jabatan' => $jabatan,
            'nama_instansi' => trim($validated['nama_instansi']),
            'urutan' => isset($validated['urutan']) && $validated['urutan'] !== null
                ? (int) $validated['urutan']
                : $tujuanSurat->urutan,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $tujuanSurat->is_active,
        ]);

        return response()->json([
            'success' => true,
            'data' => $tujuanSurat->fresh(),
        ]);
    }

    public function togglePlt(TujuanSurat $tujuanSurat): JsonResponse
    {
        $tujuanSurat->is_plt = !$tujuanSurat->is_plt;
        $tujuanSurat->save();

        return response()->json([
            'success' => true,
            'data' => $tujuanSurat->fresh(),
        ]);
    }

    public function destroy(TujuanSurat $tujuanSurat): JsonResponse
    {
        $tujuanSurat->delete();

        return response()->json([
            'success' => true,
        ]);
    }
}
