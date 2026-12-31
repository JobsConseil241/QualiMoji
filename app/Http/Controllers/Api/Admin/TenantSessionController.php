<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveTenant;
use App\Models\AuditLog;
use App\Models\Organization;
use Illuminate\Http\Request;

/** Entrée et sortie d'un superadmin dans l'espace d'un client. */
class TenantSessionController extends Controller
{
    public function enter(Request $request, Organization $organization)
    {
        $request->session()->put(ResolveTenant::SESSION_KEY, $organization->id);
        $this->audit($request, $organization, 'client.entered');

        return response()->json(['message' => "Vous êtes dans l'espace {$organization->name}."]);
    }

    public function leave(Request $request)
    {
        $organization = Organization::find($request->session()->pull(ResolveTenant::SESSION_KEY));
        if ($organization) {
            $this->audit($request, $organization, 'client.left');
        }

        return response()->json(['message' => 'Retour à JOBS Conseil.']);
    }

    private function audit(Request $request, Organization $organization, string $action): void
    {
        AuditLog::create([
            'organization_id' => $organization->id,
            'actor_id' => $request->user()->id,
            'actor_email' => $request->user()->email,
            'action' => $action,
            'target_type' => 'organization',
            'target_id' => $organization->id,
        ]);
    }
}
