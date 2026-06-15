<?php
namespace App\Events;

use App\Models\MachineMaintenance;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OilWasChanged
{
    use Dispatchable, SerializesModels;

    public $maintenance; 

    public function __construct(MachineMaintenance $maintenance)
    {
        $this->maintenance = $maintenance;
    }
}