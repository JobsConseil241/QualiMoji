<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\KioskConfig;
use App\Models\KpiConfig;
use App\Models\User;
use App\Models\WhatsappLog;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use BuildsTenants;

    public static function foreignRoutes(): array
    {
        return [
            'user show' => ['GET', '/api/users/{user}'],
            'user update' => ['PUT', '/api/users/{user}', ['password' => 'pirate123', 'role' => 'admin']],
            'user destroy' => ['DELETE', '/api/users/{user}'],
            'settings user update' => ['PUT', '/api/settings/users/{user}', ['password' => 'pirate123', 'role' => 'admin']],
            'branch show' => ['GET', '/api/branches/{branch}'],
            'branch update' => ['PUT', '/api/branches/{branch}', ['name' => 'Pirate']],
            'branch destroy' => ['DELETE', '/api/branches/{branch}'],
            'zone update' => ['PUT', '/api/zones/{zone}', ['name' => 'Pirate']],
            'zone destroy' => ['DELETE', '/api/zones/{zone}'],
            'zone branches' => ['POST', '/api/zones/{zone}/branches', ['branch_ids' => []]],
            'feedback show' => ['GET', '/api/feedbacks/{feedback}'],
            'feedback update' => ['PUT', '/api/feedbacks/{feedback}', ['wants_callback' => true]],
            'alert show' => ['GET', '/api/alerts/{alert}'],
            'alert read' => ['POST', '/api/alerts/{alert}/read'],
            'alert resolve' => ['POST', '/api/alerts/{alert}/resolve'],
            'schedule update' => ['PUT', '/api/reports/schedules/{schedule}', ['name' => 'Pirate']],
            'schedule destroy' => ['DELETE', '/api/reports/schedules/{schedule}'],
            'kpi show' => ['GET', '/api/kpis/branches/{branch}'],
            'kpi targets' => ['GET', '/api/kpis/branches/{branch}/targets'],
            'kpi save' => ['POST', '/api/kpis/branches/{branch}/targets', ['targets' => [['key' => 'nps', 'target' => 1, 'critical' => 0]]]],
        ];
    }

    #[DataProvider('foreignRoutes')]
    public function test_foreign_resource_returns_404(string $method, string $uri, array $payload = []): void
    {
        $a = $this->makeOrg('A');
        $b = $this->makeTenant('B');
        preg_match('/\{(\w+)\}/', $uri, $m);
        $target = $b[$m[1]];
        $before = $target->fresh()->getAttributes();

        $this->actAs($this->makeUser($a, 'admin'))
            ->json($method, str_replace($m[0], $target->id, $uri), $payload)
            ->assertNotFound();

        $this->assertSame($before, $target->fresh()?->getAttributes());
    }

    public function test_foreign_ids_in_payload_are_rejected(): void
    {
        $a = $this->makeTenant('A');
        $b = $this->makeTenant('B');
        $this->actAs($this->makeUser($a['org'], 'admin'));
        $foreignBranch = $b['branch']->id;

        $calls = [
            ['POST', '/api/settings/users/invite', ['email' => 'n@example.test', 'role' => 'branch_director', 'branch_ids' => [$foreignBranch]]],
            ['POST', '/api/settings/users/invite', ['email' => 'n@example.test', 'role' => 'zone_director', 'zone_id' => $b['zone']->id]],
            ['PUT', "/api/settings/users/{$a['user']->id}", ['branch_ids' => [$foreignBranch]]],
            ['POST', '/api/branches', ['name' => 'X', 'zone_id' => $b['zone']->id]],
            ['POST', "/api/zones/{$a['zone']->id}/branches", ['branch_ids' => [$foreignBranch]]],
            ['POST', '/api/settings/kiosk', ['branch_id' => $foreignBranch, 'welcome_message' => 'Pirate']],
            ['POST', '/api/settings/kpi', ['configs' => [['config_key' => 'k', 'config_value' => ['a' => 1], 'branch_id' => $foreignBranch]]]],
            ['POST', '/api/settings/kpi', ['thresholds' => [], 'branch_overrides' => [$foreignBranch => [['key' => 'k']]]]],
            ['POST', '/api/settings/questions', ['branch_id' => $foreignBranch, 'configs' => []]],
            ['POST', '/api/settings/open-questions', ['branch_id' => $foreignBranch, 'configs' => []]],
            ['POST', '/api/settings/zone-configs', ['branch_id' => $foreignBranch, 'configs' => []]],
            ['PUT', '/api/settings/questionnaire-mode', ['branch_id' => $foreignBranch, 'mode' => 'open']],
        ];
        foreach ($calls as [$method, $uri, $payload]) {
            $this->assertSame(422, $this->json($method, $uri, $payload)->status(), "$method $uri " . json_encode($payload));
        }

        $this->assertSame($b['zone']->id, Branch::find($foreignBranch)->zone_id);
        $this->assertSame(0, KioskConfig::count());
        $this->assertSame(0, KpiConfig::count());
    }

    public function test_lists_only_contain_own_tenant(): void
    {
        $a = $this->makeTenant('A');
        $b = $this->makeTenant('B');
        foreach ([$a, $b] as $t) {
            WhatsappLog::create(['organization_id' => $t['org']->id, 'phone' => $t['org']->name, 'message_type' => 't', 'status' => 'sent']);
            AuditLog::create(['organization_id' => $t['org']->id, 'action' => "action {$t['org']->name}"]);
        }
        $this->actAs($this->makeUser($a['org'], 'admin'));

        $this->getJson('/api/alerts')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.message', 'Alerte A');
        $this->getJson('/api/whatsapp/logs')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.phone', 'A');
        $this->getJson('/api/settings/audit-logs')->assertOk()->assertJsonCount(1, 'audit_logs')->assertJsonPath('audit_logs.0.action', 'action A');
        $this->assertNotContains($b['user']->email, $this->getJson('/api/settings/users')->assertOk()->json('users.*.email'));
    }

    public function test_super_admin_without_tenant_gets_409(): void
    {
        $this->makeTenant('A');
        $this->actAs($this->makeUser(null, 'super_admin'));

        foreach (['/api/dashboard', '/api/branches', '/api/alerts', '/api/settings/organization', '/api/whatsapp/logs'] as $uri) {
            $this->getJson($uri)->assertStatus(409);
        }
        $this->getJson('/api/auth/me')->assertOk();
    }

    public function test_kpi_thresholds_do_not_move_between_tenants(): void
    {
        $a = $this->makeOrg('A');
        $b = $this->makeOrg('B');
        $super = $this->makeUser(null, 'super_admin');
        $payload = fn ($v) => ['configs' => [['config_key' => 'low_satisfaction_threshold', 'config_value' => ['threshold' => $v]]]];

        $this->actAs($super);
        $stateful = ['Origin' => 'http://localhost'];
        $this->withSession(['tenant_id' => $a->id])->postJson('/api/settings/kpi', $payload(50), $stateful)->assertOk();
        $this->withSession(['tenant_id' => $b->id])->postJson('/api/settings/kpi', $payload(70), $stateful)->assertOk();

        $this->assertSame(50, KpiConfig::where('organization_id', $a->id)->sole()->config_value['threshold']);
        $this->assertSame(70, KpiConfig::where('organization_id', $b->id)->sole()->config_value['threshold']);
    }

    public function test_own_resources_stay_reachable(): void
    {
        $a = $this->makeTenant('A');
        $this->actAs($this->makeUser($a['org'], 'admin'));

        foreach (["/api/branches/{$a['branch']->id}", "/api/feedbacks/{$a['feedback']->id}", "/api/alerts/{$a['alert']->id}",
            "/api/users/{$a['user']->id}", "/api/kpis/branches/{$a['branch']->id}", '/api/dashboard'] as $uri) {
            $this->assertSame(200, $this->getJson($uri)->status(), $uri);
        }
        $this->assertInstanceOf(User::class, User::find($a['user']->id));
    }
}
