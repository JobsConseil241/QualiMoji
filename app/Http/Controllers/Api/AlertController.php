<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Tenancy\Access;
use App\Models\Alert;
use App\Models\AuditLog;
use App\Traits\FiltersByUserBranches;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    use FiltersByUserBranches;
    public function index(Request $request)
    {
        $user = $request->user();

        $query = $this->scopeAlerts(Alert::query(), $user);

        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->has('type')) {
            $query->where('type', $request->get('type'));
        }

        if ($request->has('is_read')) {
            $query->where('is_read', $request->boolean('is_read'));
        }

        $alerts = $query->orderByDesc('created_at')
            ->paginate($request->get('per_page', 25));

        return response()->json($alerts);
    }

    public function show(Request $request, Alert $alert)
    {
        Access::abortUnlessVisible($request->user(), $alert->branch_id);

        return response()->json(['alert' => $alert]);
    }

    public function markAsRead(Request $request, Alert $alert)
    {
        Access::abortUnlessVisible($request->user(), $alert->branch_id);

        $alert->update(['is_read' => true]);

        return response()->json(['alert' => $alert]);
    }

    public function resolve(Request $request, Alert $alert)
    {
        Access::abortUnlessVisible($request->user(), $alert->branch_id);

        $validated = $request->validate([
            'resolution_note' => 'nullable|string|max:1000',
        ]);

        $alert->update([
            'status' => 'resolved',
            'resolution_note' => $validated['resolution_note'] ?? null,
            'resolved_at' => now(),
            'resolved_by' => $request->user()->id,
            'is_read' => true,
        ]);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'actor_email' => $request->user()->email,
            'action' => 'alert.resolved',
            'target_type' => 'alert',
            'target_id' => $alert->id,
            'details' => ['resolution_note' => $validated['resolution_note'] ?? null],
        ]);

        return response()->json(['alert' => $alert]);
    }

    public function markAllAsRead(Request $request)
    {
        $user = $request->user();

        $this->scopeAlerts(Alert::query(), $user)->where('is_read', false)->update(['is_read' => true]);

        return response()->json(['message' => 'All alerts marked as read']);
    }

    public function stats(Request $request)
    {
        $user = $request->user();

        $query = $this->scopeAlerts(Alert::query(), $user);

        return response()->json([
            'total' => (clone $query)->count(),
            'active' => (clone $query)->where('status', 'active')->count(),
            'unread' => (clone $query)->where('is_read', false)->count(),
            'resolved' => (clone $query)->where('status', 'resolved')->count(),
        ]);
    }

}
