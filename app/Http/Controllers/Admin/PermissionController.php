<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Catalogue des permissions. Elles sont définies dans le code (chaque écran les vérifie) :
 * on peut ici renommer une permission ou préciser sa description, et voir quels rôles l'ont.
 */
class PermissionController extends Controller
{
    public function index(): View
    {
        return view('admin.permissions.index', [
            'catalog' => PermissionCatalog::CATEGORIES,
            'permissions' => Permission::with('roles')->orderBy('position')->get()->keyBy('slug'),
            'roles' => Role::withCount('users')->orderByDesc('is_system')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Permission $permission): RedirectResponse
    {
        $permission->update($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:300'],
        ], [], ['name' => 'nom']));

        return back()->with('success', "Permission « {$permission->name} » mise à jour.");
    }
}
