<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Branch;
use App\Models\User;
use App\Models\UserBranchAssignment;
use App\Models\Zone;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

class RolePermissionsTest extends TestCase
{
    use BuildsTenants;

    private function userWithRole(array $t, string $role): User
    {
        $user = $this->makeUser($t['org'], $role, [], $role === 'zone_director' ? $t['zone']->id : null);
        if ($role === 'branch_director') {
            UserBranchAssignment::create(['user_id' => $user->id, 'branch_id' => $t['branch']->id]);
        }

        return $user;
    }

    public static function matrix(): array
    {
        $manage = ['admin', 'it_admin'];
        $org = ['admin', 'it_admin', 'quality_director'];
        $branch = [...$org, 'zone_director', 'branch_director'];
        $actions = [
            'organization' => [$manage, 'PUT', '/api/settings/organization', ['name' => 'Nouveau']],
            'users' => [$manage, 'POST', '/api/settings/users/invite', ['email' => 'nouveau@example.test', 'role' => 'viewer']],
            'user list' => [$manage, 'GET', '/api/settings/users', []],
            'branch create' => [$manage, 'POST', '/api/branches', ['name' => 'X']],
            'branch update' => [$manage, 'PUT', '/api/branches/{branch}', ['name' => 'X']],
            'branch import' => [$manage, 'POST', '/api/branches/import', ['branches' => [['name' => 'X']]]],
            'branch delete' => [$manage, 'DELETE', '/api/branches/{branch}', []],
            'zone create' => [$manage, 'POST', '/api/zones', ['name' => 'X']],
            'zone update' => [$manage, 'PUT', '/api/zones/{zone}', ['name' => 'X']],
            'kiosk areas' => [$manage, 'POST', '/api/settings/zone-configs', ['configs' => []]],
            'org questions' => [$org, 'POST', '/api/settings/questions', ['configs' => [['sentiment' => 'happy']]]],
            'org mode' => [$org, 'PUT', '/api/settings/questionnaire-mode', ['mode' => 'open']],
            'org open questions' => [$org, 'POST', '/api/settings/open-questions', ['configs' => [['label' => 'Q', 'type' => 'short_text', 'sort_order' => 0]]]],
            'org kiosk' => [$org, 'POST', '/api/settings/kiosk', ['welcome_message' => 'X']],
            'org thresholds' => [$org, 'POST', '/api/settings/kpi', ['configs' => []]],
            'org targets' => [$org, 'POST', '/api/kpis/organization/targets', ['targets' => [['key' => 'nps', 'target' => 1, 'critical' => 0]]]],
            'whatsapp templates' => [$org, 'POST', '/api/whatsapp/templates', []],
            'branch mode' => [$branch, 'PUT', '/api/settings/questionnaire-mode', ['mode' => 'open', 'branch_id' => '{branch}']],
            'branch kiosk' => [$branch, 'POST', '/api/settings/kiosk', ['welcome_message' => 'X', 'branch_id' => '{branch}']],
            'branch targets' => [$branch, 'POST', '/api/kpis/branches/{branch}/targets', ['targets' => [['key' => 'nps', 'target' => 1, 'critical' => 0]]]],
            'alert resolve' => [$branch, 'POST', '/api/alerts/{alert}/resolve', []],
            'feedback update' => [$branch, 'PUT', '/api/feedbacks/{feedback}', ['wants_callback' => true]],
        ];
        $cases = [];
        foreach ($actions as $name => [$allowed, $method, $uri, $payload]) {
            foreach (['admin', 'it_admin', 'quality_director', 'zone_director', 'branch_director', 'viewer'] as $role) {
                $cases["$name / $role"] = [$role, in_array($role, $allowed, true), $method, $uri, $payload];
            }
        }

        return $cases;
    }

    #[DataProvider('matrix')]
    public function test_role_matrix(string $role, bool $allowed, string $method, string $uri, array $payload): void
    {
        $t = $this->makeTenant('A');
        $fill = fn (string $s) => preg_replace_callback('/\{(\w+)\}/', fn ($m) => $t[$m[1]]->id, $s);
        $payload = array_map(fn ($v) => is_string($v) ? $fill($v) : $v, $payload);
        $status = $this->actAs($this->userWithRole($t, $role))->json($method, $fill($uri), $payload)->status();

        $allowed ? $this->assertContains($status, [200, 201]) : $this->assertSame(403, $status);
    }

    public function test_directors_cannot_edit_a_branch_outside_their_scope(): void
    {
        $t = $this->makeTenant('A');
        $other = Branch::create(['organization_id' => $t['org']->id, 'name' => 'Autre', 'is_active' => true]);
        foreach (['zone_director', 'branch_director'] as $role) {
            $this->actAs($this->userWithRole($t, $role));
            $this->putJson('/api/settings/questionnaire-mode', ['mode' => 'open', 'branch_id' => $other->id])->assertForbidden();
            $this->postJson("/api/kpis/branches/{$other->id}/targets", ['targets' => []])->assertForbidden();
            $this->getJson("/api/branches/{$other->id}")->assertNotFound();
        }
    }

    public function test_it_admin_cannot_touch_admin_accounts(): void
    {
        $t = $this->makeTenant('A');
        $admin = $this->makeUser($t['org'], 'admin');
        $this->actAs($this->makeUser($t['org'], 'it_admin'));

        $this->putJson("/api/settings/users/{$admin->id}", ['password' => 'pirate123'])->assertForbidden();
        $this->deleteJson("/api/users/{$admin->id}")->assertForbidden();
        $this->putJson("/api/settings/users/{$t['user']->id}", ['role' => 'admin'])->assertForbidden();
        $this->postJson('/api/settings/users/invite', ['email' => 'x@example.test', 'role' => 'admin'])->assertForbidden();
    }

    public function test_scoped_directors_only_see_their_alerts_and_kpis(): void
    {
        $t = $this->makeTenant('A');
        $zone = Zone::create(['organization_id' => $t['org']->id, 'name' => 'Autre zone']);
        $other = Branch::create(['organization_id' => $t['org']->id, 'zone_id' => $zone->id, 'name' => 'Autre', 'is_active' => true]);
        $hidden = Alert::create(['organization_id' => $t['org']->id, 'branch_id' => $other->id, 'branch_name' => 'Autre', 'type' => 'x', 'message' => 'Cachée', 'status' => 'active']);

        foreach (['zone_director', 'branch_director'] as $role) {
            $this->actAs($this->userWithRole($t, $role));
            $this->getJson('/api/alerts')->assertJsonCount(1, 'data');
            $this->getJson('/api/alerts/stats')->assertJsonPath('total', 1);
            $this->getJson('/api/dashboard')->assertJsonPath('active_alerts', 1);
            $this->getJson("/api/alerts/{$hidden->id}")->assertNotFound();
            $this->getJson('/api/kpis/organization')->assertOk()->assertJsonPath('global.total_branches', 1);
            $this->postJson('/api/alerts/mark-all-read')->assertOk();
            $this->assertFalse($hidden->fresh()->is_read);
        }
    }

    public function test_every_role_can_open_kpis_of_a_visible_branch(): void
    {
        $t = $this->makeTenant('A');
        foreach (['quality_director', 'it_admin', 'zone_director', 'branch_director', 'viewer'] as $role) {
            $this->actAs($this->userWithRole($t, $role));
            $this->assertSame(200, $this->getJson("/api/kpis/branches/{$t['branch']->id}")->status(), $role);
        }
    }

    public function test_viewer_sees_the_whole_company(): void
    {
        $t = $this->makeTenant('A');
        $this->actAs($t['user']);
        $this->getJson('/api/branches')->assertOk()->assertJsonCount(1, 'branches');
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('total_feedbacks', 1);
    }

    public function test_super_admin_role_cannot_be_assigned(): void
    {
        $t = $this->makeTenant('A');
        $this->actAs($this->makeUser($t['org'], 'admin'));
        $this->postJson('/api/settings/users/invite', ['email' => 'x@example.test', 'role' => 'super_admin'])->assertStatus(422);
        $this->putJson("/api/settings/users/{$t['user']->id}", ['role' => 'super_admin'])->assertStatus(422);
    }

    public function test_me_exposes_permissions(): void
    {
        $t = $this->makeTenant('A');
        $this->actAs($this->makeUser($t['org'], 'quality_director'));
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('user.permissions', [
            'manage_organization' => false, 'edit_org_questionnaire' => true, 'treat_feedback' => true,
        ]);
    }
}
