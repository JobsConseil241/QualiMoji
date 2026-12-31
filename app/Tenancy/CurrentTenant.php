<?php

namespace App\Tenancy;

use App\Models\Organization;

/** L'entreprise dont les données sont visibles pendant la requête en cours. */
class CurrentTenant
{
    private ?Organization $organization = null;

    private bool $entered = false;

    /** @param bool $entered vrai quand un superadmin est entré dans l'espace d'un client */
    public function set(?Organization $organization, bool $entered = false): void
    {
        $this->organization = $organization;
        $this->entered = $organization !== null && $entered;
    }

    public function id(): ?string
    {
        return $this->organization?->id;
    }

    public function organization(): ?Organization
    {
        return $this->organization;
    }

    public function isEntered(): bool
    {
        return $this->entered;
    }
}
