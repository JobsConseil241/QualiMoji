<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use BelongsToTenant, HasUuids;

    protected $fillable = [
        'organization_id',
        'actor_id',
        'actor_email',
        'action',
        'target_type',
        'target_id',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    /** Dernier rempart : un secret ne doit jamais être écrit dans le journal. */
    protected static function booted(): void
    {
        static::saving(function (self $log) {
            if (is_array($log->details)) {
                $log->details = collect($log->details)->except(['password', 'current_password', 'token'])->all();
            }
        });
    }

    public static function record(User $actor, string $action, string $targetType, ?string $targetId = null, array $details = []): void
    {
        static::create([
            'actor_id' => $actor->id,
            'actor_email' => $actor->email,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'details' => $details,
        ]);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
