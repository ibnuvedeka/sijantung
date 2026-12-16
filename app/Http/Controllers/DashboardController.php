<?php

namespace App\Http\Controllers;

use App\Models\Rka;
use App\Models\Surat;
use App\Models\TransaksiKartuKendali;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function welcome(): View
    {
        $totalSurat = Surat::count();
        $totalUsers = User::count();
        $totalRkpd = $this->countRkpdPdfFiles();
        $totalTransaksi = TransaksiKartuKendali::count();

        return view('welcome', compact('totalSurat', 'totalUsers', 'totalRkpd', 'totalTransaksi'));
    }

    public function index(): View
    {
        $now = now();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        // --- Surat (1 query agregasi tunggal) ---
        $suratStats = Surat::selectRaw(
            'COUNT(*) as total, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as bulan_ini, SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as bulan_lalu',
            [$startOfMonth, $startOfLastMonth, $endOfLastMonth]
        )->first();
        $totalSurat = (int) ($suratStats->total ?? 0);
        $suratBulanIni = (int) ($suratStats->bulan_ini ?? 0);
        $suratBulanLalu = (int) ($suratStats->bulan_lalu ?? 0);
        $suratPersen = $suratBulanLalu > 0
            ? round((($suratBulanIni - $suratBulanLalu) / $suratBulanLalu) * 100)
            : ($suratBulanIni > 0 ? 100 : 0);

        // --- Users (1 query agregasi tunggal) ---
        $userStats = User::selectRaw(
            'COUNT(*) as total, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as bulan_ini, SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as bulan_lalu',
            [$startOfMonth, $startOfLastMonth, $endOfLastMonth]
        )->first();
        $totalUsers = (int) ($userStats->total ?? 0);
        $usersBulanIni = (int) ($userStats->bulan_ini ?? 0);
        $usersBulanLalu = (int) ($userStats->bulan_lalu ?? 0);
        $usersPersen = $usersBulanLalu > 0
            ? round((($usersBulanIni - $usersBulanLalu) / $usersBulanLalu) * 100)
            : ($usersBulanIni > 0 ? 100 : 0);

        // --- RKPD PDF files (cached 10 menit) ---
        $totalRkpd = $this->countRkpdPdfFiles();

        // --- Transaksi SPJ (1 query agregasi tunggal) ---
        $trxStats = TransaksiKartuKendali::selectRaw(
            'COUNT(*) as total, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as bulan_ini, SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as bulan_lalu',
            [$startOfMonth, $startOfLastMonth, $endOfLastMonth]
        )->first();
        $totalTransaksi = (int) ($trxStats->total ?? 0);
        $trxBulanIni = (int) ($trxStats->bulan_ini ?? 0);
        $trxBulanLalu = (int) ($trxStats->bulan_lalu ?? 0);
        $trxPersen = $trxBulanLalu > 0
            ? round((($trxBulanIni - $trxBulanLalu) / $trxBulanLalu) * 100)
            : ($trxBulanIni > 0 ? 100 : 0);

        // --- Ringkasan Realisasi Anggaran Kartu Kendali ---
        $rkas = Rka::select([
            'id',
            'tahun_anggaran',
            'program',
            'kegiatan',
            'sub_kegiatan',
            'kode',
            'nama',
            'pagu',
            'sisa',
        ])->get();

        $totalRka = $rkas->count();
        $totalPagu = (float) $rkas->sum('pagu');
        $totalSisa = (float) $rkas->sum('sisa');
        $totalTerserap = max(0.0, $totalPagu - $totalSisa);
        $persenSerapan = $totalPagu > 0
            ? round(min(100.0, ($totalTerserap / $totalPagu) * 100), 1)
            : 0.0;

        $mappedRkas = $rkas->map(function (Rka $rka) {
            $pagu = (float) $rka->pagu;
            $sisa = (float) $rka->sisa;
            $terserap = max(0.0, $pagu - $sisa);
            $persen = $pagu > 0 ? round(min(100.0, ($terserap / $pagu) * 100), 1) : 0.0;

            return [
                'id' => $rka->id,
                'tahun_anggaran' => $rka->tahun_anggaran ?: date('Y'),
                'sub_kegiatan' => $rka->sub_kegiatan,
                'kode' => $rka->kode,
                'nama' => $rka->nama,
                'pagu' => $pagu,
                'terserap' => $terserap,
                'sisa' => $sisa,
                'persen' => $persen,
                'is_hampir_habis' => $persen >= 85.0,
                'is_habis' => $sisa <= 0.0 && $pagu > 0.0,
            ];
        });

        $countHampirHabis = $mappedRkas->where('is_hampir_habis', true)->count();

        $topSerapanRkas = $mappedRkas
            ->filter(fn (array $item) => $item['pagu'] > 0 && $item['terserap'] > 0)
            ->sortByDesc(fn (array $item) => sprintf('%06.1f-%015.2f', $item['persen'], $item['terserap']))
            ->take(5)
            ->values();

        return view('dashboard', compact(
            'totalSurat',
            'suratPersen',
            'totalUsers',
            'usersPersen',
            'totalRkpd',
            'totalTransaksi',
            'trxPersen',
            'totalRka',
            'totalPagu',
            'totalTerserap',
            'totalSisa',
            'persenSerapan',
            'countHampirHabis',
            'topSerapanRkas'
        ));
    }

    public function rkpdPreview(): View
    {
        $path = public_path('Dokumen RKPD');
        $pdfFiles = [];

        if (File::exists($path)) {
            $directories = File::directories($path);

            foreach ($directories as $dir) {
                $folderName = basename($dir);
                $filesInDir = File::files($dir);

                foreach ($filesInDir as $file) {
                    if ($file->getExtension() === 'pdf') {
                        $pdfFiles[$folderName][] = [
                            'path' => $folderName . '/' . $file->getFilename(),
                            'nama_tampil' => str_replace('_', ' ', $file->getFilenameWithoutExtension()),
                        ];
                    }
                }
            }
        }

        return view('rkpd.preview', compact('pdfFiles'));
    }

    public function halamanRahasia(): string
    {
        return 'Selamat datang, Tuan Developer! Hanya Anda yang bisa melihat ini.';
    }

    private function countRkpdPdfFiles(): int
    {
        return (int) Cache::remember('sijantung_total_rkpd_pdf', 600, function (): int {
            $rkpdPath = public_path('Dokumen RKPD');
            $totalRkpd = 0;

            if (File::exists($rkpdPath)) {
                foreach (File::allFiles($rkpdPath) as $file) {
                    if ($file->getExtension() === 'pdf') {
                        $totalRkpd++;
                    }
                }
            }

            return $totalRkpd;
        });
    }
}
