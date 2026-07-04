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
        // 1. Métricas de Materia Prima
        $mpStats = RawMaterial::select(
            DB::raw('SUM(stock_total) as total_neto'),
            DB::raw('SUM(unidades) as total_unidades')
        )->first();


        // 2. Alertas de Stock Crítico
        $criticalMaterials = RawMaterial::whereRaw('unidades <= min_alert_unidades')
            ->orderBy('unidades', 'asc')
            ->get();

        // 3. Métricas de Productos Terminados
        $totalPtBultos = Product::sum('stock_bultos');

        // 4. Estado de la Maquinaria
        $machines = Machine::all(); 
        
        $totalMachines = $machines->count();
        $activeMachines = $machines->where('status', 'activa')->count();
        $maintenanceMachines = $machines->where('status', 'mantenimiento')->count();
        $inactiveMachines = $machines->where('status', 'inactiva')->count();
        
        $plantAvailability = $totalMachines > 0 
            ? round(($activeMachines / $totalMachines) * 100, 1) 
            : 0;

        
        $maquinasVencidas = $machines->where('status', 'activa')->filter(function ($machine) {
            return $machine->maintenance_status === 'vencido';
        });

        $maquinasProximas = $machines->where('status', 'activa')->filter(function ($machine) {
            return $machine->maintenance_status === 'proximo';
        });

        // 5. Actividad de Movimientos (Últimos 7 días)
        // Se utiliza el método getStatus() del modelo para verificar que no esté eliminado (soft delete)
        $recentMovementsCount = InventoryMovement::where('movement_date', '>=', Carbon::now()->subDays(7))
            ->get()
            ->filter(function ($movement) {
                return $movement->getStatus(); //no le pares bola a esto xd
            })
            ->count();

        // 6. Historial de Mantenimientos
        $recentMaintenances = MachineMaintenance::with('machine')
            ->orderBy('maintenance_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'mpStats',
            'criticalMaterials',
            'totalPtBultos',
            'totalMachines',
            'activeMachines',
            'maintenanceMachines',
            'inactiveMachines',
            'plantAvailability',
            'recentMovementsCount',
            'recentMaintenances',
            'maquinasVencidas', 
            'maquinasProximas'  
        ));
    }
}