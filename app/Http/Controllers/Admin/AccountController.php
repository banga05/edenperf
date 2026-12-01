<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuoteRequest;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $previous = $request->session()->get('previous_login', []);

        return view('admin.account', [
            'user' => $user,
            'current' => [
                'at' => $user->last_login_at,
                'ip' => $user->last_login_ip,
                'device' => self::device($user->last_login_agent),
            ],
            'previous' => ! empty($previous['at']) ? [
                'at' => Carbon::parse($previous['at']),
                'ip' => $previous['ip'] ?? null,
                'device' => self::device($previous['agent'] ?? null),
            ] : null,
            'stats' => [
                'quotes' => QuoteRequest::whereIn('status', ['contacte', 'devis_envoye', 'gagne', 'perdu'])->count(),
                'registrations' => Registration::whereIn('status', ['confirme', 'paye'])->count(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
        ], [], ['name' => 'nom', 'email' => 'e-mail']);

        $user->update($data);

        return redirect()->to(route('admin.account.edit').'#profil')->with('success', 'Informations mises à jour.');
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:10', 'confirmed', 'different:current_password'],
        ], [
            'password.different' => 'Le nouveau mot de passe doit être différent de l\'actuel.',
        ], ['current_password' => 'mot de passe actuel', 'password' => 'nouveau mot de passe']);

        $request->user()->update(['password' => $request->input('password')]);

        // Les autres appareils connectés devront se reconnecter avec le nouveau mot de passe
        Auth::logoutOtherDevices($request->input('password'));

        return redirect()->to(route('admin.account.edit').'#securite')->with('success', 'Mot de passe modifié. Les autres appareils ont été déconnectés.');
    }

    public function logoutOthers(Request $request): RedirectResponse
    {
        $request->validate(['logout_password' => ['required', 'current_password']], [
            'logout_password.required' => 'Saisissez votre mot de passe pour confirmer.',
            'logout_password.current_password' => 'Mot de passe incorrect.',
        ]);

        Auth::logoutOtherDevices($request->input('logout_password'));

        return redirect()->to(route('admin.account.edit').'#securite')->with('success', 'Tous vos autres appareils ont été déconnectés.');
    }

    /** « Chrome sur Windows », « Safari sur iPhone »… à partir du navigateur enregistré. */
    public static function device(?string $agent): ?string
    {
        if (! $agent) {
            return null;
        }

        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') || str_contains($agent, 'Opera') => 'Opera',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Navigateur',
        };
        $system = match (true) {
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'Mac',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'appareil inconnu',
        };

        return "{$browser} sur {$system}";
    }
}
