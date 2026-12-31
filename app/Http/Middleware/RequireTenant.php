<?php

namespace App\Http\Middleware;

use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Refuse les routes d'un espace client quand aucun espace n'est ouvert. */
class RequireTenant
{
    public function __construct(private CurrentTenant $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->tenant->id()) {
            return response()->json(['message' => "Aucun espace client n'est ouvert.", 'code' => 'no_tenant'], 409);
        }

        return $next($request);
    }
}
