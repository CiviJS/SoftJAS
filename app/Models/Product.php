<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'specification',
        'stock_bultos',
    ];

    /**
     * Obtener el historial de movimientos de este producto terminado.
     */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }
}