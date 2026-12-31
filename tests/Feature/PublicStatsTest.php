<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Feedback;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

class PublicStatsTest extends TestCase
{
    use BuildsTenants;

    private function client(string $name, array $sentiments, bool $demo, bool $active = true): void
    {
        $org = $this->makeOrg($name);
        $branch = Branch::create(['organization_id' => $org->id, 'name' => 'Lieu', 'is_active' => true]);
        foreach ($sentiments as $sentiment) {
            Feedback::create(['branch_id' => $branch->id, 'sentiment' => $sentiment, 'questionnaire_mode' => 'quadrimoji', 'is_demo' => $demo]);
        }
        $org->update(['is_active' => $active]);
    }

    public function test_an_empty_platform_has_no_rate(): void
    {
        $this->getJson('/api/stats')->assertOk()
            ->assertJson(['clients' => 0, 'places' => 0, 'reviews' => 0, 'satisfaction' => null, 'weeks' => [], 'includes_demo' => false]);
    }

    public function test_totals_ignore_suspended_clients_and_the_signed_in_company(): void
    {
        $this->client('A', ['very_happy', 'happy', 'unhappy'], false);
        $this->client('B', ['very_unhappy'], false);
        $this->client('Suspendu', ['very_happy'], true, false);
        $expected = ['clients' => 2, 'places' => 2, 'reviews' => 4, 'satisfaction' => 50, 'includes_demo' => false, 'showcase' => [],
            'sentiments' => ['very_happy' => 1, 'happy' => 1, 'unhappy' => 1, 'very_unhappy' => 1],
            'weeks' => [['start' => now()->subDays(6)->toDateString(), 'reviews' => 4, 'satisfaction' => 50]]];
        $this->getJson('/api/stats')->assertExactJson($expected);

        Cache::flush();
        $this->actAs($this->makeUser(\App\Models\Organization::firstWhere('name', 'A'), 'admin'))->getJson('/api/stats')->assertExactJson($expected);
    }

    public function test_reviews_fall_into_rolling_weeks(): void
    {
        $this->client('A', ['happy', 'unhappy', 'unhappy', 'unhappy'], false);
        foreach ([0, 6, 7, 84] as $i => $daysAgo) {
            Feedback::query()->orderBy('id')->skip($i)->first()->forceFill(['created_at' => now()->subDays($daysAgo)])->save();
        }
        $weeks = $this->getJson('/api/stats')->assertJsonPath('reviews', 4)->json('weeks');
        $this->assertSame([1, 2], array_column($weeks, 'reviews'));
        $this->assertSame(now()->subDays(13)->toDateString(), $weeks[0]['start']);
    }

    public function test_a_logo_is_public_only_once_the_superadmin_chooses_it(): void
    {
        $org = $this->makeOrg('BGFI');
        $org->update(['logo_url' => '/images/x.png']);
        $this->getJson('/api/stats')->assertJsonPath('showcase', []);

        $this->withHeader('Origin', 'http://localhost');
        $this->actAs($this->makeUser($org, 'admin'))->putJson("/api/admin/clients/{$org->id}", ['show_on_landing' => true])->assertForbidden();
        $this->actAs($this->makeUser(null, 'super_admin'))->putJson("/api/admin/clients/{$org->id}", ['show_on_landing' => true])
            ->assertOk()->assertJsonPath('client.show_on_landing', true);
        $this->getJson('/api/stats')->assertJsonPath('showcase', [['name' => 'BGFI', 'logo_url' => '/images/x.png']]);

        $org->fresh()->update(['is_active' => false]);
        $this->getJson('/api/stats')->assertJsonPath('showcase', []);
    }

    public function test_a_client_changing_its_logo_or_name_loses_the_public_display(): void
    {
        Storage::fake('public');
        $this->withHeader('Origin', 'http://localhost');
        $org = $this->makeOrg('BGFI');
        $admin = $this->makeUser($org, 'admin');
        $super = $this->makeUser(null, 'super_admin');
        $approve = fn () => $this->actAs($super)->putJson("/api/admin/clients/{$org->id}", ['show_on_landing' => true])->assertOk();
        $org->update(['logo_url' => '/images/x.png']);

        $approve();
        $this->actAs($super)->postJson("/api/admin/clients/{$org->id}/logo", ['logo' => UploadedFile::fake()->image('a.png')])->assertOk();
        $this->assertTrue($org->fresh()->show_on_landing, 'un changement fait par le superadmin garde son accord');

        $this->actAs($admin)->postJson('/api/settings/organization/logo', ['logo' => UploadedFile::fake()->image('b.png')])->assertOk();
        $this->assertFalse($org->fresh()->show_on_landing);

        $approve();
        $this->actAs($admin->fresh())->putJson('/api/settings/organization', ['name' => 'Autre'])->assertOk();
        $this->getJson('/api/stats')->assertJsonPath('showcase', []);

        $this->putJson('/api/settings/organization', ['logo_url' => 'https://pirate.test/x.png'])->assertStatus(422);
    }

    public function test_demo_reviews_are_declared(): void
    {
        $this->client('A', ['happy'], true);
        $this->getJson('/api/stats')->assertJsonPath('includes_demo', true);
    }
}
