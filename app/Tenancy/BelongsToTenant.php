<?php

namespace App\Tenancy;

use Illuminate\Database\Eloquent\Builder;

/**
 * Filtre le modèle sur l'entreprise courante, y compris dans le route-model binding
 * (une ressource d'une autre entreprise répond donc 404).
 * Sans entreprise courante (kiosque public, jobs, commandes), aucun filtre ne s'applique.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $query) {
            if ($id = app(CurrentTenant::class)->id()) {
                $query->where($query->getModel()->qualifyColumn('organization_id'), $id);
            }
        });

        static::creating(function ($model) {
            $model->organization_id ??= app(CurrentTenant::class)->id();
        });
    }
}
