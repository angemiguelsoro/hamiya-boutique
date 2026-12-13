<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

/** Ajoute automatiquement chaque ajout / modification / suppression au journal. */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn ($model) => ActivityLog::record('created', $model));
        static::updated(fn ($model) => ActivityLog::record('updated', $model));
        static::deleted(fn ($model) => ActivityLog::record('deleted', $model));
    }

    /** Nom lisible de l'élément dans le journal. */
    public function activityLabel(): string
    {
        foreach (['name', 'label', 'client_name'] as $attr) {
            if (! empty($this->attributes[$attr])) {
                return (string) $this->attributes[$attr];
            }
        }

        return '#'.$this->getKey();
    }
}
