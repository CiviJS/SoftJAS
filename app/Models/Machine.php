<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes; // IMPORTANTE

class Machine extends Model
{
    use HasFactory, SoftDeletes; 

    protected $fillable = [
        'name',
        'model',
        'screw_diameter_mm',
        'screw_ratio',
        'status',
    ];

    public function maintenances(): HasMany
    {
        return $this->hasMany(MachineMaintenance::class);
    }
}