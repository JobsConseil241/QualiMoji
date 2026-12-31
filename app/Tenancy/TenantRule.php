<?php

namespace App\Tenancy;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class TenantRule
{
    /** L'identifiant reçu doit exister dans l'entreprise courante. */
    public static function exists(string $table): Exists
    {
        return Rule::exists($table, 'id')->where('organization_id', app(CurrentTenant::class)->id());
    }
}
