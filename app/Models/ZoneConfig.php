<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ZoneConfig extends Model
{
    use BelongsToTenant, HasUuids;

    protected $fillable = [
        'organization_id',
        'branch_id',
        'key',
        'label',
        'icon',
        'negative_options',
        'positive_options',
        'allow_free_text',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'negative_options' => 'array',
            'positive_options' => 'array',
            'allow_free_text' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
