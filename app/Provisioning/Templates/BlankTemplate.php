<?php

namespace App\Provisioning\Templates;

class BlankTemplate extends ClientTemplate
{
    public function label(): string
    {
        return 'Vierge';
    }

    public function description(): string
    {
        return 'Questions neutres, valables pour toute activité qui reçoit du public.';
    }

    public function branchLabels(): array
    {
        return ['Site', 'Sites'];
    }

    public function branches(): array
    {
        return [['name' => 'Site principal', 'city' => null]];
    }

    public function positiveOptions(): array
    {
        return ['Accueil', 'Rapidité', 'Qualité du service', 'Clarté des informations', 'Cadre agréable'];
    }

    public function negativeOptions(): array
    {
        return ['Accueil', 'Temps d\'attente', 'Qualité du service', 'Manque d\'informations', 'État des lieux'];
    }
}
