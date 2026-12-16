<?php

namespace App\Http\Middleware;

use App\Support\Origin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Note d'où vient le visiteur (pages publiques affichées seulement). */
class RememberOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->expectsJson() && $request->hasSession() && ! $request->is('admin', 'admin/*')) {
            Origin::remember($request);
        }

        return $next($request);
    }
}
