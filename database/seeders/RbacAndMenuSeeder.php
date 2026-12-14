<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Menu;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RbacAndMenuSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Roles
        $adminRole = Role::firstOrCreate(
            ['name' => 'Admin'],
            [
                'guard_name' => 'web',
                'description' => 'Administrator Sistem dengan Hak Akses Penuh'
            ]
        );

        $userRole = Role::firstOrCreate(
            ['name' => 'User'],
            [
                'guard_name' => 'web',
                'description' => 'Pengguna Standar Aplikasi SIJANTUNG'
            ]
        );

        // 2. Permissions
        $permissions = [
            'kelola pengguna',
            'kelola peran',
            'kelola hak akses',
            'kelola menu',
            'kelola pengaturan akun',
            'kelola surat',
            'kelola kartu kendali',
            'kelola rkpd',
        ];

        foreach ($permissions as $permName) {
            Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
        }

        // Grant all permissions to Admin
        $adminRole->syncPermissions(Permission::all());

        // 3. Clear existing menus & relationships to seed cleanly
        // Alternatively, use updateOrCreate
        $menusToSeed = [
            [
                'name' => 'Dashboard',
                'path' => 'dashboard',
                'icon_name' => 'dashboard',
                'order' => 1,
                'parent_id' => null,
                'for_user' => true,
            ],
            [
                'name' => 'Kartu Kendali Anggaran',
                'path' => 'kartu-kendali',
                'icon_name' => 'credit-card',
                'order' => 2,
                'parent_id' => null,
                'for_user' => true,
            ],
            [
                'name' => 'Template & Monitoring SPJ',
                'path' => 'template-keuangan',
                'icon_name' => 'banknotes',
                'order' => 3,
                'parent_id' => null,
                'for_user' => true,
            ],
            [
                'name' => 'Arsip & Agenda Surat',
                'path' => 'surat',
                'icon_name' => 'document',
                'order' => 4,
                'parent_id' => null,
                'for_user' => true,
            ],
            [
                'name' => 'Buat Surat Dinas',
                'path' => '#',
                'icon_name' => 'envelope',
                'order' => 5,
                'parent_id' => null,
                'for_user' => true,
                'children' => [
                    [
                        'name' => 'Surat Undangan',
                        'path' => 'template-surat/undangan',
                        'icon_name' => '',
                        'order' => 1,
                        'for_user' => true,
                    ],
                    [
                        'name' => 'Surat Keluar Biasa',
                        'path' => 'template-surat/keluar-biasa',
                        'icon_name' => '',
                        'order' => 2,
                        'for_user' => true,
                    ],
                ],
            ],
            [
                'name' => 'Dokumen RKPD',
                'path' => 'rkpd/preview',
                'icon_name' => 'scissors',
                'order' => 6,
                'parent_id' => null,
                'for_user' => true,
            ],
            [
                'name' => 'Administrasi Sistem',
                'path' => '#',
                'icon_name' => 'cog',
                'order' => 7,
                'parent_id' => null,
                'for_user' => false,
                'children' => [
                    [
                        'name' => 'Pengguna',
                        'path' => 'users',
                        'icon_name' => 'users',
                        'order' => 1,
                        'for_user' => false,
                    ],
                    [
                        'name' => 'Peran (Role)',
                        'path' => 'roles',
                        'icon_name' => 'shield-check',
                        'order' => 2,
                        'for_user' => false,
                    ],
                    [
                        'name' => 'Hak Akses',
                        'path' => 'permissions',
                        'icon_name' => 'key',
                        'order' => 3,
                        'for_user' => false,
                    ],
                    [
                        'name' => 'Struktur Menu',
                        'path' => 'menus',
                        'icon_name' => 'bars-3',
                        'order' => 4,
                        'for_user' => false,
                    ],
                ],
            ],
            [
                'name' => 'Pengaturan Akun',
                'path' => '#',
                'icon_name' => 'user-circle',
                'order' => 8,
                'parent_id' => null,
                'for_user' => true,
                'children' => [
                    [
                        'name' => 'Profil Saya',
                        'path' => 'settings/profile',
                        'icon_name' => 'user',
                        'order' => 1,
                        'for_user' => true,
                    ],
                    [
                        'name' => 'Ubah Kata Sandi',
                        'path' => 'settings/password',
                        'icon_name' => 'lock-closed',
                        'order' => 2,
                        'for_user' => true,
                    ],
                    [
                        'name' => 'Tampilan',
                        'path' => '#',
                        'icon_name' => 'swatch',
                        'order' => 3,
                        'for_user' => true,
                        'children' => [
                            [
                                'name' => 'Tema Aplikasi',
                                'path' => 'settings/theme',
                                'icon_name' => 'paint-brush',
                                'order' => 1,
                                'for_user' => true,
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $userMenuIds = [];
        $allMenuIds = [];

        $createMenuRecursive = function(array $item, ?int $parentId) use (&$createMenuRecursive, &$userMenuIds, &$allMenuIds) {
            $menu = Menu::updateOrCreate(
                [
                    'name' => $item['name'],
                    'parent_id' => $parentId,
                ],
                [
                    'path' => $item['path'],
                    'icon_name' => $item['icon_name'],
                    'order' => $item['order'],
                ]
            );

            $allMenuIds[] = $menu->id;
            if (!empty($item['for_user'])) {
                $userMenuIds[] = $menu->id;
            }

            if (!empty($item['children'])) {
                foreach ($item['children'] as $child) {
                    $createMenuRecursive($child, $menu->id);
                }
            }
        };

        foreach ($menusToSeed as $menuData) {
            $createMenuRecursive($menuData, null);
        }

        // Grant Admin role full access to all menus
        $adminRole->menus()->sync($allMenuIds);

        // Grant User role access to user menus
        $userRole->menus()->sync($userMenuIds);

        // 4. Assign Admin role to existing developer/admin users
        $allUsers = User::all();
        foreach ($allUsers as $u) {
            if (in_array($u->role, ['developer', 'admin']) || str_contains(strtolower($u->name), 'admin')) {
                $u->assignRole($adminRole);
            } else {
                $u->assignRole($userRole);
            }
        }

        // Ensure at least one admin exists
        if (User::role('Admin')->count() === 0 && $allUsers->isNotEmpty()) {
            $allUsers->first()->assignRole($adminRole);
        }
    }
}
