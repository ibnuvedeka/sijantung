<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Menu;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount(['permissions', 'menus'])->paginate(10);
        return view('roles.index', compact('roles'));
    }

    public function create()
    {
        return view('roles.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama peran wajib diisi.',
            'name.unique' => 'Nama peran sudah digunakan.',
        ]);

        Role::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'guard_name' => 'web',
        ]);

        return redirect()->route('roles.index')->with('success', 'Peran berhasil ditambahkan.');
    }

    public function edit(Role $role)
    {
        return view('roles.edit', compact('role'));
    }

    public function update(Request $request, Role $role)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama peran wajib diisi.',
            'name.unique' => 'Nama peran sudah digunakan.',
        ]);

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('roles.index')->with('success', 'Peran berhasil diperbarui.');
    }

    public function destroy(Role $role)
    {
        if ($role->name === 'Admin') {
            return redirect()->route('roles.index')->with('error', 'Peran Admin bawaan tidak dapat dihapus.');
        }

        $role->delete();
        Cache::forever('sijantung_menu_cache_ver', ((int) Cache::get('sijantung_menu_cache_ver', 1)) + 1);

        return redirect()->route('roles.index')->with('success', 'Peran berhasil dihapus.');
    }

    public function editMenus(Role $role)
    {
        $rootMenus = Menu::whereNull('parent_id')
            ->with(['children' => fn($q) => $q->with('children')->orderBy('order')])
            ->orderBy('order')
            ->get();
        $roleMenuIds = $role->menus->pluck('id')->toArray();

        return view('roles.menus', compact('role', 'rootMenus', 'roleMenuIds'));
    }

    public function updateMenus(Request $request, Role $role)
    {
        $menuIds = $request->input('menus', []);
        $role->menus()->sync($menuIds);
        Cache::forever('sijantung_menu_cache_ver', ((int) Cache::get('sijantung_menu_cache_ver', 1)) + 1);

        return redirect()->route('roles.index')->with('success', "Akses menu untuk peran {$role->name} berhasil diperbarui.");
    }

    public function editPermissions(Role $role)
    {
        $permissions = Permission::orderBy('name')->get();
        $rolePermissionIds = $role->permissions->pluck('id')->toArray();

        return view('roles.permissions', compact('role', 'permissions', 'rolePermissionIds'));
    }

    public function updatePermissions(Request $request, Role $role)
    {
        $permissionIds = $request->input('permissions', []);
        $permissions = Permission::whereIn('id', $permissionIds)->get();
        $role->syncPermissions($permissions);

        return redirect()->route('roles.index')->with('success', "Hak akses untuk peran {$role->name} berhasil diperbarui.");
    }
}
