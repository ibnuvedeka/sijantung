<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use setasign\Fpdi\Fpdi;

class RkpdController extends Controller
{
    // Fungsi utama untuk memotong PDF
    public function potongPdf(Request $request)
    {
        // Validasi inputan dari user
        $request->validate([
            'nama_file' => 'required|string',
            'halaman'   => 'required|string',
        ]);

        // Validasi aman anti path traversal pada folder public/Dokumen RKPD
        $baseDir = realpath(public_path('Dokumen RKPD'));
        $requestedRel = ltrim(str_replace(['\\', "\0"], ['/', ''], (string) $request->nama_file), '/');
        $resolvedPath = $baseDir !== false ? realpath($baseDir . DIRECTORY_SEPARATOR . $requestedRel) : false;

        if (
            $baseDir === false
            || $resolvedPath === false
            || ! str_starts_with($resolvedPath, $baseDir . DIRECTORY_SEPARATOR)
            || ! is_file($resolvedPath)
            || strtolower(pathinfo($resolvedPath, PATHINFO_EXTENSION)) !== 'pdf'
        ) {
            return back()->with('error', 'Dokumen RKPD tidak ditemukan di server.');
        }

        // Terjemahkan teks "1-3, 5" menjadi array [1, 2, 3, 5]
        $pagesToExtract = $this->parseHalaman($request->halaman);

        // Siapkan FPDI (Buka PDF kosong baru)
        $pdf = new Fpdi();

        // Buka PDF RKPD asli dan hitung total halamannya
        $pageCount = $pdf->setSourceFile($resolvedPath);

        // Filter hanya halaman yang valid dalam rentang dokumen
        $pagesToExtract = array_values(array_filter(
            $pagesToExtract,
            static fn (int $pageNo): bool => $pageNo > 0 && $pageNo <= $pageCount
        ));

        if (empty($pagesToExtract)) {
            return back()->with('error', 'Rentang halaman tidak valid atau melebihi jumlah halaman dokumen (' . $pageCount . ' halaman).');
        }

        // Mulai proses kloning halaman
        foreach ($pagesToExtract as $pageNo) {
            // Impor halaman spesifik
            $templateId = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($templateId);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);

            // Tempelkan hasil kloning ke halaman kosong tersebut
            $pdf->useTemplate($templateId);

            // =========================================================
            // HIGHLIGHT: MENGGAMBAR KOTAK MERAH PADA HASIL EKSPOR
            // =========================================================
            if ($request->filled('hl_halaman') && $request->filled('hl_y') && $pageNo == $request->hl_halaman) {
                // Ambil koordinat Y (Atas/Bawah) dan X (Kiri/Kanan)
                $y_mm = ($request->hl_y / 100) * $size['height'];
                $x_mm = $request->filled('hl_x') ? ($request->hl_x / 100) * $size['width'] : 5;

                // Ambil dimensi Ketebalan (Height) dan Lebar (Width)
                $h_mm = $request->filled('hl_h') ? ($request->hl_h / 100) * $size['height'] : 8;
                $w_mm = $request->filled('hl_w') ? ($request->hl_w / 100) * $size['width'] : ($size['width'] - 10);

                $pdf->SetDrawColor(255, 0, 0);
                $pdf->SetLineWidth(1.5);

                // Gambar kotak sesuai koordinat yang diatur pengguna di layar
                $pdf->Rect($x_mm, $y_mm, $w_mm, $h_mm, 'D');
            }
        }

        // Simpan file hasil potongan sementara ke direktori privat storage/app/private
        $tempDir = storage_path('app/private');
        File::ensureDirectoryExists($tempDir);
        $downloadName = 'Potongan_RKPD_' . time() . '.pdf';
        $output_path = $tempDir . DIRECTORY_SEPARATOR . 'Potongan_RKPD_' . time() . '_' . uniqid() . '.pdf';

        // Parameter 'F' berarti simpan (Force save)
        $pdf->Output($output_path, 'F');

        // Perintahkan browser untuk langsung mengunduh dan otomatis menghapus file sementaranya
        return response()->download($output_path, $downloadName)->deleteFileAfterSend(true);
    }

    // =========================================================================
    // FUNGSI PENDUKUNG: Menerjemahkan format "1-3, 5, 8" menjadi angka satuan
    // =========================================================================
    private function parseHalaman($string)
    {
        $pages = [];
        $parts = explode(',', (string) $string); // Pecah berdasarkan koma

        foreach ($parts as $part) {
            $part = trim($part); // Bersihkan spasi

            if (strpos($part, '-') !== false) {
                // Jika ada tanda strip (misal: 1-3)
                $bounds = explode('-', $part, 2);
                $start = (int) trim($bounds[0] ?? '');
                $end = (int) trim($bounds[1] ?? '');

                if ($start > 0 && $end >= $start) {
                    for ($i = $start; $i <= $end; $i++) {
                        $pages[] = $i;
                    }
                }
            } else {
                // Jika hanya 1 angka (misal: 5)
                $page = (int) $part;
                if ($page > 0) {
                    $pages[] = $page;
                }
            }
        }

        // Hapus angka duplikat (kalau user mengetik "1-3, 2, 3") dan urutkan
        $pages = array_values(array_unique($pages));
        sort($pages);

        return $pages;
    }
}