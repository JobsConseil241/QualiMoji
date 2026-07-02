<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use App\Models\UserRole;
use App\Models\ZoneConfig;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ZoneConfigSettingsTest extends TestCase
{
    private function admin(): User
    {
        $org = Organization::create(['name' => 'GSEZ', 'questionnaire_mode' => 'quadrimoji']);
        $user = User::create([
            'name' => 'Admin', 'email' => 'admin-' . uniqid() . '@e.com',
            'password' => bcrypt('x'), 'organization_id' => $org->id,
        ]);
        UserRole::create(['user_id' => $user->id, 'role' => 'admin']);

        return $user;
    }

    public function test_save_then_get_zone_configs(): void
    {
        $user = $this->admin();
        Sanctum::actingAs($user);

        $resp = $this->postJson('/api/settings/zone-configs', [
            'branch_id' => null,
            'configs' => [
                [
                    'key' => 'security', 'label' => 'Sûreté',
                    'negative_options' => ['Attente trop longue', 'File mal organisée'],
                    'positive_options' => ['Passage rapide'],
                    'allow_free_text' => true, 'is_active' => true, 'sort_order' => 0,
                ],
                [
                    'key' => 'baggage', 'label' => 'Bagages',
                    'negative_options' => ['Bagage abîmé'],
                    'positive_options' => ['Récupération rapide'],
                    'allow_free_text' => true, 'is_active' => true, 'sort_order' => 1,
                ],
            ],
        ]);

        $resp->assertOk()->assertJsonCount(2, 'zones');
        $this->assertSame(2, ZoneConfig::where('organization_id', $user->organization_id)->count());

        $get = $this->getJson('/api/settings/zone-configs');
        $get->assertOk()
            ->assertJsonCount(2, 'zones')
            ->assertJsonPath('zones.0.key', 'security')
            ->assertJsonPath('zones.0.negative_options.0', 'Attente trop longue');
    }

    public function test_save_replaces_existing_scope(): void
    {
        $user = $this->admin();
        Sanctum::actingAs($user);

        ZoneConfig::create([
            'organization_id' => $user->organization_id, 'branch_id' => null,
            'key' => 'old', 'label' => 'Ancienne', 'negative_options' => [], 'positive_options' => [],
            'is_active' => true, 'sort_order' => 0,
        ]);

        $this->postJson('/api/settings/zone-configs', [
            'branch_id' => null,
            'configs' => [
                ['key' => 'security', 'label' => 'Sûreté', 'negative_options' => [], 'positive_options' => [], 'allow_free_text' => true, 'is_active' => true, 'sort_order' => 0],
            ],
        ])->assertOk();

        $this->assertSame(1, ZoneConfig::where('organization_id', $user->organization_id)->count());
        $this->assertFalse(ZoneConfig::where('key', 'old')->exists());
    }

    public function test_viewer_cannot_save(): void
    {
        $org = Organization::create(['name' => 'GSEZ', 'questionnaire_mode' => 'quadrimoji']);
        $user = User::create([
            'name' => 'V', 'email' => 'v-' . uniqid() . '@e.com',
            'password' => bcrypt('x'), 'organization_id' => $org->id,
        ]);
        UserRole::create(['user_id' => $user->id, 'role' => 'viewer']);
        Sanctum::actingAs($user);

        $this->postJson('/api/settings/zone-configs', [
            'branch_id' => null,
            'configs' => [
                ['key' => 'x', 'label' => 'X', 'negative_options' => [], 'positive_options' => [], 'allow_free_text' => true, 'is_active' => true, 'sort_order' => 0],
            ],
        ])->assertForbidden();
    }
}
