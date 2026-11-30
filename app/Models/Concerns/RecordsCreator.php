<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Guarda automáticamente qué usuario creó el registro (columna created_by).
 *
 * - Se asigna en el evento "creating" con el usuario autenticado, así ningún
 *   controlador ni servicio puede olvidarlo.
 * - Seeders y comandos (sin sesión) dejan null y se muestran como "Sistema".
 */
trait RecordsCreator
{
    public static function bootRecordsCreator(): void
    {
        static::creating(function ($model) {
            if (empty($model->created_by) && auth()->check()) {
                $model->created_by = auth()->id();
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDefault(['name' => 'Sistema']);
    }
}
