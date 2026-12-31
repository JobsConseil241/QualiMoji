<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Détermine l'entreprise courante. Doit s'exécuter après l'authentification et avant SubstituteBindings. */
class ResolveTenant
{
    public const SESSION_KEY = 'tenant_id';

    public function __construct(private CurrentTenant $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user->is_active === false) {
            return $this->refuse($request, 'Ce compte est désactivé.');
        }

        if ($user->isSuperAdmin()) {
            $id = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;
            $shown = $request->header('X-Tenant');
            if ($shown && $shown !== $id) {
                return response()->json(['message' => "Vous avez changé d'espace dans un autre onglet.", 'code' => 'no_tenant'], 409);
            }
            $this->tenant->set($id ? Organization::find($id) : null, entered: true);
        } else {
            $organization = $user->organization()->first();
            if ($organization && ! $organization->is_active) {
                return $this->refuse($request, "L'espace de votre entreprise est suspendu.");
            }
            $this->tenant->set($organization);
        }

        try {
            return $next($request);
        } finally {
            $this->tenant->set(null);
        }
    }

    private function refuse(Request $request, string $message): Response
    {
        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
        }

        return response()->json(['message' => $message, 'code' => 'access_suspended'], 403);
    }
}
