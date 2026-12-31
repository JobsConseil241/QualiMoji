<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Feedback;
use App\Models\Organization;
use App\Models\UserBranchAssignment;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use BuildsTenants;

    protected function setUp(): void
    {
        parent::setUp();
        // Requêtes issues du front : la session Sanctum est active.
        $this->withHeader('Origin', 'http://localhost');
    }

    private function newClient(array $data = []): array
    {
        return [
            'name' => 'Société Générale', 'primary_color' => '#E60028', 'template' => 'bank', 'with_demo' => true,
            'branch_label_singular' => 'Agence', 'branch_label_plural' => 'Agences',
            'admin_name' => 'Awa', 'admin_email' => 'awa@example.test', ...$data,
        ];
    }

    public function test_client_admins_are_refused_everywhere(): void
    {
        $t = $this->makeTenant('A');
        $this->actAs($this->makeUser($t['org'], 'admin'));
        $base = "/api/admin/clients/{$t['org']->id}";
        foreach ([['GET', '/api/admin/clients'], ['POST', '/api/admin/clients'], ['GET', $base], ['PUT', $base], ['POST', "$base/logo"], ['POST', "$base/suspend"],
            ['POST', "$base/activate"], ['POST', "$base/demo"], ['DELETE', "$base/demo"], ['POST', "$base/enter"], ['POST', '/api/admin/leave']] as [$method, $uri]) {
            $this->assertSame(403, $this->json($method, $uri)->status(), "$method $uri");
        }
    }

    public function test_create_a_client_then_login_as_its_admin(): void
    {
        $this->actAs($this->makeUser(null, 'super_admin'));
        $response = $this->postJson('/api/admin/clients', $this->newClient())->assertCreated()
            ->assertJsonPath('client.slug', 'societe-generale')->assertJsonPath('admin.email', 'awa@example.test');
        $this->assertGreaterThan(0, $response->json('client.feedbacks_count'));

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/auth/login', ['email' => 'awa@example.test', 'password' => $response->json('admin.password')])
            ->assertOk()->assertJsonPath('user.home', '/dashboard')->assertJsonPath('user.organization.name', 'Société Générale');
        $this->getJson('/api/branding/societe-generale')->assertOk()->assertJsonPath('primary_color', '#E60028');
    }

    public function test_bad_identity_is_refused(): void
    {
        $this->makeOrg('BGFI');
        $this->actAs($this->makeUser(null, 'super_admin'));
        $this->postJson('/api/admin/clients', $this->newClient(['name' => 'BGFI']))->assertJsonValidationErrorFor('slug');
        $this->postJson('/api/admin/clients', $this->newClient(['slug' => 'admin']))->assertJsonValidationErrorFor('slug');
        $this->postJson('/api/admin/clients', $this->newClient(['name' => '!!!']))->assertJsonValidationErrorFor('slug');
        $this->postJson('/api/admin/clients', $this->newClient(['primary_color' => 'rouge']))->assertJsonValidationErrorFor('primary_color');
        $this->assertSame(1, Organization::count());
    }

    public function test_suspend_and_activate(): void
    {
        $org = $this->makeOrg('A');
        $this->actAs($this->makeUser(null, 'super_admin'));
        $this->postJson("/api/admin/clients/{$org->id}/suspend")->assertOk()->assertJsonPath('client.is_active', false);
        $this->getJson("/api/branding/{$org->slug}")->assertNotFound();
        $this->postJson("/api/admin/clients/{$org->id}/activate")->assertOk()->assertJsonPath('client.is_active', true);
    }

    public function test_update_keeps_own_slug(): void
    {
        $org = $this->makeOrg('A');
        $this->actAs($this->makeUser(null, 'super_admin'));
        $this->putJson("/api/admin/clients/{$org->id}", ['name' => 'B', 'slug' => $org->slug, 'branch_label_singular' => 'Site'])
            ->assertOk()->assertJsonPath('client.name', 'B')->assertJsonPath('client.branch_label_singular', 'Site');
    }

    public function test_demo_can_be_refreshed_and_cleared(): void
    {
        $t = $this->makeTenant('A');
        $this->actAs($this->makeUser(null, 'super_admin'));
        $this->postJson("/api/admin/clients/{$t['org']->id}/demo")->assertOk();
        $this->assertGreaterThan(50, Feedback::where('is_demo', true)->count());
        $this->deleteJson("/api/admin/clients/{$t['org']->id}/demo")->assertOk()->assertJsonPath('client.last_demo_feedback_at', null);
        $this->assertSame(1, Feedback::count());
    }

    public function test_enter_and_leave_a_client_space(): void
    {
        $a = $this->makeTenant('A');
        $b = $this->makeTenant('B');
        $super = $this->makeUser(null, 'super_admin');
        $this->actAs($super);

        $this->postJson("/api/admin/clients/{$a['org']->id}/enter")->assertOk();
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('user.entered_tenant', true)
            ->assertJsonPath('user.organization.name', 'A')->assertJsonPath('user.permissions.manage_organization', true)
            ->assertJsonPath('user.home', '/dashboard');
        $this->getJson('/api/branches')->assertOk()->assertJsonCount(1, 'branches')->assertJsonPath('branches.0.name', 'Agence A');
        $this->getJson("/api/branches/{$b['branch']->id}")->assertNotFound();
        $this->putJson("/api/branches/{$a['branch']->id}", ['name' => 'Renommée'])->assertOk();
        // L'administration reste utilisable, sur tous les clients.
        $this->getJson('/api/admin/clients')->assertOk()->assertJsonCount(2, 'clients')->assertJsonPath('clients.1.branches_count', 1);

        $this->postJson('/api/admin/leave')->assertOk();
        $this->getJson('/api/branches')->assertStatus(409);

        // Le client voit le passage de JOBS Conseil et ses modifications.
        $this->actAs($this->makeUser($a['org'], 'admin'));
        $logs = collect($this->getJson('/api/settings/audit-logs')->assertOk()->json('audit_logs'))->where('actor_email', $super->email)->pluck('action');
        $this->assertEqualsCanonicalizing(['client.entered', 'branch.updated', 'client.left'], $logs->all());
        $this->assertSame(0, AuditLog::where('organization_id', $b['org']->id)->count());
    }

    public function test_home_for_each_profile(): void
    {
        $t = $this->makeTenant('A');
        $director = $this->makeUser($t['org'], 'branch_director');
        UserBranchAssignment::create(['user_id' => $director->id, 'branch_id' => $t['branch']->id]);
        $expected = [
            [$this->makeUser(null, 'super_admin'), '/admin'],
            [$this->makeUser($t['org'], 'admin'), '/dashboard'],
            [$this->makeUser($t['org'], 'quality_director'), '/dashboard'],
            [$this->makeUser($t['org'], 'zone_director'), '/dashboard'],
            [$this->makeUser($t['org'], 'viewer'), '/dashboard'],
            [$this->makeUser($t['org'], 'it_admin'), '/settings'],
            [$director, "/branches/{$t['branch']->id}"],
            [$this->makeUser($t['org'], 'branch_director'), '/dashboard'],
        ];
        foreach ($expected as [$user, $home]) {
            $this->actAs($user);
            $this->assertSame($home, $this->getJson('/api/auth/me')->json('user.home'), $user->email);
        }
    }

    public function test_branding_and_demo_accounts(): void
    {
        $this->makeOrg('BGFI');
        $this->getJson('/api/branding')->assertOk()->assertJsonPath('name', 'QualiMoji')->assertJsonPath('demo_accounts', []);
        $this->getJson('/api/branding/inconnu')->assertNotFound();
        config(['qualimoji.demo_login' => true]);
        $this->getJson('/api/branding')->assertJsonCount(3, 'demo_accounts');
        $this->getJson('/api/branding/bgfi')->assertJsonCount(1, 'demo_accounts')->assertJsonPath('name', 'BGFI');
        $this->app->detectEnvironment(fn () => 'production');
        $this->getJson('/api/branding')->assertJsonPath('demo_accounts', []);
    }

    public function test_a_tab_left_on_another_client_cannot_write_in_the_current_one(): void
    {
        $a = $this->makeTenant('A');
        $b = $this->makeTenant('B');
        $this->actAs($this->makeUser(null, 'super_admin'));
        $this->postJson("/api/admin/clients/{$b['org']->id}/enter")->assertOk();

        $this->withHeader('X-Tenant', $a['org']->id)->putJson('/api/settings/organization', ['name' => 'Pirate'])
            ->assertStatus(409)->assertJsonPath('code', 'no_tenant');
        $this->assertSame('B', $b['org']->fresh()->name);
        $this->withHeader('X-Tenant', $b['org']->id)->putJson('/api/settings/organization', ['branch_label_singular' => 'Boutique'])->assertOk();
        $this->assertSame('Boutique', $b['org']->fresh()->branch_label_singular);
    }
}
