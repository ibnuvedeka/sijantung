<?php

use App\Http\Controllers\AccountSettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeveloperController;
use App\Http\Controllers\KartuKendaliController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PejabatSpjController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RekananSpjController;
use App\Http\Controllers\RkpdController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SpjDocumentController;
use App\Http\Controllers\SpjTemplateController;
use App\Http\Controllers\SuratController;
use App\Http\Controllers\TemplateSuratExportController;
use App\Http\Controllers\TujuanSuratController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'welcome']);

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Rute untuk fitur CRUD Surat & Template Surat Administrasi
    Route::middleware('permission:kelola surat')->group(function () {
        Route::get('/surat/next-number', [SuratController::class, 'nextNumber'])->name('surat.nextNumber');
        Route::resource('surat', SuratController::class)->except(['store']);
        Route::get('/template-surat/undangan', [TujuanSuratController::class, 'viewUndangan'])->name('template.undangan');
        Route::get('/template-surat/keluar-biasa', [TujuanSuratController::class, 'viewKeluarBiasa'])->name('template.keluar_biasa');
        Route::post('/template-surat/export-word', [TemplateSuratExportController::class, 'exportWord'])->name('template.surat.exportWord');

        // Master CRUD Daftar Tujuan Surat / SKPD
        Route::get('/tujuan-surat', [TujuanSuratController::class, 'index'])->name('tujuan_surat.index');
        Route::post('/tujuan-surat', [TujuanSuratController::class, 'store'])->name('tujuan_surat.store');
        Route::put('/tujuan-surat/{tujuanSurat}', [TujuanSuratController::class, 'update'])->name('tujuan_surat.update');
        Route::patch('/tujuan-surat/{tujuanSurat}/toggle-plt', [TujuanSuratController::class, 'togglePlt'])->name('tujuan_surat.togglePlt');
        Route::delete('/tujuan-surat/{tujuanSurat}', [TujuanSuratController::class, 'destroy'])->name('tujuan_surat.destroy');
    });

    // Endpoint store surat juga diizinkan bagi pengguna Kartu Kendali saat mencetak arsip SPJ
    Route::post('/surat', [SuratController::class, 'store'])
        ->middleware('permission:kelola surat|kelola kartu kendali|input transaksi kartu kendali')
        ->name('surat.store');

    // Rute Kartu Kendali & Template Keuangan / SPJ
    Route::middleware('permission:kelola kartu kendali|input transaksi kartu kendali|import rka sipd')->group(function () {
        Route::get('/template-keuangan', [SpjTemplateController::class, 'index'])->name('template_keuangan.index');

        Route::get('/template-surat/spj', [SpjTemplateController::class, 'spj'])->name('template.spj');
        Route::get('/template-surat/spj-narasumber', [SpjTemplateController::class, 'spjNarasumber'])->name('template.spj_narasumber');
        Route::get('/template-surat/spj-moderator', [SpjTemplateController::class, 'spjModerator'])->name('template.spj_moderator');
        Route::get('/template-surat/spj-hki', [SpjTemplateController::class, 'spjHki'])->name('template.spj_hki');
        Route::get('/template-surat/spj-barang', [SpjTemplateController::class, 'spjBarang'])->name('template.spj_barang');
        Route::get('/template-surat/spj-tenaga-ahli', [SpjTemplateController::class, 'spjTenagaAhli'])->name('template.spj_tenaga_ahli');
        Route::get('/template-surat/spj-tenaga-pendukung', [SpjTemplateController::class, 'spjTenagaPendukung'])->name('template.spj_tenaga_pendukung');
        Route::get('/template-surat/spj-event-publikasi', [SpjTemplateController::class, 'spjEventPublikasi'])->name('template.spj_event_publikasi');
        Route::get('/template-surat/spj-honor-pbj', [SpjTemplateController::class, 'spjHonorPbj'])->name('template.spj_honor_pbj');
        Route::get('/template-surat/spj-hadiah-lomba', [SpjTemplateController::class, 'spjHadiahLomba'])->name('template.spj_hadiah_lomba');

        Route::get('/kartu-kendali', [KartuKendaliController::class, 'index'])->name('kartukendali.index');
        Route::get('/kartu-kendali/export-csv', [KartuKendaliController::class, 'exportCsv'])->name('kartukendali.exportCsv');
        Route::get('/spj-documents/transaksi/{transaksi}/payload', [SpjDocumentController::class, 'transaksiPayload'])
            ->whereNumber('transaksi')
            ->name('spj_documents.transaksiPayload');
    });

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
        Route::post('/kartu-kendali/{id}/spj-draft', [KartuKendaliController::class, 'saveSpjDraft'])
            ->whereNumber('id')
            ->name('kartukendali.spj.saveDraft');
        Route::put('/kartu-kendali/{id}', [KartuKendaliController::class, 'update'])
            ->whereNumber('id')
            ->name('kartukendali.update');
        Route::delete('/kartu-kendali/{id}', [KartuKendaliController::class, 'destroy'])
            ->whereNumber('id')
            ->name('kartukendali.destroy');

        // Modul Data & Monitoring Hasil SPJ
        Route::get('/spj-documents/export-csv', [SpjDocumentController::class, 'exportCsv'])->name('spj_documents.exportCsv');
        Route::post('/spj-documents/save', [SpjDocumentController::class, 'save'])->name('spj_documents.save');
        Route::patch('/spj-documents/{spjDocument}/status', [SpjDocumentController::class, 'updateStatus'])->name('spj_documents.updateStatus');
        Route::patch('/spj-documents/{spjDocument}/toggle-lock', [SpjDocumentController::class, 'toggleLock'])->name('spj_documents.toggleLock');
        Route::post('/spj-documents/{spjDocument}/upload-final', [SpjDocumentController::class, 'uploadFinalPdf'])->name('spj_documents.uploadFinal');
        Route::delete('/spj-documents/{spjDocument}/upload-final', [SpjDocumentController::class, 'deleteFinalPdf'])->name('spj_documents.deleteFinal');
        Route::post('/spj-documents/{spjDocument}/duplicate', [SpjDocumentController::class, 'duplicate'])->name('spj_documents.duplicate');
        Route::delete('/spj-documents/{spjDocument}', [SpjDocumentController::class, 'destroy'])->name('spj_documents.destroy');

        // Master Rekanan & Pejabat Penandatangan SPJ
        Route::get('/master-spj/rekanan', [RekananSpjController::class, 'index'])->name('master_spj.rekanan.index');
        Route::post('/master-spj/rekanan', [RekananSpjController::class, 'store'])->name('master_spj.rekanan.store');
        Route::put('/master-spj/rekanan/{rekananSpj}', [RekananSpjController::class, 'update'])->name('master_spj.rekanan.update');
        Route::delete('/master-spj/rekanan/{rekananSpj}', [RekananSpjController::class, 'destroy'])->name('master_spj.rekanan.destroy');

        Route::get('/master-spj/pejabat', [PejabatSpjController::class, 'index'])->name('master_spj.pejabat.index');
        Route::post('/master-spj/pejabat', [PejabatSpjController::class, 'store'])->name('master_spj.pejabat.store');
        Route::put('/master-spj/pejabat/{pejabatSpj}', [PejabatSpjController::class, 'update'])->name('master_spj.pejabat.update');
        Route::patch('/master-spj/pejabat/{pejabatSpj}/set-default', [PejabatSpjController::class, 'setDefault'])->name('master_spj.pejabat.setDefault');
        Route::delete('/master-spj/pejabat/{pejabatSpj}', [PejabatSpjController::class, 'destroy'])->name('master_spj.pejabat.destroy');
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
    Route::middleware('permission:kelola rkpd')->group(function () {
        Route::get('/rkpd/preview', [DashboardController::class, 'rkpdPreview'])->name('rkpd.preview');
        Route::post('/rkpd/potong', [RkpdController::class, 'potongPdf'])->name('rkpd.potong');
    });
});

require __DIR__.'/auth.php';

// Override closure route dari auth.php agar php artisan route:cache dapat dijalankan bersih
Route::get('/halaman-rahasia', [DashboardController::class, 'halamanRahasia'])
    ->middleware(['auth', 'role:Admin|developer']);
