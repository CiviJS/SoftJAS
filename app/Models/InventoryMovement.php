<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'raw_material_id',
        'product_id',
        'quantity_kg',
        'quantity_bultos',
        'destination_or_source',
        'responsible_user',
        'notes',
        'movement_date',
        'is_annuled',
    ];

    /**
     * Obtener la materia prima asociada al movimiento (si aplica).
     */
    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class, 'raw_material_id');
    }

    /**
     * Obtener el producto terminado asociado al movimiento (si aplica).
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}