<?php

namespace App\Http\Controllers;

use App\Models\Surat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SuratController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // 1. Siapkan mesin pencari dengan kolom esensial saja
        $query = Surat::select([
            'id',
            'nomor_surat',
            'perihal',
            'tanggal_surat',
            'pengirim',
            'status',
            'file_pdf',
            'created_at',
        ]);

        // 2. Jika ada ketikan di kotak pencarian, saring datanya
        if ($request->filled('search')) {
            $katakunci = trim((string) $request->search);
            $query->where(function ($q) use ($katakunci) {
                $q->where('nomor_surat', 'LIKE', "%{$katakunci}%")
                    ->orWhere('perihal', 'LIKE', "%{$katakunci}%")
                    ->orWhere('pengirim', 'LIKE', "%{$katakunci}%");
            });
        }

        // 3. Ambil datanya dengan pagination (latest() agar data terbaru muncul paling atas)
        $surats = $query->latest()->paginate(25)->withQueryString();

        return view('surat.index', compact('surats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
    // Membuka halaman form tambah data
    return view('surat.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // 1. Validasi data (memastikan form tidak ada yang kosong)
        $validated = $request->validate([
            'nomor_surat' => 'required|string|max:255',
            'perihal' => 'required|string|max:255',
            'tanggal_surat' => 'required|date',
            'pengirim' => 'required|string|max:255',
            'status' => 'required|in:Masuk,Keluar',
            'file_pdf' => 'nullable|mimes:pdf|max:10240', // max 10MB
        ]);

        $data = [
            'nomor_surat' => trim($validated['nomor_surat']),
            'perihal' => trim($validated['perihal']),
            'tanggal_surat' => $validated['tanggal_surat'],
            'pengirim' => trim($validated['pengirim']),
            'status' => $validated['status'],
        ];

        if ($request->hasFile('file_pdf')) {
            $file = $request->file('file_pdf');
            $uploadDir = public_path('uploads/surat');
            File::ensureDirectoryExists($uploadDir);
            $safeName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $filename = time() . '_' . ($safeName !== '' ? $safeName : 'surat') . '.pdf';
            $file->move($uploadDir, $filename);
            $data['file_pdf'] = 'uploads/surat/' . $filename;
        }

        if ($request->expectsJson()) {
            $surat = Surat::updateOrCreate(
                ['nomor_surat' => $data['nomor_surat']],
                $data
            );

            return response()->json([
                'success' => true,
                'data' => $surat,
            ], 201);
        }

        // 2. Simpan data ke dalam tabel surats
        Surat::create($data);

        // 3. Kembalikan user ke halaman tabel dengan pesan sukses
        return redirect()->route('surat.index')->with('success', 'Data surat berhasil ditambahkan!');
    }

    /**
     * Display the specified resource.
     */
    // 1. Fungsi Show (Detail)
    public function show(string $id)
    {
        // Sementara kita arahkan kembali ke tabel saja, 
        // kecuali nanti Anda butuh halaman khusus untuk print/cetak detail surat.
        return redirect()->route('surat.index');
    }

    // 2. Fungsi Edit (Membuka Form Edit)
    public function edit(string $id)
    {
        $surat = Surat::findOrFail($id);
        return view('surat.edit', compact('surat'));
    }

    // 3. Fungsi Update (Menyimpan Perubahan)
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'nomor_surat' => 'required|string|max:255',
            'perihal' => 'required|string|max:255',
            'tanggal_surat' => 'required|date',
            'pengirim' => 'required|string|max:255',
            'status' => 'required|in:Masuk,Keluar',
            'file_pdf' => 'nullable|mimes:pdf|max:10240',
        ]);

        $surat = Surat::findOrFail($id);
        $data = [
            'nomor_surat' => trim($validated['nomor_surat']),
            'perihal' => trim($validated['perihal']),
            'tanggal_surat' => $validated['tanggal_surat'],
            'pengirim' => trim($validated['pengirim']),
            'status' => $validated['status'],
        ];

        if ($request->hasFile('file_pdf')) {
            // Hapus file lama jika ada
            if ($surat->file_pdf && file_exists(public_path($surat->file_pdf))) {
                unlink(public_path($surat->file_pdf));
            }
            $file = $request->file('file_pdf');
            $uploadDir = public_path('uploads/surat');
            File::ensureDirectoryExists($uploadDir);
            $safeName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $filename = time() . '_' . ($safeName !== '' ? $safeName : 'surat') . '.pdf';
            $file->move($uploadDir, $filename);
            $data['file_pdf'] = 'uploads/surat/' . $filename;
        }

        $surat->update($data);

        return redirect()->route('surat.index')->with('success', 'Data surat berhasil diperbarui!');
    }

    // 4. Fungsi Destroy (Menghapus Data)
    public function destroy(string $id)
    {
        $surat = Surat::findOrFail($id);
        
        // Hapus file PDF jika ada
        if ($surat->file_pdf && file_exists(public_path($surat->file_pdf))) {
            unlink(public_path($surat->file_pdf));
        }

        $surat->delete();

        return redirect()->route('surat.index')->with('success', 'Data surat berhasil dihapus!');
    }

    /**
     * Memberikan saran nomor urut surat keluar berikutnya berdasarkan data terakhir pada tabel surats.
     */
    public function nextNumber(Request $request)
    {
        $klasifikasi = trim((string) $request->query('klasifikasi', ''));
        $tahun = trim((string) $request->query('tahun', date('Y')));

        $query = Surat::query()->where('status', 'Keluar');
        if ($klasifikasi !== '') {
            $query->where('nomor_surat', 'like', $klasifikasi . '/%');
        }
        if ($tahun !== '') {
            $query->where(function ($q) use ($tahun) {
                $q->whereYear('tanggal_surat', $tahun)
                    ->orWhere('nomor_surat', 'like', '%' . $tahun . '%');
            });
        }

        $surats = $query->orderByDesc('id')->limit(300)->get(['nomor_surat']);

        // Fallback jika klasifikasi spesifik belum memiliki riwayat surat pada tahun berjalan
        if ($surats->isEmpty() && $klasifikasi !== '') {
            $surats = Surat::query()
                ->where('status', 'Keluar')
                ->whereYear('tanggal_surat', $tahun ?: date('Y'))
                ->orderByDesc('id')
                ->limit(300)
                ->get(['nomor_surat']);
        }

        $maxNumber = 0;
        $lastNomorSurat = null;

        foreach ($surats as $row) {
            $raw = trim((string) $row->nomor_surat);
            if (preg_match('/\/\s*(\d+)/', $raw, $m)) {
                $num = (int) $m[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                    $lastNomorSurat = $raw;
                }
            } elseif (preg_match('/^(\d+)/', $raw, $m)) {
                $num = (int) $m[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                    $lastNomorSurat = $raw;
                }
            }
        }

        $nextNumeric = $maxNumber + 1;
        $formatted = $nextNumeric < 100
            ? str_pad((string) $nextNumeric, 3, '0', STR_PAD_LEFT)
            : (string) $nextNumeric;

        return response()->json([
            'success' => true,
            'next_number' => $formatted,
            'numeric' => $nextNumeric,
            'last_nomor_surat' => $lastNomorSurat,
        ]);
    }
}
