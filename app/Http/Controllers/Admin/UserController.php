<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\UserInvitation;
use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use App\Support\Media;
use App\Support\Notifier;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Comptes de l'équipe. Un nouveau compte reçoit une invitation par e-mail
 * et choisit lui-même son mot de passe (personne d'autre ne le connaît).
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $roleId = $request->integer('role') ?: null;
        $status = $request->query('statut');

        $users = User::query()->with('role')
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('job_title', 'like', $like));
            })
            ->when($roleId, fn ($q) => $q->where('role_id', $roleId))
            ->when($status === 'actifs', fn ($q) => $q->where('is_active', true)->whereNotNull('activated_at'))
            ->when($status === 'invitations', fn ($q) => $q->where('is_active', true)->whereNull('activated_at'))
            ->when($status === 'desactives', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('is_active')->orderBy('name')
            ->get();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::withCount('users')->orderByDesc('is_system')->orderBy('name')->get(),
            'filters' => ['q' => $search, 'role' => $roleId, 'statut' => $status],
            'stats' => [
                'total' => User::count(),
                'active' => User::where('is_active', true)->whereNotNull('activated_at')->count(),
                'pending' => User::where('is_active', true)->whereNull('activated_at')->count(),
                'disabled' => User::where('is_active', false)->count(),
                'online' => User::where('last_login_at', '>=', now()->subDay())->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', $this->formData(new User(['is_active' => true, 'role_id' => Role::where('slug', 'commercial')->value('id')])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $user = User::create($data + [
            'is_active' => true,
            'password' => Str::random(48), // inutilisable : la personne choisit le sien via l'invitation
            'invited_by' => $request->user()->id,
        ]);
        $this->storePhoto($request, $user);
        $this->sendInvitation($user, $request->user());
        Notifier::send('user.invited', $user->name.' a été invité(e)', $user->roleLabel().' · par '.$request->user()->name, route('admin.users.show', $user));

        return redirect()->route('admin.users.show', $user)->with('success', "Compte créé. Une invitation a été envoyée à {$user->email}.");
    }

    public function show(User $user): View
    {
        $user->load('role.permissions', 'inviter');
        $granted = $user->isAdmin() ? array_keys(PermissionCatalog::flat()) : $user->permissionSlugs();

        return view('admin.users.show', [
            'user' => $user,
            'granted' => $granted,
            'catalog' => PermissionCatalog::CATEGORIES,
            'logs' => AuditLog::where('user_id', $user->id)->latest('id')->take(15)->get(),
            'counts' => [
                'actions' => AuditLog::where('user_id', $user->id)->whereIn('action', ['created', 'updated', 'deleted'])->count(),
                'notes' => Activity::where('user_id', $user->id)->count(),
                'logins' => AuditLog::where('user_id', $user->id)->where('action', 'login')->count(),
            ],
        ]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', $this->formData($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        $isSelf = $user->is($request->user());

        // Garde-fous : on ne change pas son propre rôle, et il reste toujours un administrateur actif
        if ($isSelf && (int) $data['role_id'] !== (int) $user->role_id) {
            throw ValidationException::withMessages(['role_id' => 'Vous ne pouvez pas changer votre propre rôle.']);
        }
        $newRole = Role::find($data['role_id']);
        if ($user->isAdmin() && $user->is_active && ! $newRole->isAdmin() && $this->otherActiveAdmins($user) === 0) {
            throw ValidationException::withMessages(['role_id' => 'Il doit rester au moins un administrateur actif.']);
        }

        $user->update($data);
        $this->storePhoto($request, $user);

        return redirect()->route('admin.users.show', $user)->with('success', 'Compte mis à jour.');
    }

    /** Activer / désactiver en un clic. */
    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Vous ne pouvez pas désactiver votre propre compte.']);
        }
        if ($user->is_active && $user->isAdmin() && $this->otherActiveAdmins($user) === 0) {
            return back()->withErrors(['user' => 'Il doit rester au moins un administrateur actif.']);
        }

        $user->is_active = ! $user->is_active;
        if (! $user->is_active) {
            $user->remember_token = Str::random(60); // coupe aussi « Rester connecté »
        }
        $user->save();
        Notifier::send('user.deactivated', 'Compte de '.$user->name.($user->is_active ? ' réactivé' : ' désactivé'), 'Par '.$request->user()->name, route('admin.users.show', $user));

        return back()->with('success', $user->is_active
            ? "Compte de {$user->name} réactivé."
            : "Compte de {$user->name} désactivé : il est déconnecté et ne peut plus se connecter.");
    }

    public function invite(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->is_active, 404);
        $this->sendInvitation($user, $request->user());

        return back()->with('success', $user->isPending()
            ? "Invitation renvoyée à {$user->email}."
            : "Lien pour choisir un nouveau mot de passe envoyé à {$user->email}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Vous ne pouvez pas supprimer votre propre compte.']);
        }
        if ($user->isAdmin() && $user->is_active && $this->otherActiveAdmins($user) === 0) {
            return back()->withErrors(['user' => 'Il doit rester au moins un administrateur actif.']);
        }

        $name = $user->name;
        Media::delete($user->photo);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', "Compte de {$name} supprimé.");
    }

    public function export(): StreamedResponse
    {
        $users = User::with('role')->orderBy('name')->get();

        return response()->streamDownload(function () use ($users) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // accents corrects dans Excel
            fputcsv($out, ['Nom', 'E-mail', 'Fonction', 'Téléphone', 'Rôle', 'Statut', 'Dernière connexion', 'Créé le'], ';');
            foreach ($users as $u) {
                fputcsv($out, [
                    $u->name, $u->email, $u->job_title, $u->phone, $u->roleLabel(), $u->statusMeta()[0],
                    $u->last_login_at?->timezone('Africa/Dakar')->format('d/m/Y H:i'), $u->created_at->timezone('Africa/Dakar')->format('d/m/Y'),
                ], ';');
            }
            fclose($out);
        }, 'utilisateurs-eden-performances-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function formData(User $user): array
    {
        return [
            'user' => $user,
            'roles' => Role::with('permissions:id,slug')->withCount('users')->orderByDesc('is_system')->orderBy('name')->get(),
            'catalog' => PermissionCatalog::CATEGORIES,
        ];
    }

    /** @return array{name: string, email: string, job_title: ?string, phone: ?string, role_id: int} */
    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_id' => ['required', 'exists:roles,id'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'email.unique' => 'Un compte existe déjà avec cet e-mail.',
            'role_id.required' => 'Choisissez un rôle.',
        ], ['name' => 'nom', 'email' => 'e-mail', 'job_title' => 'fonction', 'phone' => 'téléphone', 'role_id' => 'rôle', 'photo_file' => 'photo']);

        unset($data['photo_file'], $data['remove_photo']);

        return $data;
    }

    private function storePhoto(Request $request, User $user): void
    {
        if ($request->hasFile('photo_file')) {
            $user->update(['photo' => Media::replace($request->file('photo_file'), 'equipe', $user->photo, 600)]);
        } elseif ($request->boolean('remove_photo') && $user->photo) {
            Media::delete($user->photo);
            $user->update(['photo' => null]);
        }
    }

    private function otherActiveAdmins(User $user): int
    {
        return User::where('is_active', true)->whereKeyNot($user->id)
            ->whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))->count();
    }

    private function sendInvitation(User $user, ?User $inviter): void
    {
        $token = Password::broker()->createToken($user);
        Mail::to($user->email)->send(new UserInvitation($user, $token, $inviter));
        Audit::log('invited', $user, label: $user->name.' ('.$user->email.')');
    }
}
