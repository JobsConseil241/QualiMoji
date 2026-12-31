<?php

namespace Tests\Support;

use App\Models\Alert;
use App\Models\Branch;
use App\Models\Feedback;
use App\Models\Organization;
use App\Models\ReportSchedule;
use App\Models\User;
use App\Models\UserRole;
use App\Models\Zone;
use Laravel\Sanctum\Sanctum;

trait BuildsTenants
{
    protected function makeOrg(string $name): Organization
    {
        return Organization::create(['name' => $name])->fresh();
    }

    protected function makeUser(?Organization $org, string $role, array $extra = [], ?string $zoneId = null): User
    {
        $user = User::create(array_merge([
            'name' => $role,
            'email' => $role . '-' . uniqid() . '@example.test',
            'password' => 'password',
            'organization_id' => $org?->id,
            'is_active' => true,
        ], $extra));
        UserRole::create(['user_id' => $user->id, 'role' => $role, 'zone_id' => $zoneId]);

        return $user->fresh();
    }

    /** Une entreprise complète : zone, agence, avis, alerte, utilisateur, planification. */
    protected function makeTenant(string $name): array
    {
        $org = $this->makeOrg($name);
        $zone = Zone::create(['organization_id' => $org->id, 'name' => "Zone $name"]);
        $branch = Branch::create(['organization_id' => $org->id, 'zone_id' => $zone->id, 'name' => "Agence $name", 'is_active' => true]);
        $feedback = Feedback::create(['branch_id' => $branch->id, 'sentiment' => 'happy', 'questionnaire_mode' => 'quadrimoji']);
        $alert = Alert::create([
            'organization_id' => $org->id, 'branch_id' => $branch->id, 'branch_name' => $branch->name,
            'type' => 'negative_spike', 'message' => "Alerte $name", 'status' => 'active', 'severity' => 'high',
        ]);
        $user = $this->makeUser($org, 'viewer');
        $schedule = ReportSchedule::create([
            'user_id' => $user->id, 'organization_id' => $org->id, 'name' => "Rapport $name", 'frequency' => 'weekly',
            'report_type' => 'global', 'recipients' => ['a@example.test'],
        ]);

        return compact('org', 'zone', 'branch', 'feedback', 'alert', 'user', 'schedule');
    }

    protected function actAs(User $user): static
    {
        Sanctum::actingAs($user);

        return $this;
    }
}
