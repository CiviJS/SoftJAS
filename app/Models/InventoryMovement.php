<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    use HasFactory;

    protected $table = 'inventory_movements';

    protected $fillable = [
        'type',
        'raw_material_id',
        'product_id',
        'volumen_unitario',
        'cantidad',
        'destination_or_source',
        'responsible_user',
        'notes',
        'movement_date',
        'is_annuled',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'volumen_unitario' => 'decimal:2',
        'is_annuled' => 'boolean',
        'movement_date' => 'date:Y-m-d',
    ];

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class, 'raw_material_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}