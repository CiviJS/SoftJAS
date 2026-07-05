<?php

namespace App\Http\Controllers;

use App\Models\RawMaterial;
use App\Models\Product;
use App\Models\Machine;
use App\Models\MachineMaintenance;
use App\Models\InventoryMovement;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(): View
    {
        $mpStats = RawMaterial::select(
            DB::raw('COALESCE(SUM(stock_total), 0) as total_neto'),
            DB::raw('COALESCE(SUM(unidades), 0) as total_unidades')
        )->first();

        $criticalMaterials = RawMaterial::where('unidades', '<=', DB::raw('min_alert_unidades'))
            ->orderBy('unidades', 'asc')
            ->get();

        $totalPtBultos = Product::sum('stock_bultos') ?? 0;

        $machines = Machine::all();
        $totalMachines = $machines->count();
        $activeMachines = $machines->where('status', 'activa')->count();
        $maintenanceMachines = $machines->where('status', 'mantenimiento')->count();
        $inactiveMachines = $machines->where('status', 'inactiva')->count();
        
        $plantAvailability = $totalMachines > 0 
            ? round(($activeMachines / $totalMachines) * 100, 1) 
            : 0;

        $maquinasVencidas = $machines->where('status', 'activa')
            ->filter(fn($m) => $m->maintenance_status === 'vencido');

        $maquinasProximas = $machines->where('status', 'activa')
            ->filter(fn($m) => $m->maintenance_status === 'proximo');

      
        $recentMovementsCount = InventoryMovement::where('movement_date', '>=', Carbon::now()->subDays(7))
            ->count();

        $recentMaintenances = MachineMaintenance::with('machine')
            ->orderBy('maintenance_date', 'desc')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'mpStats', 'criticalMaterials', 'totalPtBultos', 'totalMachines',
            'activeMachines', 'maintenanceMachines', 'inactiveMachines',
            'plantAvailability', 'recentMovementsCount', 'recentMaintenances',
            'maquinasVencidas', 'maquinasProximas'
        ));
    }
}