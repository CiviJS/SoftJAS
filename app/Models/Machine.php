<?php

namespace App\Models;

use App\Models\Concerns\RecordsCreator;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MachineMaintenance;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Machine extends Model
{
    use RecordsCreator;
    use HasFactory, SoftDeletes;

    public const STATUSES = ['activa', 'mantenimiento', 'inactiva'];
    public const TYPES = ['extrusora', 'molino', 'mezcladora', 'sopladora'];

    protected $casts = [
        'maintenance_frequency_days' => 'integer',
        'Oil_Change_frecuency_days' => 'integer',
        'last_maintenance_at' => 'datetime',
        'last_OilChange_at' => 'datetime'
    ];

    protected $fillable = [
        'name',
        'model',
        'type',
        'screw_diameter_mm',
        'screw_ratio',
        'status',
        'maintenance_frequency_days',
        'last_maintenance_at',
        'last_OilChange_at',
        'Oil_Change_frecuency_days',
        'brand'
    ];

 
    public function getDaysUntilNextMaintenanceAttribute(): ?int
    {
        if (!$this->last_maintenance_at || !$this->maintenance_frequency_days) {
            return null;
        }

      
        $proximo = Carbon::instance($this->last_maintenance_at)->addDays($this->maintenance_frequency_days)->startOfDay();
        $hoy = Carbon::now()->startOfDay();

      
        return (int) $hoy->diffInDays($proximo, false);
    }


    public function getMaintenanceStatusAttribute(): string
    {
        if (!$this->maintenance_frequency_days) {
            return 'configuracion_pendiente';
        }

        $diasRestantes = $this->days_until_next_maintenance;

        if ($diasRestantes === null || $diasRestantes < 0) {
            return 'vencido';
        }

        if ($diasRestantes <= 15) {
            return 'proximo';
        }

        return 'al_dia';
    }
  
    public function getDaysUntilChangeOilAttribute(): ?int
    {
        if (!$this->last_OilChange_at)
            return null;

        $frecuencia = $this->Oil_Change_frecuency_days ?? 180;
        $proximo = Carbon::parse($this->last_OilChange_at)->addDays($frecuencia);

        return (int) now()->startOfDay()->diffInDays($proximo, false);
    }

 
    public function getOilStatusAttribute(): string
    {
        if (!$this->last_OilChange_at)
            return 'vencido'; 

        $dias = $this->days_until_change_oil;

        if ($dias < 0)
            return 'vencido';
        if ($dias <= 15)
            return 'proximo';

        return 'al_dia';
    }



    public function maintenances(): HasMany
    {
        return $this->hasMany(MachineMaintenance::class);
    }

    /** Metadatos de la foto (sin los bytes: se omite la columna "data") */
    public function image(): HasOne
    {
        return $this->hasOne(MachineImage::class)
            ->select(['id', 'machine_id', 'mime', 'width', 'height', 'bytes', 'hash', 'updated_at']);
    }

    /** URL versionada: el navegador la guarda en caché hasta que la foto cambie */
    public function getImageUrlAttribute(): ?string
    {
        return $this->image
            ? route('machines.image', ['machine' => $this->id, 'v' => $this->image->hash])
            : null;
    }
}