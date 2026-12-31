<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Feedback;
use App\Models\KioskConfig;
use App\Models\Organization;
use App\Models\QuestionConfig;
use App\Models\User;
use App\Models\ZoneConfig;
use Database\Seeders\WhiteLabelDemoSeeder;
use Tests\TestCase;

class WhiteLabelDemoSeederTest extends TestCase
{
    public function test_running_it_twice_duplicates_nothing(): void
    {
        $this->seed(WhiteLabelDemoSeeder::class);
        $counts = fn () => [Organization::count(), User::count(), Branch::count(), ZoneConfig::count(), QuestionConfig::count(), KioskConfig::count()];
        $before = $counts();
        $this->seed(WhiteLabelDemoSeeder::class);

        $this->assertSame($before, $counts());
        $this->assertSame(['bgfi', 'gsez'], Organization::orderBy('slug')->pluck('slug')->all());
        foreach (Organization::all() as $organization) {
            $this->assertTrue(Feedback::whereIn('branch_id', $organization->branches()->pluck('id'))->exists());
            $this->assertFileExists(public_path($organization->logo_url));
        }
    }

    public function test_the_airport_space_keeps_its_seven_areas(): void
    {
        $this->seed(WhiteLabelDemoSeeder::class);
        $gsez = Organization::firstWhere('slug', 'gsez');

        $this->assertSame('Sites', $gsez->branch_label_plural);
        $this->assertSame(7, ZoneConfig::where('organization_id', $gsez->id)->count());
        $this->assertTrue(ZoneConfig::where('organization_id', $gsez->id)->where('key', 'security')->exists());
        $this->assertSame(4, QuestionConfig::where('organization_id', $gsez->id)->count());
    }

    public function test_an_existing_client_is_kept_and_gets_its_demo_account(): void
    {
        $existing = Organization::create(['name' => 'GSEZ', 'slug' => 'gsez', 'primary_color' => '#111111']);
        $this->seed(WhiteLabelDemoSeeder::class);

        $this->assertSame('#111111', $existing->fresh()->primary_color);
        $this->assertSame($existing->id, User::firstWhere('email', 'admin@gsez.test')->organization_id);
    }

    public function test_it_refuses_production(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        (new WhiteLabelDemoSeeder)->run(app(\App\Provisioning\ClientProvisioner::class), app(\App\Provisioning\DemoDataGenerator::class));
    }
}
