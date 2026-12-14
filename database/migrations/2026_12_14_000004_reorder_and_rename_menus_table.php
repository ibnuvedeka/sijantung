<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('menus')) {
            return;
        }

        $now = now();

        $updateByPath = function (string $path, string $name, int $order) use ($now): void {
            DB::table('menus')
                ->where('path', $path)
                ->update([
                    'name' => $name,
                    'order' => $order,
                    'updated_at' => $now,
                ]);
        };

        $updateParentByChildPath = function (string $childPath, string $fallbackName, string $name, int $order) use ($now): void {
            $child = DB::table('menus')->where('path', $childPath)->first();
            if ($child && !empty($child->parent_id)) {
                DB::table('menus')
                    ->where('id', $child->parent_id)
                    ->update([
                        'name' => $name,
                        'order' => $order,
                        'updated_at' => $now,
                    ]);

                return;
            }

            DB::table('menus')
                ->where('path', '#')
                ->where('name', $fallbackName)
                ->update([
                    'name' => $name,
                    'order' => $order,
                    'updated_at' => $now,
                ]);
        };

        // Level 1: Menu Utama & Kelompok
        $updateByPath('dashboard', 'Dashboard', 1);
        $updateByPath('kartu-kendali', 'Kartu Kendali Anggaran', 2);
        $updateByPath('template-keuangan', 'Template & Monitoring SPJ', 3);
        $updateByPath('surat', 'Arsip & Agenda Surat', 4);

        $updateParentByChildPath('template-surat/undangan', 'Template Surat', 'Buat Surat Dinas', 5);
        $updateByPath('template-surat/undangan', 'Surat Undangan', 1);
        $updateByPath('template-surat/keluar-biasa', 'Surat Keluar Biasa', 2);

        $updateByPath('rkpd/preview', 'Dokumen RKPD', 6);

        $updateParentByChildPath('users', 'Pengaturan', 'Administrasi Sistem', 7);
        $updateByPath('users', 'Pengguna', 1);
        $updateByPath('roles', 'Peran (Role)', 2);
        $updateByPath('permissions', 'Hak Akses', 3);
        $updateByPath('menus', 'Struktur Menu', 4);

        $updateParentByChildPath('settings/profile', 'Pengaturan Akun', 'Pengaturan Akun', 8);
        $updateByPath('settings/profile', 'Profil Saya', 1);
        $updateByPath('settings/password', 'Ubah Kata Sandi', 2);

        $updateParentByChildPath('settings/theme', 'Tampilan', 'Tampilan', 3);
        $updateByPath('settings/theme', 'Tema Aplikasi', 1);
    }

    public function down(): void
    {
        if (!Schema::hasTable('menus')) {
            return;
        }

        $now = now();

        $updateByPath = function (string $path, string $name, int $order) use ($now): void {
            DB::table('menus')
                ->where('path', $path)
                ->update([
                    'name' => $name,
                    'order' => $order,
                    'updated_at' => $now,
                ]);
        };

        $updateParentByChildPath = function (string $childPath, string $fallbackName, string $name, int $order) use ($now): void {
            $child = DB::table('menus')->where('path', $childPath)->first();
            if ($child && !empty($child->parent_id)) {
                DB::table('menus')
                    ->where('id', $child->parent_id)
                    ->update([
                        'name' => $name,
                        'order' => $order,
                        'updated_at' => $now,
                    ]);

                return;
            }

            DB::table('menus')
                ->where('path', '#')
                ->where('name', $fallbackName)
                ->update([
                    'name' => $name,
                    'order' => $order,
                    'updated_at' => $now,
                ]);
        };

        $updateByPath('dashboard', 'Dashboard', 1);
        $updateByPath('surat', 'Data Surat', 2);
        $updateByPath('kartu-kendali', 'Kartu Kendali (SPJ)', 3);
        $updateByPath('rkpd/preview', 'Potong RKPD', 4);
        $updateByPath('template-keuangan', 'Template Keuangan', 5);

        $updateParentByChildPath('template-surat/undangan', 'Buat Surat Dinas', 'Template Surat', 6);
        $updateByPath('template-surat/undangan', 'Surat Undangan', 1);
        $updateByPath('template-surat/keluar-biasa', 'Surat Keluar Biasa', 2);

        $updateParentByChildPath('users', 'Administrasi Sistem', 'Pengaturan', 7);
        $updateByPath('users', 'Manajemen Pengguna', 1);
        $updateByPath('roles', 'Manajemen Peran', 2);
        $updateByPath('permissions', 'Manajemen Hak Akses', 3);
        $updateByPath('menus', 'Manajemen Menu', 4);

        $updateParentByChildPath('settings/profile', 'Pengaturan Akun', 'Pengaturan Akun', 8);
        $updateByPath('settings/profile', 'Profil', 1);
        $updateByPath('settings/password', 'Kata Sandi', 2);

        $updateParentByChildPath('settings/theme', 'Tampilan', 'Tampilan', 3);
        $updateByPath('settings/theme', 'Desainer Tema', 1);
    }
};
