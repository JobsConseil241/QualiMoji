<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Tenancy\TenantRule;
use App\Models\AuditLog;
use App\Models\Zone;
use App\Models\Branch;
use Illuminate\Http\Request;

class ZoneController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $zones = Zone::where('organization_id', $user->tenantId())
            ->withCount(['branches', 'branches as active_branches_count' => function ($q) {
                $q->where('is_active', true);
            }])
            ->orderBy('name')
            ->get();

        return response()->json($zones);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);

        $zone = Zone::create([
            ...$validated,
            'organization_id' => $request->user()->tenantId(),
        ]);

        AuditLog::record($request->user(), 'zone.created', 'zone', $zone->id, $validated);

        return response()->json($zone, 201);
    }

    public function update(Request $request, Zone $zone)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        $zone->update($validated);
        AuditLog::record($request->user(), 'zone.updated', 'zone', $zone->id, $validated);

        return response()->json($zone);
    }

    public function destroy(Request $request, Zone $zone)
    {
        // Detach branches from this zone before deleting
        Branch::where('zone_id', $zone->id)->update(['zone_id' => null]);
        $zone->delete();
        AuditLog::record($request->user(), 'zone.deleted', 'zone', $zone->id, ['name' => $zone->name]);

        return response()->json(['message' => 'Zone supprimee']);
    }

    public function assignBranches(Request $request, Zone $zone)
    {
        $validated = $request->validate([
            'branch_ids' => 'required|array',
            'branch_ids.*' => ['uuid', TenantRule::exists('branches')],
        ]);

        // Remove these branches from any other zone first
        Branch::whereIn('id', $validated['branch_ids'])->update(['zone_id' => null]);

        // Assign to this zone
        Branch::whereIn('id', $validated['branch_ids'])
            ->where('organization_id', $request->user()->tenantId())
            ->update(['zone_id' => $zone->id]);

        AuditLog::record($request->user(), 'zone.branches_assigned', 'zone', $zone->id, $validated);

        return response()->json(['message' => 'Affectation enregistrée']);
    }
}
