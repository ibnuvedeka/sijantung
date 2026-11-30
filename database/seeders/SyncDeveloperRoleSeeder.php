<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\User;
use App\Models\Menu;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SyncDeveloperRoleSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Ensure Spatie role 'developer' exists
        $devRole = Role::firstOrCreate(
            ['name' => 'developer'],
            [
                'guard_name' => 'web',
                'description' => 'Pengembang Sistem dengan Hak Akses Penuh'
            ]
        );

        // Ensure Spatie role 'Admin' exists
        $adminRole = Role::firstOrCreate(
            ['name' => 'Admin'],
            [
                'guard_name' => 'web',
                'description' => 'Administrator Sistem dengan Hak Akses Penuh'
            ]
        );

        // 2. Sync all existing permissions to 'developer'
        $allPermissions = Permission::all();
        $devRole->syncPermissions($allPermissions);

        // Also sync all menus to developer role
        $allMenuIds = Menu::pluck('id')->toArray();
        if (!empty($allMenuIds)) {
            $devRole->menus()->sync($allMenuIds);
        }

        // 3. Assign developer role (in addition to Admin) to users with legacy users.role = 'developer' (ibnu and agusjawa)
        $developerUsers = User::where('role', 'developer')
            ->orWhereIn('username', ['ibnu', 'agusjawa'])
            ->get();

        foreach ($developerUsers as $user) {
            $user->assignRole([$adminRole, $devRole]);
        }
    }
}
