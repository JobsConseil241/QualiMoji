<?php

namespace App\Http\Middleware;

use App\Tenancy\Access;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        abort_unless(Access::permissions($request->user())[$permission] ?? false, 403, "Vous n'avez pas les droits pour cette action.");

        return $next($request);
    }
}
