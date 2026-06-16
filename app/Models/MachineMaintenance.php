<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MachineMaintenance extends Model
{
    use HasFactory;

    protected $table = 'machine_maintenances';

    protected $fillable = [
        'machine_id',
        'maintenance_date',
        'type',
        'description',
        'responsible',
    ];

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class)->withTrashed();
    }

    public function rawMaterials(): BelongsToMany
    {
        return $this->belongsToMany(RawMaterial::class, 'maintenance_raw_material', 'machine_maintenance_id', 'raw_material_id')
            ->withPivot('cantidad_usada')
            ->withTimestamps();
    }
}