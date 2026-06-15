<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MachineMaintenance;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Machine extends Model
{
    use HasFactory, SoftDeletes;

    // 1. Cambiamos 'date' por 'datetime' para obligar a Laravel a devolver una instancia pura de Carbon
    protected $casts = [
        'maintenance_frequency_days' => 'integer',
        'Oil_Change_frecuency_days' => 'integer',
        'last_maintenance_at' => 'datetime',
        'last_OilChange_at' => 'datetime'
    ];

    protected $fillable = [
        'name',
        'model',
        'screw_diameter_mm',
        'screw_ratio',
        'status',
        'maintenance_frequency_days',
        'last_maintenance_at',
        'last_OilChange_at',
        'Oil_Change_frecuency_days',
        'brand'
    ];

    /**
     * Días restantes para el próximo mantenimiento mecánico general.
     */
    public function getDaysUntilNextMaintenanceAttribute(): ?int
    {
        if (!$this->last_maintenance_at || !$this->maintenance_frequency_days) {
            return null;
        }

        // Sintaxis limpia: Creamos una instancia Carbon a partir de la fecha casteada para poder usar addDays() de forma segura
        $proximo = Carbon::instance($this->last_maintenance_at)->addDays($this->maintenance_frequency_days)->startOfDay();
        $hoy = Carbon::now()->startOfDay();

        // Retorna la diferencia con signo de forma matemática pura
        return (int) $hoy->diffInDays($proximo, false);
    }

    /**
     * Días restantes para el próximo cambio de aceite de la extrusora.
     */
    /**
     * Semáforo de estado para el mantenimiento general.
     */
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
    // 1. Obtener los días restantes para el aceite
    public function getDaysUntilChangeOilAttribute(): ?int
    {
        if (!$this->last_OilChange_at)
            return null;

        $frecuencia = $this->Oil_Change_frecuency_days ?? 180;
        $proximo = Carbon::parse($this->last_OilChange_at)->addDays($frecuencia);

        return (int) now()->startOfDay()->diffInDays($proximo, false);
    }

    // 2. Determinar el estado para los estilos del Badge
    public function getOilStatusAttribute(): string
    {
        if (!$this->last_OilChange_at)
            return 'vencido'; // Forzar revisión inicial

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
}