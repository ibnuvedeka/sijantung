<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::with(['parent', 'roles'])->orderByRaw('COALESCE(parent_id, id), parent_id IS NOT NULL, `order` ASC')->paginate(15);
        return view('menus.index', compact('menus'));
    }

    public function create()
    {
        $parents = Menu::orderBy('name')->get();
        $roles = Role::all();
        return view('menus.create', compact('parents', 'roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'path' => ['nullable', 'string', 'max:255'],
            'icon_name' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:menus,id'],
            'order' => ['required', 'integer'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,id'],
        ], [
            'name.required' => 'Nama menu wajib diisi.',
            'order.required' => 'Nomor urutan wajib diisi.',
            'order.integer' => 'Nomor urutan harus berupa angka.',
        ]);

        $menu = Menu::create([
            'name' => $validated['name'],
            'path' => $validated['path'] ?? null,
            'icon_name' => $validated['icon_name'] ?? null,
            'parent_id' => $validated['parent_id'] ?: null,
            'order' => (int) $validated['order'],
        ]);

        if (!empty($validated['roles'])) {
            $menu->roles()->sync($validated['roles']);
        }

        $this->bumpMenuCacheVersion();

        return redirect()->route('menus.index')->with('success', 'Menu berhasil ditambahkan.');
    }

    public function edit(Menu $menu)
    {
        $parents = Menu::where('id', '!=', $menu->id)->orderBy('name')->get();
        $roles = Role::all();
        $menuRoleIds = $menu->roles->pluck('id')->toArray();
        return view('menus.edit', compact('menu', 'parents', 'roles', 'menuRoleIds'));
    }

    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'path' => ['nullable', 'string', 'max:255'],
            'icon_name' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:menus,id'],
            'order' => ['required', 'integer'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,id'],
        ], [
            'name.required' => 'Nama menu wajib diisi.',
            'order.required' => 'Nomor urutan wajib diisi.',
            'order.integer' => 'Nomor urutan harus berupa angka.',
        ]);

        if ($validated['parent_id'] == $menu->id) {
            $validated['parent_id'] = null;
        }

        $menu->update([
            'name' => $validated['name'],
            'path' => $validated['path'] ?? null,
            'icon_name' => $validated['icon_name'] ?? null,
            'parent_id' => $validated['parent_id'] ?: null,
            'order' => (int) $validated['order'],
        ]);

        $menu->roles()->sync($validated['roles'] ?? []);
        $this->bumpMenuCacheVersion();

        return redirect()->route('menus.index')->with('success', 'Menu berhasil diperbarui.');
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();
        $this->bumpMenuCacheVersion();

        return redirect()->route('menus.index')->with('success', 'Menu berhasil dihapus.');
    }

    private function bumpMenuCacheVersion(): void
    {
        Cache::forever('sijantung_menu_cache_ver', ((int) Cache::get('sijantung_menu_cache_ver', 1)) + 1);
    }
}
