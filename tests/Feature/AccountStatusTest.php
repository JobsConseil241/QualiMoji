<?php

namespace Tests\Feature;

use Tests\Support\BuildsTenants;
use Tests\TestCase;

class AccountStatusTest extends TestCase
{
    use BuildsTenants;

    private const STATEFUL = ['Origin' => 'http://localhost'];

    public function test_active_user_can_login(): void
    {
        $user = $this->makeUser($this->makeOrg('A'), 'admin');
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'], self::STATEFUL)->assertOk();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->makeUser($this->makeOrg('A'), 'admin', ['is_active' => false]);
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'], self::STATEFUL)->assertStatus(422);
        $this->assertGuest('web');
    }

    public function test_suspended_organization_cannot_login(): void
    {
        $org = $this->makeOrg('A');
        $user = $this->makeUser($org, 'admin');
        $org->update(['is_active' => false]);
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'], self::STATEFUL)->assertStatus(422);
        $this->assertGuest('web');
    }

    public function test_open_session_is_refused_after_suspension(): void
    {
        $org = $this->makeOrg('A');
        $this->actAs($this->makeUser($org, 'admin'));
        $this->getJson('/api/dashboard')->assertOk();
        $org->update(['is_active' => false]);
        $this->actAs(\App\Models\User::where('organization_id', $org->id)->first());
        $this->getJson('/api/dashboard')->assertForbidden();
        $this->getJson('/api/auth/me')->assertForbidden();
    }

    public function test_suspended_kiosk_is_unavailable(): void
    {
        $a = $this->makeTenant('A');
        $this->getJson("/api/kiosk/config/{$a['branch']->id}")->assertOk();
        $a['org']->update(['is_active' => false]);
        $this->getJson("/api/kiosk/config/{$a['branch']->id}")->assertNotFound();
        $this->postJson('/api/kiosk/feedback', ['branch_id' => $a['branch']->id, 'sentiment' => 'happy'])->assertNotFound();
    }

    public function test_public_registration_is_gone(): void
    {
        $this->assertContains($this->postJson('/api/auth/register', [])->status(), [404, 405]);
    }

    public function test_admin_can_deactivate_a_user(): void
    {
        $a = $this->makeTenant('A');
        $this->actAs($this->makeUser($a['org'], 'admin'));
        $this->putJson("/api/settings/users/{$a['user']->id}", ['is_active' => false])->assertOk();
        $this->assertFalse($a['user']->fresh()->is_active);
    }

    public function test_password_never_reaches_the_audit_log(): void
    {
        $a = $this->makeTenant('A');
        $this->actAs($this->makeUser($a['org'], 'admin'));
        $this->putJson("/api/settings/users/{$a['user']->id}", ['password' => 'tres-secret-1'])->assertOk();
        $this->assertStringNotContainsString('tres-secret-1', \App\Models\AuditLog::all()->toJson());
    }

    public function test_kiosk_contact_only_completes_a_fresh_feedback_once(): void
    {
        $a = $this->makeTenant('A');
        $url = "/api/kiosk/feedback/{$a['feedback']->id}/contact";
        $this->putJson($url, ['customer_phone' => '+24100000000'])->assertOk();
        $this->putJson($url, ['customer_phone' => '+24111111111'])->assertNotFound();

        $a['feedback']->forceFill(['customer_phone' => null, 'created_at' => now()->subHours(2)])->save();
        $this->putJson($url, ['customer_phone' => '+24111111111'])->assertNotFound();

        $a['feedback']->forceFill(['created_at' => now()])->save();
        $a['org']->update(['is_active' => false]);
        $this->putJson($url, ['customer_phone' => '+24111111111'])->assertNotFound();
    }

    public function test_old_passwords_are_purged_from_the_audit_log(): void
    {
        $id = (string) \Illuminate\Support\Str::uuid();
        \Illuminate\Support\Facades\DB::table('audit_logs')->insert(['id' => $id, 'action' => 'x', 'details' => '{"email":"a@example.test","password":"ancien-secret"}']);
        (require database_path('migrations/2026_12_31_000002_purge_passwords_from_audit_logs.php'))->up();
        $this->assertSame(['email' => 'a@example.test'], \App\Models\AuditLog::find($id)->details);
    }

    public function test_the_purge_skips_no_row_beyond_the_first_batch(): void
    {
        $rows = collect(range(1, 1101))->map(fn ($i) => [
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'action' => 'x',
            'details' => json_encode(['n' => $i, $i % 2 ? 'password' : 'token' => 'secret']),
        ]);
        foreach ($rows->chunk(200) as $chunk) {
            \Illuminate\Support\Facades\DB::table('audit_logs')->insert($chunk->all());
        }
        (require database_path('migrations/2026_12_31_000002_purge_passwords_from_audit_logs.php'))->up();
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('audit_logs')->where('details', 'like', '%secret%')->count());
    }
}
