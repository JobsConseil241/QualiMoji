<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\KioskConfig;
use App\Models\Organization;
use App\Models\QuestionConfig;
use App\Models\User;
use App\Models\UserRole;
use App\Models\ZoneConfig;
use Illuminate\Database\Seeder;

class GsezAirportSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::firstOrCreate(
            ['name' => 'GSEZ'],
            [
                'questionnaire_mode' => 'quadrimoji',
                // Branding GSEZ (Phase 0). Vert exact du logo GSEZ (#009B3E).
                // Logo à public/images/gsez-logo.png. (Bleu logo : #2E2874.)
                'primary_color' => '#009B3E',
                'logo_url' => '/images/gsez-logo.png',
                'kiosk_show_org_name' => true,
                'kiosk_show_branch_name' => true,
            ]
        );

        Branch::firstOrCreate(
            ['organization_id' => $org->id, 'name' => 'GSEZ Airport'],
            ['is_active' => true, 'questionnaire_mode' => null, 'city' => 'Libreville']
        );

        $admin = User::firstOrCreate(
            ['email' => 'admin@gsez.local'],
            ['name' => 'GSEZ Admin', 'password' => bcrypt('change-me-now'), 'organization_id' => $org->id]
        );

        // Rôle admin (sinon ProtectedRoute bloque le panneau après login).
        UserRole::updateOrCreate(['user_id' => $admin->id], ['role' => 'admin']);

        KioskConfig::firstOrCreate(
            ['organization_id' => $org->id, 'branch_id' => null],
            [
                'welcome_message' => 'Comment s\'est passée votre expérience aujourd\'hui ?',
                'auto_reset_delay' => 5,
                'inactivity_timeout' => 30,
                'footer_text' => 'GSEZ Airport',
            ]
        );

        // 4 sentiments non-neutres (quadrimoji)
        $sentiments = [
            ['sentiment' => 'very_happy', 'emoji' => '😍', 'label' => 'Très satisfait', 'sort_order' => 0],
            ['sentiment' => 'happy', 'emoji' => '🙂', 'label' => 'Satisfait', 'sort_order' => 1],
            ['sentiment' => 'unhappy', 'emoji' => '😐', 'label' => 'Insatisfait', 'sort_order' => 2],
            ['sentiment' => 'very_unhappy', 'emoji' => '😡', 'label' => 'Très insatisfait', 'sort_order' => 3],
        ];
        foreach ($sentiments as $s) {
            QuestionConfig::firstOrCreate(
                ['organization_id' => $org->id, 'branch_id' => null, 'sentiment' => $s['sentiment']],
                [
                    'user_id' => $admin->id,
                    'emoji' => $s['emoji'],
                    'label' => $s['label'],
                    'question' => '',
                    'options' => [],
                    'allow_free_text' => true,
                    'is_active' => true,
                    'sort_order' => $s['sort_order'],
                ]
            );
        }

        foreach ($this->zones() as $i => $z) {
            ZoneConfig::firstOrCreate(
                ['organization_id' => $org->id, 'branch_id' => null, 'key' => $z['key']],
                [
                    'label' => $z['label'],
                    'icon' => $z['icon'],
                    'negative_options' => $z['negative'],
                    'positive_options' => $z['positive'],
                    'allow_free_text' => true,
                    'is_active' => true,
                    'sort_order' => $i,
                ]
            );
        }
    }

    private function zones(): array
    {
        return [
            [
                'key' => 'security', 'label' => 'Sûreté', 'icon' => 'Shield',
                'negative' => ['Attente trop longue', 'File mal organisée', 'Attitude des agents', 'Manque d\'explications', 'Procédure trop intrusive'],
                'positive' => ['Passage rapide', 'File bien organisée', 'Agents courtois', 'Explications claires', 'Procédure fluide'],
            ],
            [
                'key' => 'baggage', 'label' => 'Bagages', 'icon' => 'Luggage',
                'negative' => ['Attente trop longue', 'Bagage abîmé', 'Bagage manquant', 'Tapis mal indiqué', 'Chariots indisponibles'],
                'positive' => ['Récupération rapide', 'Bagages en bon état', 'Tapis bien indiqué', 'Chariots disponibles'],
            ],
            [
                'key' => 'welcome', 'label' => 'Accueil & orientation', 'icon' => 'Navigation',
                'negative' => ['Signalétique insuffisante', 'Personnel introuvable', 'Information erronée', 'Barrière de langue', 'Comptoir fermé'],
                'positive' => ['Signalétique claire', 'Personnel disponible', 'Infos utiles', 'Accueil multilingue'],
            ],
            [
                'key' => 'cleanliness', 'label' => 'Propreté', 'icon' => 'Sparkles',
                'negative' => ['Toilettes sales', 'Sols/sièges sales', 'Poubelles pleines', 'Mauvaise odeur', 'Savon/papier manquant'],
                'positive' => ['Toilettes propres', 'Espaces impeccables', 'Bonne odeur', 'Sanitaires bien équipés'],
            ],
            [
                'key' => 'vip_lounge', 'label' => 'Salon VIP', 'icon' => 'Crown',
                'negative' => ['Accueil décevant', 'Restauration médiocre', 'Inconfort/saleté', 'Wifi défaillant', 'Personnel absent', 'Attente'],
                'positive' => ['Accueil chaleureux', 'Bonne restauration', 'Confort/propreté', 'Bon wifi', 'Personnel attentionné'],
            ],
            [
                'key' => 'shops', 'label' => 'Commerces & restaurants', 'icon' => 'ShoppingBag',
                'negative' => ['Prix trop élevés', 'Choix limité', 'Qualité des produits', 'Attente en caisse', 'Accueil du personnel', 'Horaires'],
                'positive' => ['Bon rapport qualité-prix', 'Large choix', 'Bons produits', 'Service rapide', 'Personnel agréable'],
            ],
            [
                'key' => 'overall', 'label' => 'Expérience générale', 'icon' => 'Plane',
                'negative' => ['Temps d\'attente', 'Accueil du personnel', 'Propreté', 'Orientation', 'Bagages', 'Confort des espaces'],
                'positive' => ['Personnel accueillant', 'Lieux propres', 'Orientation facile', 'Espaces confortables', 'Service efficace'],
            ],
        ];
    }
}
