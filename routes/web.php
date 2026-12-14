<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Models\Rka;
use App\Models\Surat;
use App\Models\User;
use App\Models\TransaksiKartuKendali;
use App\Http\Controllers\SuratController;
use App\Http\Controllers\KartuKendaliController;
use App\Http\Controllers\RkpdController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\AccountSettingController;
use App\Http\Controllers\DeveloperController;
use Illuminate\Support\Facades\File; // Wajib ditambahkan untuk memindai folder

Route::get('/', function () {
    $now = now();
    $startOfMonth = $now->copy()->startOfMonth();
    $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
    $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

    $totalSurat = Surat::count();
    $totalUsers = User::count();

    $rkpdPath = public_path('Dokumen RKPD');
    $totalRkpd = 0;
    if (File::exists($rkpdPath)) {
        foreach (File::allFiles($rkpdPath) as $file) {
            if ($file->getExtension() === 'pdf') $totalRkpd++;
        }
    }

    $totalTransaksi = TransaksiKartuKendali::count();

    return view('welcome', compact('totalSurat', 'totalUsers', 'totalRkpd', 'totalTransaksi'));
});

Route::get('/dashboard', function () {
    $now = now();
    $startOfMonth = $now->copy()->startOfMonth();
    $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
    $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

    // --- Surat ---
    $totalSurat = Surat::count();
    $suratBulanIni = Surat::where('created_at', '>=', $startOfMonth)->count();
    $suratBulanLalu = Surat::whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])->count();
    $suratPersen = $suratBulanLalu > 0
        ? round((($suratBulanIni - $suratBulanLalu) / $suratBulanLalu) * 100)
        : ($suratBulanIni > 0 ? 100 : 0);

    // --- Users ---
    $totalUsers = User::count();
    $usersBulanIni = User::where('created_at', '>=', $startOfMonth)->count();
    $usersBulanLalu = User::whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])->count();
    $usersPersen = $usersBulanLalu > 0
        ? round((($usersBulanIni - $usersBulanLalu) / $usersBulanLalu) * 100)
        : ($usersBulanIni > 0 ? 100 : 0);

    // --- RKPD PDF files ---
    $rkpdPath = public_path('Dokumen RKPD');
    $totalRkpd = 0;
    if (File::exists($rkpdPath)) {
        foreach (File::allFiles($rkpdPath) as $file) {
            if ($file->getExtension() === 'pdf') $totalRkpd++;
        }
    }

    // --- Transaksi SPJ ---
    $totalTransaksi = TransaksiKartuKendali::count();
    $trxBulanIni = TransaksiKartuKendali::where('created_at', '>=', $startOfMonth)->count();
    $trxBulanLalu = TransaksiKartuKendali::whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])->count();
    $trxPersen = $trxBulanLalu > 0
        ? round((($trxBulanIni - $trxBulanLalu) / $trxBulanLalu) * 100)
        : ($trxBulanIni > 0 ? 100 : 0);

    return view('dashboard', compact(
        'totalSurat', 'suratPersen',
        'totalUsers', 'usersPersen',
        'totalRkpd',
        'totalTransaksi', 'trxPersen'
    ));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Rute untuk fitur CRUD Surat
    Route::resource('surat', SuratController::class);
    
    // Rute untuk Template Surat Undangan
    Route::get('/template-surat/undangan', function () {
        return view('template_surat.undangan');
    })->name('template.undangan');
        
    // Rute untuk Template Surat Keluar Biasa
    Route::get('/template-surat/keluar-biasa', function () {
        return view('template_surat.keluar_biasa');
    })->name('template.keluar_biasa');
        
    // Rute untuk Template Keuangan (Landing Page)
    Route::get('/template-keuangan', function () {
        return view('template_keuangan.index');
    })->name('template_keuangan.index');

    // Helper data bersama untuk seluruh Template SPJ
    $buildSpjContext = function (\Illuminate\Http\Request $request) {
        $rkas = Rka::orderBy('tahun_anggaran', 'desc')
            ->orderBy('kegiatan')
            ->orderBy('sub_kegiatan')
            ->orderBy('kode')
            ->get();

        $transaksis = TransaksiKartuKendali::with('rka')
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $selectedTransaksi = $request->filled('transaksi_id')
            ? TransaksiKartuKendali::with('rka')->find($request->integer('transaksi_id'))
            : null;

        $selectedRka = $selectedTransaksi?->rka
            ?? ($request->filled('rka_id') ? Rka::find($request->integer('rka_id')) : null);

        $users = User::orderBy('name')->get(['id', 'name', 'username', 'role']);

        $pejabatPresets = [
            'pa' => [
                'nama' => 'Dr. H. MEIDY HARRIS PRAYOGA, S.E., M.E., CGRE.',
                'pangkat' => 'Pembina Tingkat I / IV/b',
                'nip' => '198405222008031001',
            ],
            'pptk' => [
                'nama' => 'SITI NUR AZIZAH, S.Kom.',
                'pangkat' => '',
                'nip' => '198501122009042004',
            ],
            'bendahara' => [
                'nama' => 'MUHAMMAD SYAHDANI, S.Ak.',
                'pangkat' => '',
                'nip' => '197509012009011006',
            ],
        ];

        return compact('rkas', 'transaksis', 'selectedTransaksi', 'selectedRka', 'users', 'pejabatPresets');
    };

    // Rute untuk Template SPJ Makan Minum
    Route::get('/template-surat/spj', function (\Illuminate\Http\Request $request) use ($buildSpjContext) {
        return view('template_surat.spj', $buildSpjContext($request));
    })->name('template.spj');

    // Rute untuk Template SPJ Narasumber
    Route::get('/template-surat/spj-narasumber', function (\Illuminate\Http\Request $request) use ($buildSpjContext) {
        return view('template_surat.spj_narasumber', $buildSpjContext($request));
    })->name('template.spj_narasumber');

    // Rute untuk Template SPJ Moderator
    Route::get('/template-surat/spj-moderator', function (\Illuminate\Http\Request $request) use ($buildSpjContext) {
        return view('template_surat.spj_moderator', $buildSpjContext($request));
    })->name('template.spj_moderator');

    // Rute untuk Template SPJ HKI
    Route::get('/template-surat/spj-hki', function (\Illuminate\Http\Request $request) use ($buildSpjContext) {
        return view('template_surat.spj_hki', $buildSpjContext($request));
    })->name('template.spj_hki');

    // Rute untuk Template SPJ Barang / Bahan Cetak / Suvenir / PDL
    Route::get('/template-surat/spj-barang', function (\Illuminate\Http\Request $request) use ($buildSpjContext) {
        return view('template_surat.spj_barang', $buildSpjContext($request));
    })->name('template.spj_barang');

    // Rute untuk Template SPJ Tenaga Ahli & Laboratorium
    Route::get('/template-surat/spj-tenaga-ahli', function (\Illuminate\Http\Request $request) use ($buildSpjContext) {
        return view('template_surat.spj_tenaga_ahli', $buildSpjContext($request));
    })->name('template.spj_tenaga_ahli');

    // Rute untuk Template SPJ Tenaga Pendukung (Administrasi & Kebersihan Non-ASN)
    Route::get('/template-surat/spj-tenaga-pendukung', function (\Illuminate\Http\Request $request) use ($buildSpjContext) {
        return view('template_surat.spj_tenaga_pendukung', $buildSpjContext($request));
    })->name('template.spj_tenaga_pendukung');

    // Rute untuk Template SPJ Penyelenggaraan Acara (EO) & Publikasi Media
    Route::get('/template-surat/spj-event-publikasi', function (\Illuminate\Http\Request $request) use ($buildSpjContext) {
        return view('template_surat.spj_event_publikasi', $buildSpjContext($request));
    })->name('template.spj_event_publikasi');

    // Rute untuk Template SPJ Honorarium Pengadaan Barang/Jasa (PBJ)
    Route::get('/template-surat/spj-honor-pbj', function (\Illuminate\Http\Request $request) use ($buildSpjContext) {
        return view('template_surat.spj_honor_pbj', $buildSpjContext($request));
    })->name('template.spj_honor_pbj');

    // Rute untuk Template SPJ Hadiah Perlombaan Inovasi
    Route::get('/template-surat/spj-hadiah-lomba', function (\Illuminate\Http\Request $request) use ($buildSpjContext) {
        return view('template_surat.spj_hadiah_lomba', $buildSpjContext($request));
    })->name('template.spj_hadiah_lomba');
        
    // Rute Kartu Kendali
    Route::get('/kartu-kendali', [KartuKendaliController::class, 'index'])->name('kartukendali.index');
    Route::middleware('permission:kelola kartu kendali|import rka sipd')->group(function () {
        Route::post('/kartu-kendali/rka/preview-pdf', [KartuKendaliController::class, 'previewPdf'])->name('kartukendali.rka.preview');
        Route::post('/kartu-kendali/rka/import', [KartuKendaliController::class, 'importRka'])->name('kartukendali.rka.import');
        Route::post('/kartu-kendali/rka', [KartuKendaliController::class, 'storeRka'])->name('kartukendali.rka.store');
        Route::post('/kartu-kendali/rka/destroy-selected', [KartuKendaliController::class, 'destroySelectedRka'])
            ->name('kartukendali.rka.destroySelected');
        Route::post('/kartu-kendali/rka/destroy-all', [KartuKendaliController::class, 'destroyAllRka'])
            ->name('kartukendali.rka.destroyAll');
        Route::put('/kartu-kendali/rka/{rka}', [KartuKendaliController::class, 'updateRka'])->name('kartukendali.rka.update');
        Route::delete('/kartu-kendali/rka/{rka}', [KartuKendaliController::class, 'destroyRka'])->name('kartukendali.rka.destroy');
    });
    Route::middleware('permission:kelola kartu kendali|input transaksi kartu kendali')->group(function () {
        Route::post('/kartu-kendali', [KartuKendaliController::class, 'store'])->name('kartukendali.store');
        Route::put('/kartu-kendali/{id}', [KartuKendaliController::class, 'update'])->name('kartukendali.update');
        Route::delete('/kartu-kendali/{id}', [KartuKendaliController::class, 'destroy'])->name('kartukendali.destroy');
    });
    
    // Rute RBAC & Manajemen Menu (role:Admin)
    Route::middleware('role:Admin')->group(function () {
        Route::resource('users', UserController::class);

        Route::get('roles/{role}/menus', [RoleController::class, 'editMenus'])->name('roles.menus');
        Route::put('roles/{role}/menus', [RoleController::class, 'updateMenus'])->name('roles.menus.update');
        Route::get('roles/{role}/permissions', [RoleController::class, 'editPermissions'])->name('roles.permissions');
        Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('roles.permissions.update');
        Route::resource('roles', RoleController::class);

        Route::resource('permissions', PermissionController::class);
        Route::resource('menus', MenuController::class);
    });

    // Rute Pengaturan Akun
    Route::get('/settings/profile', [AccountSettingController::class, 'profile'])->name('settings.profile');
    Route::patch('/settings/profile', [AccountSettingController::class, 'updateProfile'])->name('settings.profile.update');
    Route::get('/settings/password', [AccountSettingController::class, 'password'])->name('settings.password');
    Route::put('/settings/password', [AccountSettingController::class, 'updatePassword'])->name('settings.password.update');
    Route::get('/settings/theme', [AccountSettingController::class, 'theme'])->name('settings.theme');
    Route::post('/settings/theme', [AccountSettingController::class, 'updateTheme'])->name('settings.theme.update');

    // Rute Developer
    Route::middleware('role:Admin|developer')->group(function () {
        Route::post('/developer/clear-cache', [DeveloperController::class, 'clearCache'])->name('developer.clear-cache');
        Route::post('/developer/generate-dummy', [DeveloperController::class, 'generateDummyData'])->name('developer.generate-dummy');
        Route::post('/developer/impersonate/{id}', [DeveloperController::class, 'impersonate'])->name('developer.impersonate');
    });
    
    // ====================================================================
    // RUTE RKPD: FITUR SMART PREVIEW & PEMOTONG PDF
    // ====================================================================
    Route::get('/rkpd/preview', function () {
        // Arahkan ke folder utama
        $path = public_path('Dokumen RKPD'); 
        
        // Array penampung file yang dikelompokkan
        $pdfFiles = [];
        
        // Scan semua sub-folder di dalam "Dokumen RKPD"
        if(File::exists($path)) {
            $directories = File::directories($path);
            
            foreach($directories as $dir) {
                $folderName = basename($dir); // Mendapatkan nama folder (Contoh: "RKPD 2024")
                $filesInDir = File::files($dir); // Mendapatkan isi file PDF-nya
                
                foreach($filesInDir as $file) {
                    if($file->getExtension() === 'pdf') {
                        // Simpan path lengkap untuk value dropdown
                        $pdfFiles[$folderName][] = [
                            'path' => $folderName . '/' . $file->getFilename(),
                            // Teks yang akan tampil di layar (garis bawah diubah jadi spasi agar rapi)
                            'nama_tampil' => str_replace('_', ' ', $file->getFilenameWithoutExtension()) 
                        ];
                    }
                }
            }
        }

        return view('rkpd.preview', compact('pdfFiles'));
    })->name('rkpd.preview');
    
    Route::post('/rkpd/potong', [RkpdController::class, 'potongPdf'])->name('rkpd.potong');
});

require __DIR__.'/auth.php';