<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Provisioning\ClientProvisioner;
use Illuminate\Database\Seeder;

/**
 * Espaces BGFI et GSEZ avec avis fictifs, utilisable en ligne : chaque admin reçoit un mot de passe
 * aléatoire, affiché une seule fois. Un espace déjà présent n'est jamais modifié.
 */
class ClientSpacesSeeder extends Seeder
{
    public const CLIENTS = [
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

    public function run(ClientProvisioner $provisioner): void
    {
        $created = [];
        foreach (self::CLIENTS as $client) {
            if (Organization::where('slug', $client['slug'])->exists()) {
                $this->command?->warn("{$client['name']} existe déjà : rien n'est modifié.");

                continue;
            }
            $password = $provisioner->create([...$client, 'with_demo' => true])['password'];
            $created[] = [$client['name'], "/c/{$client['slug']}", $client['admin_email'], $password];
        }

        if ($created) {
            $this->command?->table(['Client', 'Connexion', 'E-mail', 'Mot de passe'], $created);
            $this->command?->warn('Notez ces mots de passe : ils ne seront plus affichés.');
        }
    }
}
