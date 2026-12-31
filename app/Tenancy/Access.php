<?php

namespace App\Tenancy;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Collection;

/** Droits et périmètre de chaque rôle (conception marque blanche, §5.2). */
class Access
{
    private const MANAGERS = ['admin', 'owner', 'it_admin'];

    private const WHOLE_COMPANY = ['admin', 'owner', 'it_admin', 'quality_director', 'viewer'];

    public static function canManageOrganization(User $user): bool
    {
        return in_array($user->effectiveRole(), self::MANAGERS, true);
    }

    public static function canEditOrgQuestionnaire(User $user): bool
    {
        return self::canManageOrganization($user) || $user->hasRole('quality_director');
    }

    public static function canTreatFeedback(User $user): bool
    {
        return self::canEditOrgQuestionnaire($user)
            || $user->hasRole('zone_director')
            || $user->hasRole('branch_director');
    }

    public static function canEditBranch(User $user, string $branchId): bool
    {
        if (self::canEditOrgQuestionnaire($user)) {
            return true;
        }

        return self::canTreatFeedback($user) && self::branchIds($user)->contains($branchId);
    }

    public static function seesWholeCompany(User $user): bool
    {
        return in_array($user->effectiveRole(), self::WHOLE_COMPANY, true);
    }

    /** Agences actives visibles par l'utilisateur. */
    public static function branchIds(User $user): Collection
    {
        $query = Branch::where('organization_id', $user->tenantId())->where('is_active', true);

        if (self::seesWholeCompany($user)) {
            return $query->pluck('id');
        }
        if ($user->hasRole('zone_director') && $user->userRole?->zone_id) {
            return $query->where('zone_id', $user->userRole->zone_id)->pluck('id');
        }

        return $query->whereIn('id', $user->branchAssignments()->pluck('branch_id'))->pluck('id');
    }

    public static function permissions(User $user): array
    {
        return [
            'manage_organization' => self::canManageOrganization($user),
            'edit_org_questionnaire' => self::canEditOrgQuestionnaire($user),
            'treat_feedback' => self::canTreatFeedback($user),
        ];
    }

    /** Écran d'arrivée après la connexion. */
    public static function home(User $user): string
    {
        $role = $user->effectiveRole();
        if ($role === 'super_admin') {
            return '/admin';
        }
        if ($role === 'it_admin') {
            return '/settings';
        }
        if ($role === 'branch_director' && ($branchId = self::branchIds($user)->first())) {
            return "/branches/{$branchId}";
        }

        return '/dashboard';
    }

    /** Une ressource hors périmètre est traitée comme inexistante. */
    public static function abortUnlessVisible(User $user, ?string $branchId): void
    {
        abort_unless(self::seesWholeCompany($user) || self::branchIds($user)->contains($branchId), 404);
    }
}
