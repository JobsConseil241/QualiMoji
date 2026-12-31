<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Organization extends Model
{
    use HasUuids;

    /** Adresses réservées par l'application. */
    public const RESERVED_SLUGS = ['admin', 'api', 'login', 'dashboard', 'settings', 'kiosk', 'c', 'storage'];

    protected static function booted(): void
    {
        // La page d'accueil suit tout de suite un client ajouté, modifié ou suspendu.
        // L'accord d'affichage public vaut pour le nom et le logo vus par le superadmin, pas pour leur remplaçant.
        static::updating(function (self $org) {
            if ($org->isDirty(['name', 'logo_url']) && ! auth()->user()?->isSuperAdmin()) {
                $org->show_on_landing = false;
            }
        });
        static::saved(fn () => Cache::forget('public-stats'));
        static::creating(fn (self $org) => $org->slug ??= self::uniqueSlug($org->name));
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'client';
        $slug = $base;
        for ($i = 2; in_array($slug, self::RESERVED_SLUGS, true) || self::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }

    protected $fillable = [
        'name',
        'slug',
        'is_active',
        'template',
        'branch_label_singular',
        'branch_label_plural',
        'logo_url',
        'primary_color',
        'kiosk_logo_size',
        'kiosk_logo_position',
        'kiosk_show_org_name',
        'kiosk_show_branch_name',
        'questionnaire_mode',
        'show_on_landing',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_on_landing' => 'boolean',
            'kiosk_show_org_name' => 'boolean',
            'kiosk_show_branch_name' => 'boolean',
        ];
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function branches()
    {
        return $this->hasMany(Branch::class);
    }

    public function zones()
    {
        return $this->hasMany(Zone::class);
    }

    public function questionConfigs()
    {
        return $this->hasMany(QuestionConfig::class);
    }

    public function openQuestions()
    {
        return $this->hasMany(OpenQuestion::class);
    }

    public function kioskConfigs()
    {
        return $this->hasMany(KioskConfig::class);
    }

    public function kpiConfigs()
    {
        return $this->hasMany(KpiConfig::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }
}
