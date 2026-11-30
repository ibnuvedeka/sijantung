<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    public function index()
    {
        $permissions = Permission::with('roles')->paginate(10);
        return view('permissions.index', compact('permissions'));
    }

    public function create()
    {
        $roles = Role::all();
        return view('permissions.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name'],
            'guard_name' => ['required', 'string', 'max:50'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,name'],
        ], [
            'name.required' => 'Nama hak akses wajib diisi.',
            'name.unique' => 'Nama hak akses sudah ada.',
            'guard_name.required' => 'Guard name wajib diisi.',
        ]);

        $permission = Permission::create([
            'name' => $validated['name'],
            'guard_name' => $validated['guard_name'] ?? 'web',
        ]);

        if (!empty($validated['roles'])) {
            $permission->syncRoles($validated['roles']);
        }

        return redirect()->route('permissions.index')->with('success', 'Hak akses berhasil ditambahkan.');
    }

    public function edit(Permission $permission)
    {
        $roles = Role::all();
        $permissionRoles = $permission->roles->pluck('name')->toArray();
        return view('permissions.edit', compact('permission', 'roles', 'permissionRoles'));
    }

    public function update(Request $request, Permission $permission)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')->ignore($permission->id)],
            'guard_name' => ['required', 'string', 'max:50'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,name'],
        ], [
            'name.required' => 'Nama hak akses wajib diisi.',
            'name.unique' => 'Nama hak akses sudah ada.',
            'guard_name.required' => 'Guard name wajib diisi.',
        ]);

        $permission->update([
            'name' => $validated['name'],
            'guard_name' => $validated['guard_name'] ?? 'web',
        ]);

        $permission->syncRoles($validated['roles'] ?? []);

        return redirect()->route('permissions.index')->with('success', 'Hak akses berhasil diperbarui.');
    }

    public function destroy(Permission $permission)
    {
        $permission->delete();
        return redirect()->route('permissions.index')->with('success', 'Hak akses berhasil dihapus.');
    }
}
