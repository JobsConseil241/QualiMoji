<?php

namespace App\Models;

use App\Tenancy\CurrentTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    use HasUuids;

    protected static function booted(): void
    {
        // Un avis appartient à l'entreprise de son agence.
        static::addGlobalScope('tenant', function (Builder $query) {
            if (app(CurrentTenant::class)->id()) {
                $query->whereIn($query->getModel()->qualifyColumn('branch_id'), Branch::query()->select('id'));
            }
        });
    }

    protected $table = 'feedbacks';

    protected $fillable = [
        'is_demo',
        'branch_id',
        'sentiment',
        'zone_area',
        'questionnaire_mode',
        'follow_up_responses',
        'customer_name',
        'customer_gender',
        'customer_email',
        'customer_phone',
        'customer_notified',
        'wants_callback',
    ];

    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
            'follow_up_responses' => 'array',
            'customer_notified' => 'boolean',
            'wants_callback' => 'boolean',
        ];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function whatsappLogs()
    {
        return $this->hasMany(WhatsappLog::class);
    }
}
