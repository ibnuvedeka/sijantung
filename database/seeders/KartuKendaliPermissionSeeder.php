<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class KartuKendaliPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'kelola kartu kendali',
            'input transaksi kartu kendali',
            'import rka sipd',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $spjRole = Role::where('name', 'SPJ')
            ->where('guard_name', 'web')
            ->first();

        if ($spjRole) {
            $spjRole->givePermissionTo('kelola kartu kendali');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
