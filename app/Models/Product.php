<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'specification',
        'stock_bultos',
    ];

    //Obtener el historial de movimientos de este producto terminado.

    public function movements(): MorphMany
    {
        return $this->morphMany(InventoryMovement::class, 'movable');
    }
}