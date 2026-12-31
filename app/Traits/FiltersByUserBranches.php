<?php

namespace App\Traits;

use App\Tenancy\Access;
use Illuminate\Database\Eloquent\Builder;

trait FiltersByUserBranches
{
    private function getUserBranchIds($user)
    {
        return Access::branchIds($user);
    }

    /** Alertes de toute l'entreprise, ou seulement des agences visibles. */
    private function scopeAlerts(Builder $query, $user): Builder
    {
        return Access::seesWholeCompany($user)
            ? $query->where('organization_id', $user->tenantId())
            : $query->whereIn('branch_id', Access::branchIds($user));
    }
}
