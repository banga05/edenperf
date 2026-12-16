<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RememberOrigin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->prefix('admin')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Cloudflare / hébergeur en proxy : récupérer la vraie IP et le https
        $middleware->trustProxies(at: '*');
        $middleware->alias(['active' => EnsureUserIsActive::class]);
        // Origine des visiteurs (Google, Facebook, WhatsApp…) pour les demandes et inscriptions
        $middleware->web(append: [RememberOrigin::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
