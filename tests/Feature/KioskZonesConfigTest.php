<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Organization;
use App\Models\ZoneConfig;
use Tests\TestCase;

class KioskZonesConfigTest extends TestCase
{
    public function test_config_returns_active_zones_sorted(): void
    {
        $org = Organization::create(['name' => 'GSEZ', 'questionnaire_mode' => 'quadrimoji']);
        $branch = Branch::create([
            'organization_id' => $org->id, 'name' => 'GSEZ Airport',
            'is_active' => true, 'questionnaire_mode' => null,
        ]);

        ZoneConfig::create([
            'organization_id' => $org->id, 'branch_id' => null,
            'key' => 'baggage', 'label' => 'Bagages',
            'negative_options' => ['Attente trop longue'], 'positive_options' => ['Récupération rapide'],
            'is_active' => true, 'sort_order' => 2,
        ]);
        ZoneConfig::create([
            'organization_id' => $org->id, 'branch_id' => null,
            'key' => 'security', 'label' => 'Sûreté',
            'negative_options' => ['File mal organisée'], 'positive_options' => ['Passage rapide'],
            'is_active' => true, 'sort_order' => 1,
        ]);
        ZoneConfig::create([
            'organization_id' => $org->id, 'branch_id' => null,
            'key' => 'inactive', 'label' => 'Inactive',
            'negative_options' => [], 'positive_options' => [],
            'is_active' => false, 'sort_order' => 0,
        ]);

        $resp = $this->getJson("/api/kiosk/config/{$branch->id}");

        $resp->assertOk()
            ->assertJsonCount(2, 'zones')
            ->assertJsonPath('zones.0.key', 'security')
            ->assertJsonPath('zones.1.key', 'baggage');
    }
}
