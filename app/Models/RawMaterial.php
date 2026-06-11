<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RawMaterial extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'raw_materials';

    protected $fillable = [
        'name',
        'brand',
        'stock_kg',
        'stock_bultos',
        'min_alert_bultos',
    ];

    protected $dates = ['deleted_at'];

    /**
     * Obtener el historial de movimientos de esta materia prima.
     */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }
}