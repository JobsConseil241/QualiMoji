<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\ZoneConfig;
use Tests\TestCase;

class ZoneConfigTest extends TestCase
{
    public function test_zone_config_casts_options_to_arrays(): void
    {
        $org = Organization::create(['name' => 'GSEZ', 'questionnaire_mode' => 'quadrimoji']);

        $zone = ZoneConfig::create([
            'organization_id' => $org->id,
            'branch_id' => null,
            'key' => 'security',
            'label' => 'Sûreté',
            'negative_options' => ['Attente trop longue', 'File mal organisée'],
            'positive_options' => ['Passage rapide'],
            'allow_free_text' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $fresh = ZoneConfig::find($zone->id);
        $this->assertSame('security', $fresh->key);
        $this->assertIsArray($fresh->negative_options);
        $this->assertCount(2, $fresh->negative_options);
        $this->assertSame('Passage rapide', $fresh->positive_options[0]);
        $this->assertTrue($fresh->is_active);
    }
}
