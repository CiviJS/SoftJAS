<?php

namespace App\Events;

use App\Models\MachineMaintenance;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OilWasChanged
{
    use Dispatchable, SerializesModels;

    // 🚨 TIENE QUE SER PUBLIC para que el Listener la pueda ver
    public MachineMaintenance $maintenance;
    public ?int $materialId;
    public int $unidades;

    public function __construct(MachineMaintenance $maintenance, ?int $materialId, int $unidades = 1)
    {
        $this->maintenance = $maintenance;
        $this->materialId = $materialId;
        $this->unidades = $unidades;
    }
}