<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MachineMaintenance;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes; // IMPORTANTE

class Machine extends Model
{
    use HasFactory, SoftDeletes;

    protected $casts = [
        'maintenance_frequency_days' => 'integer',
        'last_maintenance_at' => 'date'           
    ];
    protected $fillable = [
        'name',
        'model',
        'screw_diameter_mm',
        'screw_ratio',
        'status',
        'maintenance_frequency_days',
        'last_maintenance_at'
    ];



    //Determina cuántos días quedan para el próximo mantenimiento, o cuántos días lleva vencido (en negativo).
     
    public function getDaysUntilNextMaintenanceAttribute(): ?int
    {
        if (!$this->last_maintenance_at) {
            return null; // Nunca se ha hecho un mantenimiento
        }

        $proximo = \Carbon\Carbon::parse($this->last_maintenance_at)
            ->addDays($this->maintenance_frequency_days);

        // Retorna la diferencia en días con respecto a la fecha actual
        return (int) now()->startOfDay()->diffInDays($proximo, false);
    }

    //Retorna el estado del semáforo 'vencido', 'proximo' ,'al_dia'
    
    public function getMaintenanceStatusAttribute(): string
    {
        $diasRestantes = $this->days_until_next_maintenance;

        if ($diasRestantes === null) {
            return 'vencido'; // Si nunca se ha hecho, urge mantenimiento
        }

        if ($diasRestantes < 0) {
            return 'vencido'; // Ya se pasó de la fecha límite
        }

        if ($diasRestantes <= 15) {
            return 'proximo'; // Alerta preventiva (menos de 15 días)
        }

        return 'al_dia'; // 
    }
    public function maintenances(): HasMany
    {
        return $this->hasMany(MachineMaintenance::class);
    }
}
