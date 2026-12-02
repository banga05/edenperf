<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Audit;
use App\Support\Notifier;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Rôles du back-office et permissions attribuées à chacun. */
class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::with(['permissions:id', 'users' => fn ($q) => $q->orderBy('name')])->withCount('users')
                ->orderByDesc('is_system')->orderBy('name')->get(),
            'totalPermissions' => Permission::count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.form', $this->formData(new Role(['color' => 'brand'])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $role = Role::create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'description' => $data['description'] ?? null,
            'color' => $data['color'],
            'is_system' => false,
        ]);
        $this->syncPermissions($role, $data['permissions'] ?? []);

        return redirect()->route('admin.roles.index')->with('success', "Rôle « {$role->name} » créé.");
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.form', $this->formData($role));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $this->validated($request, $role);
        // Le « slug » ne change jamais (il sert de repère dans le code, ex. administrateur)
        $role->update(['name' => $data['name'], 'description' => $data['description'] ?? null, 'color' => $data['color']]);
        if (! $role->isAdmin()) {
            $this->syncPermissions($role, $data['permissions'] ?? []);
        }

        return redirect()->route('admin.roles.index')->with('success', "Rôle « {$role->name} » mis à jour.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_system) {
            return back()->withErrors(['role' => 'Ce rôle est protégé et ne peut pas être supprimé.']);
        }
        if ($role->users()->exists()) {
            return back()->withErrors(['role' => 'Ce rôle est attribué à des utilisateurs : changez d\'abord leur rôle.']);
        }

        $name = $role->name;
        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', "Rôle « {$name} » supprimé.");
    }

    private function formData(Role $role): array
    {
        return [
            'role' => $role,
            'catalog' => PermissionCatalog::CATEGORIES,
            'permissions' => Permission::orderBy('position')->get()->keyBy('slug'),
            'granted' => old('permissions', $role->exists ? $role->permissions()->pluck('slug')->all() : []),
            'otherRoles' => Role::with('permissions:id,slug')->where('slug', '!=', Role::ADMIN)
                ->when($role->exists, fn ($q) => $q->whereKeyNot($role->id))->orderBy('name')->get(),
            'members' => $role->exists ? $role->users()->orderBy('name')->get() : collect(),
        ];
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description' => ['nullable', 'string', 'max:300'],
            'color' => ['required', Rule::in(array_keys(PermissionCatalog::COLORS))],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,slug'],
        ], ['name.unique' => 'Un rôle porte déjà ce nom.'], ['name' => 'nom du rôle', 'color' => 'couleur']);
    }

    private function syncPermissions(Role $role, array $slugs): void
    {
        $before = $role->permissions()->pluck('slug')->all();
        $role->permissions()->sync(Permission::whereIn('slug', $slugs)->pluck('id'));
        $added = array_values(array_diff($slugs, $before));
        $removed = array_values(array_diff($before, $slugs));

        // Le journal garde la trace des droits ajoutés / retirés
        if ($added || $removed) {
            $names = Permission::pluck('name', 'slug');
            Notifier::send('role.updated', 'Droits du rôle « '.$role->name.' » modifiés',
                trim(($added ? '+'.count($added).' ' : '').($removed ? '−'.count($removed).' ' : '').'permission(s) · par '.auth()->user()?->name),
                route('admin.roles.edit', $role));
            Audit::log('updated', $role, ['permissions' => [
                $removed ? 'Retirées : '.collect($removed)->map(fn ($s) => $names[$s] ?? $s)->join(', ') : null,
                $added ? 'Ajoutées : '.collect($added)->map(fn ($s) => $names[$s] ?? $s)->join(', ') : null,
            ]]);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'role';
        $slug = $base;
        for ($i = 2; Role::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
