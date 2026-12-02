<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Notifier;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * « Mot de passe oublié » et choix du mot de passe (aussi utilisé par les invitations de collaborateurs).
 */
class PasswordController extends Controller
{
    public function request(): View
    {
        return view('admin.auth.forgot');
    }

    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']], [], ['email' => 'e-mail']);

        // Pas de lien pour un compte désactivé ; même message dans tous les cas (on ne révèle pas qui a un compte)
        $user = User::where('email', $data['email'])->first();
        if ($user?->is_active) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return back()->with('status', 'Si un compte existe avec cette adresse, un e-mail vient de vous être envoyé avec un lien (valable 48 h).');
    }

    public function edit(Request $request, string $token): View
    {
        return view('admin.auth.reset', [
            'token' => $token,
            'email' => (string) $request->query('email'),
            'invited' => User::where('email', $request->query('email'))->whereNull('activated_at')->exists(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)],
        ], [], ['email' => 'e-mail', 'password' => 'mot de passe']);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                if (! $user->is_active) {
                    return;
                }
                $wasPending = $user->isPending();
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    'activated_at' => $user->activated_at ?? now(),
                ])->save();
                event(new PasswordReset($user));
                if ($wasPending) {
                    Notifier::send('user.activated', $user->name.' a activé son compte', $user->roleLabel().' · '.$user->email, route('admin.users.show', $user));
                }
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Ce lien n\'est plus valable (déjà utilisé ou expiré). Demandez-en un nouveau.']);
        }

        return redirect()->route('login')->withInput(['email' => $request->input('email')])->with('status', 'Mot de passe enregistré. Vous pouvez vous connecter.');
    }
}
