<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RawMaterial extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'raw_materials';

    protected $fillable = [
        'type_material_id',
        'name',
        'brand',
        'volumen_unitario',
        'unit_type',
        'unidades',
        'stock_total',
        'min_alert_unidades',
    ];

    protected $casts = [
        'type_material_id' => 'integer',
        'volumen_unitario' => 'decimal:2',
        'stock_total' => 'decimal:2',
        'unidades' => 'integer',
        'min_alert_unidades' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function typeMaterial(): BelongsTo
    {
        return $this->belongsTo(TypeMaterial::class, 'type_material_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'raw_material_id');
    }

    public function maintenances(): BelongsToMany
    {
        return $this->belongsToMany(MachineMaintenance::class, 'maintenance_raw_material', 'raw_material_id', 'machine_maintenance_id')
            ->withPivot('cantidad_usada')
            ->withTimestamps();
    }
}