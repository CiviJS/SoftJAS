<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Foto optimizada de una máquina (ver MachineImageService).
 * La columna "data" (base64) nunca se carga al listar: se selecciona explícitamente
 * solo en la ruta que sirve la imagen.
 */
class MachineImage extends Model
{
    protected $fillable = ['machine_id', 'mime', 'data', 'width', 'height', 'bytes', 'hash'];

    protected $hidden = ['data'];

    protected $casts = [
        'width' => 'integer',
        'height' => 'integer',
        'bytes' => 'integer',
    ];

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }
}
