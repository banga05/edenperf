<?php

namespace App\Providers;

use App\Models\Setting;
use App\Support\Poles;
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

        // $site (paramètres) et $navPoles (pôles publiés) disponibles dans toutes les vues
        View::composer('*', function ($view) {
            $view->with('site', Setting::values());   // en cache (vidé à chaque enregistrement)
            $view->with('navPoles', Poles::published()); // idem
        });
    }
}
