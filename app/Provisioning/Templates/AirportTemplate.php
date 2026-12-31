<?php

namespace App\Provisioning\Templates;

class AirportTemplate extends ClientTemplate
{
    public function label(): string
    {
        return 'Aéroport';
    }

    public function description(): string
    {
        return 'Sept espaces à évaluer : sûreté, bagages, accueil, propreté, salon VIP, commerces, expérience générale.';
    }

    public function branchLabels(): array
    {
        return ['Site', 'Sites'];
    }

    public function branches(): array
    {
        return [
            ['name' => 'Terminal Arrivées', 'city' => 'Libreville'],
            ['name' => 'Terminal Départs', 'city' => 'Libreville'],
        ];
    }

    public function positiveOptions(): array
    {
        return ['Personnel accueillant', 'Lieux propres', 'Orientation facile', 'Espaces confortables', 'Service efficace'];
    }

    public function negativeOptions(): array
    {
        return ['Temps d\'attente', 'Accueil du personnel', 'Propreté', 'Orientation', 'Bagages', 'Confort des espaces'];
    }

    public function areas(): array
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
