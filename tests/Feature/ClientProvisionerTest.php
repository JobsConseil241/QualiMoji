<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Branch;
use App\Models\Feedback;
use App\Models\KioskConfig;
use App\Models\Organization;
use App\Models\QuestionConfig;
use App\Models\User;
use App\Models\ZoneConfig;
use App\Provisioning\ClientProvisioner;
use App\Provisioning\DemoDataGenerator;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClientProvisionerTest extends TestCase
{
    private function provision(array $data = []): array
    {
        return app(ClientProvisioner::class)->create([
            'name' => 'Client', 'template' => 'blank', 'admin_name' => 'Admin', 'admin_email' => 'admin-' . uniqid() . '@example.test', ...$data,
        ]);
    }

    public static function templates(): array
    {
        return [['bank', 0, 'Agence'], ['airport', 7, 'Site'], ['blank', 0, 'Site']];
    }

    #[DataProvider('templates')]
    public function test_each_template_gives_a_ready_space(string $template, int $areas, string $label): void
    {
        $org = $this->provision(['template' => $template])['organization'];

        $this->assertSame(4, QuestionConfig::where('organization_id', $org->id)->count());
        $this->assertSame(1, KioskConfig::where('organization_id', $org->id)->count());
        $this->assertSame($areas, ZoneConfig::where('organization_id', $org->id)->count());
        $this->assertSame($label, $org->branch_label_singular);
        $branch = Branch::where('organization_id', $org->id)->firstOrFail();
        $this->getJson("/api/kiosk/config/{$branch->id}")->assertOk()->assertJsonCount(4, 'question_configs')->assertJsonCount($areas, 'zones');
    }

    public function test_creation_rolls_back_entirely(): void
    {
        $this->provision(['admin_email' => 'pris@example.test']);
        try {
            $this->provision(['name' => 'Second', 'admin_email' => 'pris@example.test']);
            $this->fail('Une exception était attendue.');
        } catch (\Illuminate\Database\QueryException) {
        }
        $this->assertSame(1, Organization::count());
        $this->assertSame(1, User::count());
    }

    public function test_slug_is_normalised_and_unique(): void
    {
        $this->assertSame('societe-generale', $this->provision(['name' => 'Société Générale'])['organization']->slug);
        $this->assertSame('societe-generale-2', $this->provision(['name' => 'Société Générale'])['organization']->slug);
        $this->assertSame('admin-2', $this->provision(['name' => 'Admin'])['organization']->slug);
    }

    public function test_demo_covers_ninety_days_without_contacts_or_jobs(): void
    {
        Queue::fake();
        $org = $this->provision(['template' => 'bank', 'with_demo' => true])['organization'];

        $this->assertTrue(Feedback::where('created_at', '>=', now()->subDays(7))->exists());
        $this->assertTrue(Feedback::where('created_at', '<=', now()->subDays(80))->exists());
        $this->assertFalse(Feedback::where('created_at', '>', now())->exists());
        $this->assertFalse(Feedback::where('is_demo', false)->exists());
        $this->assertFalse(Feedback::whereNotNull('customer_phone')->orWhereNotNull('customer_email')->exists());
        $this->assertTrue(Alert::where('organization_id', $org->id)->where('status', 'active')->exists());
        Queue::assertNothingPushed();
    }

    public function test_refresh_replaces_and_clear_keeps_real_feedback(): void
    {
        $org = $this->provision(['with_demo' => true])['organization'];
        $other = $this->provision(['with_demo' => true])['organization'];
        $otherCount = Feedback::whereIn('branch_id', $other->branches()->select('id'))->count();
        $real = Feedback::create(['branch_id' => $org->branches()->first()->id, 'sentiment' => 'happy', 'questionnaire_mode' => 'quadrimoji']);
        $ids = Feedback::where('is_demo', true)->whereIn('branch_id', $org->branches()->select('id'))->pluck('id');

        $demo = app(DemoDataGenerator::class);
        $demo->refresh($org);
        $this->assertFalse(Feedback::whereIn('id', $ids)->exists());

        $demo->clear($org);
        $this->assertSame([$real->id], Feedback::whereIn('branch_id', $org->branches()->select('id'))->pluck('id')->all());
        $this->assertSame($otherCount, Feedback::whereIn('branch_id', $other->branches()->select('id'))->count());
    }

    public function test_super_admin_command(): void
    {
        $this->artisan('qualimoji:super-admin', ['email' => 'chef@example.test'])
            ->expectsQuestion('Mot de passe (12 caractères minimum)', 'court')->assertFailed();
        $this->artisan('qualimoji:super-admin', ['email' => 'chef@example.test'])
            ->expectsQuestion('Mot de passe (12 caractères minimum)', 'assez-long-123')->assertSuccessful();
        $this->assertTrue(User::where('email', 'chef@example.test')->sole()->isSuperAdmin());
    }

    public function test_demo_branches_use_the_word_chosen_by_the_client(): void
    {
        $result = app(\App\Provisioning\ClientProvisioner::class)->create([
            'name' => 'Pharmacie', 'template' => 'bank', 'branch_label_singular' => 'Officine', 'branch_label_plural' => 'Officines',
            'admin_name' => 'Awa', 'admin_email' => 'awa@example.test',
        ]);
        foreach ($result['organization']->branches()->pluck('name') as $name) {
            $this->assertStringStartsWith('Officine ', $name);
        }
    }
}
