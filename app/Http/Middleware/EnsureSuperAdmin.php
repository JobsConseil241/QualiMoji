<?php

namespace App\Http\Middleware;

use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Réserve l'administration de la solution à JOBS Conseil, et y travaille hors de tout espace client. */
class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        app(CurrentTenant::class)->set(null);

        return $next($request);
    }
}
