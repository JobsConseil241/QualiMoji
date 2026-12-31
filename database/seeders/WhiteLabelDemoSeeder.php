<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use App\Models\UserRole;
use App\Provisioning\ClientProvisioner;
use App\Provisioning\DemoDataGenerator;
use Illuminate\Database\Seeder;

/** Espaces de présentation BGFI et GSEZ, plus un superadmin. Relançable : rien n'est créé en double. */
class WhiteLabelDemoSeeder extends Seeder
{
    private const CLIENTS = [
        [
            'name' => 'BGFIBank', 'slug' => 'bgfi', 'template' => 'bank',
            'logo_url' => '/images/bgfi-logo.jpg', 'primary_color' => '#003868',
            'admin_name' => 'Admin BGFIBank', 'admin_email' => 'admin@bgfi.test',
        ],
        [
            'name' => 'GSEZ', 'slug' => 'gsez', 'template' => 'airport',
            'logo_url' => '/images/gsez-logo.png', 'primary_color' => '#009B3E',
            'admin_name' => 'Admin GSEZ', 'admin_email' => 'admin@gsez.test',
        ],
    ];

    public function run(ClientProvisioner $provisioner, DemoDataGenerator $demo): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Comptes à mot de passe connu : interdit en production.');
        }

        foreach (self::CLIENTS as $client) {
            $organization = Organization::firstWhere('slug', $client['slug']);
            if (! $organization) {
                $provisioner->create([...$client, 'admin_password' => config('qualimoji.demo_password'), 'with_demo' => true]);

                continue;
            }

            $this->account($client['admin_email'], $client['admin_name'], 'admin', $organization->id);
            $demo->refresh($organization);
        }

        $this->account('superadmin@jobs-conseil.test', 'JOBS Conseil', 'super_admin', null);
    }

    private function account(string $email, string $name, string $role, ?string $organizationId): void
    {
        $user = User::firstOrCreate(['email' => $email], [
            'name' => $name,
            'full_name' => $name,
            'password' => config('qualimoji.demo_password'),
            'organization_id' => $organizationId,
            'is_active' => true,
        ]);
        UserRole::firstOrCreate(['user_id' => $user->id], ['role' => $role]);
    }
}
