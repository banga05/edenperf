<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use App\Support\Audit;
use App\Support\Poles;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Prod derrière Cloudflare : toujours générer des liens https
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Droits du back-office : chaque permission (ex. « devis-voir ») s'utilise avec @can / middleware can:…
        // Administrateur : tout ; compte désactivé : rien ; sinon les permissions de son rôle.
        Gate::before(function (User $user, string $ability) {
            if (! $user->is_active) {
                return false;
            }

            return $user->isAdmin() || $user->hasPermission($ability) ? true : null;
        });

        // Journal d'activité : connexions, déconnexions, tentatives refusées
        Event::listen(Login::class, fn (Login $e) => Audit::log('login', $e->user, label: $e->user->name, module: 'Connexions'));
        Event::listen(Logout::class, fn (Logout $e) => $e->user ? Audit::log('logout', $e->user, label: $e->user->name, module: 'Connexions') : null);
        Event::listen(Failed::class, function (Failed $e) {
            $email = (string) ($e->credentials['email'] ?? '');
            Audit::log('login_failed', label: $email, module: 'Connexions');
            $recent = \App\Models\AuditLog::where('action', 'login_failed')->where('subject_label', $email)
                ->where('created_at', '>=', now()->subMinutes(15))->count();
            if ($recent === 5) {
                \App\Support\Notifier::send('security.login_failed', '5 mots de passe erronés pour '.$email, 'Dans les 15 dernières minutes · adresse IP '.request()->ip(), route('admin.audit.index', ['action' => 'login_failed']));
            }
        });

        // $site (paramètres) et $navPoles (pôles publiés) disponibles dans toutes les vues
        View::composer('*', function ($view) {
            $view->with('site', Setting::values());   // en cache (vidé à chaque enregistrement)
            $view->with('navPoles', Poles::published()); // idem
        });
    }
}
