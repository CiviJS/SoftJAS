<?php

namespace App\Models;

use App\Models\Concerns\RecordsCreator;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MachineMaintenance extends Model
{
    use RecordsCreator;
    use HasFactory;
    use SoftDeletes;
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