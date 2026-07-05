<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
class InventoryMovement extends Model
{
    use HasFactory;
    use SoftDeletes;
    protected $table = 'inventory_movements';

    protected $fillable = [
        'type',
        'movable_type',
        'movable_id',
        'volumen_unitario',
        'cantidad',
        'destination_or_source',
        'responsible_user',
        'notes',
        'movement_date',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'volumen_unitario' => 'decimal:2',
        'movement_date' => 'date:Y-m-d',
    ];

    public function movable()
    {
        return $this->morphTo()->withTrashed();
    }

    public function getStatus(): bool
    {
        return !$this->trashed();
    }
}