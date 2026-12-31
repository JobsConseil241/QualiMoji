<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use BelongsToTenant, HasUuids;

    protected $fillable = [
        'is_demo',
        'organization_id',
        'zone_id',
        'name',
        'city',
        'address',
        'region',
        'is_active',
        'questionnaire_mode',
    ];

    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Agences dont le kiosque public est accessible. */
    public function scopeOpenToPublic(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereHas('organization', fn ($q) => $q->where('is_active', true));
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function feedbacks()
    {
        return $this->hasMany(Feedback::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }

    public function userAssignments()
    {
        return $this->hasMany(UserBranchAssignment::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_branch_assignments');
    }

    public function openQuestions()
    {
        return $this->hasMany(OpenQuestion::class);
    }

    public function effectiveQuestionnaireMode(): string
    {
        if ($this->questionnaire_mode !== null) {
            return $this->questionnaire_mode;
        }
        return $this->organization?->questionnaire_mode ?? 'quadrimoji';
    }
}
