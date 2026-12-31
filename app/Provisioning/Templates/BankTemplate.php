<?php

namespace App\Provisioning\Templates;

class BankTemplate extends ClientTemplate
{
    public function label(): string
    {
        return 'Banque';
    }

    public function description(): string
    {
        return "Accueil, attente, conseil et guichets automatiques d'un réseau d'agences.";
    }

    public function branchLabels(): array
    {
        return ['Agence', 'Agences'];
    }

    public function branches(): array
    {
        return [
            ['name' => 'Agence Démo Centre', 'city' => 'Libreville'],
            ['name' => 'Agence Démo Nord', 'city' => 'Libreville'],
            ['name' => 'Agence Démo Littoral', 'city' => 'Port-Gentil'],
            ['name' => 'Agence Démo Sud', 'city' => 'Franceville'],
        ];
    }

    public function positiveOptions(): array
    {
        return ['Accueil chaleureux', 'Attente courte', 'Conseiller à l\'écoute', 'Explications claires', 'Guichet automatique disponible'];
    }

    public function negativeOptions(): array
    {
        return ['Attente trop longue', 'Accueil décevant', 'Conseiller indisponible', 'Demande non résolue', 'Guichet automatique en panne'];
    }
}
