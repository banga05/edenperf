<?php

namespace App\Models\Concerns;

use App\Support\Audit;

/**
 * Inscrit au journal d'activité chaque création, modification (champs changés, avant → après)
 * et suppression du modèle.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($model) => Audit::model('created', $model));
        static::updated(fn ($model) => Audit::model('updated', $model));
        static::deleted(fn ($model) => Audit::model('deleted', $model));
    }
}
