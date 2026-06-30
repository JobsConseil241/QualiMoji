<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\KioskConfig;
use App\Models\Organization;
use App\Models\QuestionConfig;
use App\Models\ZoneConfig;
use Database\Seeders\GsezAirportSeeder;
use Tests\TestCase;

class GsezAirportSeederTest extends TestCase
{
    public function test_seeder_creates_gsez_airport_with_seven_zones(): void
    {
        $this->seed(GsezAirportSeeder::class);

        $org = Organization::where('name', 'GSEZ')->first();
        $this->assertNotNull($org);

        $branch = Branch::where('organization_id', $org->id)->where('name', 'GSEZ Airport')->first();
        $this->assertNotNull($branch);

        $this->assertSame(7, ZoneConfig::where('organization_id', $org->id)->count());
        $this->assertTrue(
            ZoneConfig::where('organization_id', $org->id)->where('key', 'security')->exists()
        );
        $this->assertSame(4, QuestionConfig::where('organization_id', $org->id)->count());

        $kiosk = KioskConfig::where('organization_id', $org->id)->whereNull('branch_id')->first();
        $this->assertNotNull($kiosk);
        $this->assertSame(5, (int) $kiosk->auto_reset_delay);
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(GsezAirportSeeder::class);
        $this->seed(GsezAirportSeeder::class);

        $org = Organization::where('name', 'GSEZ')->first();
        $this->assertSame(1, Organization::where('name', 'GSEZ')->count());
        $this->assertSame(7, ZoneConfig::where('organization_id', $org->id)->count());
    }
}
