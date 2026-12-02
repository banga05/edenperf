<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [], ['email' => 'e-mail', 'password' => 'mot de passe']);

        // 5 essais par minute et par (e-mail + IP), puis blocage temporaire
        $key = 'login:'.Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            throw ValidationException::withMessages([
                'email' => "Trop de tentatives. Réessayez dans {$minutes} minute(s).",
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60 * 5);
            throw ValidationException::withMessages(['email' => 'E-mail ou mot de passe incorrect.']);
        }

        RateLimiter::clear($key);

        if (! $request->user()->is_active) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Ce compte a été désactivé. Contactez l\'administrateur.']);
        }

        $request->session()->regenerate();

        // Mémorise la connexion précédente (affichée dans « Mon compte ») avant de la remplacer
        $user = $request->user();
        $request->session()->put('previous_login', [
            'at' => $user->last_login_at?->toIso8601String(),
            'ip' => $user->last_login_ip,
            'agent' => $user->last_login_agent,
        ]);
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
            'last_login_agent' => Str::limit((string) $request->userAgent(), 290, ''),
        ])->save();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Vous êtes déconnecté.');
    }
}
