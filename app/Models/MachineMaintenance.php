<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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

    /**
     * Relación inversa: Un registro de mantenimiento pertenece a una máquina.
     */
    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class)->withTrashed(); 
        // dispatch withTrashed() para que si la máquina está soft-deleted, el mantenimiento no falle visualmente
    }
}