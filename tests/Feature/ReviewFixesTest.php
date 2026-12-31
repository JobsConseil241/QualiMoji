<?php

namespace Tests\Feature;

use App\Jobs\CheckKpiThresholds;
use App\Jobs\SendNotification;
use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Feedback;
use App\Models\KpiConfig;
use App\Models\NotificationConfig;
use App\Models\NotificationLog;
use App\Models\QuestionConfig;
use App\Provisioning\ClientProvisioner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

class ReviewFixesTest extends TestCase
{
    use BuildsTenants;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Origin', 'http://localhost');
    }

    public function test_the_suite_cannot_reach_the_whatsapp_provider(): void
    {
        $this->assertEmpty(config('services.whatsapp.api_url'));
        $this->assertEmpty(config('services.whatsapp.api_token'));
        $this->expectException(\RuntimeException::class);
        Http::get('https://example.test');
    }

    public function test_thresholds_can_be_saved_after_a_branch_is_deleted(): void
    {
        $t = $this->makeTenant('A');
        $this->actAs($this->makeUser($t['org'], 'admin'));
        $save = fn (array $overrides) => $this->postJson('/api/settings/kpi', [
            'thresholds' => [['config_key' => 'k', 'branch_id' => null, 'config_value' => ['threshold' => 1]]], 'branch_overrides' => $overrides,
        ]);
        $save([$t['branch']->id => [['key' => 'k', 'threshold' => 2]]])->assertOk();
        $this->getJson('/api/settings/kpi')->assertJsonCount(2, 'kpi_configs');

        $this->deleteJson("/api/branches/{$t['branch']->id}")->assertOk();
        $rows = $this->getJson('/api/settings/kpi')->assertJsonCount(1, 'kpi_configs')->json('kpi_configs');
        $this->assertNull($rows[0]['branch_id']);
        $this->assertSame(0, KpiConfig::whereNotNull('branch_id')->count());
    }

    public function test_saving_a_threshold_clears_old_per_user_duplicates(): void
    {
        $t = $this->makeTenant('A');
        $admin = $this->makeUser($t['org'], 'admin');
        foreach ([50, 60] as $value) {
            KpiConfig::create(['organization_id' => $t['org']->id, 'user_id' => $admin->id, 'config_key' => 'k', 'config_value' => ['threshold' => $value]]);
        }
        $this->actAs($admin)->postJson('/api/settings/kpi', ['configs' => [['config_key' => 'k', 'config_value' => ['threshold' => 33]]]])->assertOk();
        $this->assertSame([33], KpiConfig::all()->pluck('config_value.threshold')->all());
    }

    public function test_deleting_the_first_admin_keeps_the_questionnaire(): void
    {
        $client = app(ClientProvisioner::class)->create(['name' => 'A', 'template' => 'bank', 'admin_name' => 'Awa', 'admin_email' => 'awa@example.test']);
        $before = QuestionConfig::count();
        $other = $this->makeUser($client['organization'], 'admin');

        $this->actAs($other)->deleteJson("/api/users/{$other->id}")->assertStatus(422);
        $this->putJson("/api/settings/users/{$other->id}", ['is_active' => false])->assertStatus(422);
        $this->putJson("/api/settings/users/{$other->id}", ['role' => 'viewer'])->assertStatus(422);
        $this->deleteJson("/api/users/{$client['admin']->id}")->assertOk();
        $this->assertGreaterThan(0, $before);
        $this->assertSame($before, QuestionConfig::count());
    }

    public function test_demo_feedback_never_triggers_real_alerts(): void
    {
        $branch = $this->makeTenant('A')['branch'];
        Feedback::query()->delete();
        Alert::query()->delete();
        $negative = fn (bool $demo) => Feedback::create(['branch_id' => $branch->id, 'sentiment' => 'very_unhappy', 'questionnaire_mode' => 'quadrimoji', 'is_demo' => $demo]);
        foreach (range(1, 12) as $i) {
            $negative(true);
        }
        $live = $negative(false);
        CheckKpiThresholds::dispatchSync($live);
        $this->assertSame(0, Alert::count());

        $negative(false);
        CheckKpiThresholds::dispatchSync($negative(false));
        $this->assertGreaterThan(0, Alert::count(), 'trois vrais avis négatifs de suite doivent alerter');
    }

    public function test_disabled_accounts_and_suspended_clients_are_not_notified(): void
    {
        $t = $this->makeTenant('A');
        $active = $this->makeUser($t['org'], 'admin');
        $disabled = $this->makeUser($t['org'], 'admin', ['is_active' => false]);
        foreach ([$active, $disabled] as $user) {
            NotificationConfig::create(['user_id' => $user->id, 'channel' => 'dashboard', 'is_enabled' => true, 'recipients' => []]);
        }
        SendNotification::dispatchSync('inactivity', $t['branch']);
        $this->assertSame([$active->email], NotificationLog::pluck('recipient')->all());

        $t['org']->update(['is_active' => false]);
        SendNotification::dispatchSync('inactivity', $t['branch']->fresh());
        $this->assertSame(1, NotificationLog::count());
    }

    public function test_svg_uploads_are_refused_and_images_accepted(): void
    {
        Storage::fake('public');
        $t = $this->makeTenant('A');
        $svg = fn () => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"><script>1</script></svg>');
        $this->actAs($this->makeUser($t['org'], 'admin'));
        $this->postJson('/api/settings/organization/logo', ['logo' => $svg()])->assertStatus(422);
        $this->postJson('/api/settings/kiosk/upload', ['file' => $svg()])->assertStatus(422);
        $this->postJson('/api/settings/organization/logo', ['logo' => UploadedFile::fake()->image('x.png')])->assertOk();

        $this->actAs($this->makeUser(null, 'super_admin'));
        $this->postJson("/api/admin/clients/{$t['org']->id}/logo", ['logo' => $svg()])->assertStatus(422);
    }

    public function test_a_superadmin_leaves_a_trace_and_no_personal_settings(): void
    {
        $t = $this->makeTenant('A');
        $this->actAs($this->makeUser(null, 'super_admin'));
        $this->postJson("/api/admin/clients/{$t['org']->id}/enter")->assertOk();

        $zone = $this->postJson('/api/zones', ['name' => 'Nord'])->assertCreated()->json('id');
        $this->putJson("/api/zones/$zone", ['name' => 'Sud'])->assertOk();
        $this->postJson("/api/zones/$zone/branches", ['branch_ids' => [$t['branch']->id]])->assertOk();
        $this->deleteJson("/api/zones/$zone")->assertOk();
        $this->postJson('/api/settings/kpi', ['configs' => []])->assertOk();
        $target = ['targets' => [['key' => 'k', 'target' => 1, 'critical' => 1]]];
        $this->postJson('/api/kpis/organization/targets', $target)->assertOk();
        $this->postJson("/api/kpis/branches/{$t['branch']->id}/targets", $target)->assertOk();
        $this->postJson('/api/settings/notifications', ['channels' => [['channel' => 'email', 'recipients' => ['a@example.test']]]])->assertForbidden();

        $actions = AuditLog::withoutGlobalScopes()->where('organization_id', $t['org']->id)->pluck('action')->all();
        foreach (['zone.created', 'zone.updated', 'zone.branches_assigned', 'zone.deleted', 'kpi_configs.updated', 'kpi_targets.updated'] as $action) {
            $this->assertContains($action, $actions);
        }
        $this->assertSame(0, NotificationConfig::count());
    }

    public function test_a_branch_director_only_reads_their_branch_and_can_restore_inheritance(): void
    {
        $t = $this->makeTenant('A');
        $other = Branch::create(['organization_id' => $t['org']->id, 'name' => 'Autre', 'is_active' => true]);
        KpiConfig::create(['organization_id' => $t['org']->id, 'branch_id' => $other->id, 'user_id' => $t['user']->id, 'config_key' => 'k', 'config_value' => []]);
        $director = $this->makeUser($t['org'], 'branch_director');
        \App\Models\UserBranchAssignment::create(['user_id' => $director->id, 'branch_id' => $t['branch']->id]);

        $this->actAs($director)->getJson('/api/settings/kpi')->assertJsonCount(0, 'kpi_configs');
        $this->getJson('/api/settings/questionnaire-mode')->assertJsonCount(1, 'branches');
        $this->putJson('/api/settings/questionnaire-mode', ['mode' => 'open', 'branch_id' => $t['branch']->id])->assertOk();
        $this->putJson('/api/settings/questionnaire-mode', ['mode' => null, 'branch_id' => $t['branch']->id])->assertOk();
        $this->assertNull($t['branch']->fresh()->questionnaire_mode);
        $this->actAs($this->makeUser($t['org'], 'admin'))->putJson('/api/settings/questionnaire-mode', ['mode' => null])->assertStatus(422);
    }
}
