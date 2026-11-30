<?php

namespace App\Models;

use App\Models\Concerns\RecordsCreator;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use RecordsCreator;
    use HasFactory;
    use SoftDeletes;

    // Umbral visual de "stock bajo" en bultos (tarjetas de producto terminado)
    public const LOW_STOCK_BULTOS = 5;

    protected $fillable = [
        'name',
        'specification',
        'stock_bultos',
        'notes',
    ];

    protected $casts = [
        'stock_bultos' => 'integer',
    ];

    //Obtener el historial de movimientos de este producto terminado.

    public function movements(): MorphMany
    {
        return $this->morphMany(InventoryMovement::class, 'movable');
    }
}
