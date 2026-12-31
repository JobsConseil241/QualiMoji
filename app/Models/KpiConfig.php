<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class KpiConfig extends Model
{
    use BelongsToTenant, HasUuids;

    protected $fillable = [
        'user_id',
        'organization_id',
        'branch_id',
        'config_key',
        'config_value',
        'is_mandatory',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'config_value' => 'array',
            'is_mandatory' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Enregistre une valeur et retire les doublons laissés par l'ancien fonctionnement (une ligne par utilisateur). */
    public static function put(string $organizationId, ?string $branchId, string $key, mixed $value, User $user): self
    {
        $scope = ['organization_id' => $organizationId, 'branch_id' => $branchId, 'config_key' => $key];
        $config = static::updateOrCreate($scope, ['user_id' => $user->id, 'config_value' => $value]);
        static::where($scope)->whereKeyNot($config->id)->delete();

        return $config;
    }

    /**
     * Get the effective config for a branch: branch-specific first, then org default.
     */
    public static function getEffective(string $organizationId, string $branchId, string $configKey): ?self
    {
        // Try branch-specific first
        $config = static::where('organization_id', $organizationId)
            ->where('branch_id', $branchId)
            ->where('config_key', $configKey)
            ->latest('updated_at')
            ->first();

        if ($config) return $config;

        // Fallback to org-level
        return static::where('organization_id', $organizationId)
            ->whereNull('branch_id')
            ->where('config_key', $configKey)
            ->latest('updated_at')
            ->first();
    }
}
