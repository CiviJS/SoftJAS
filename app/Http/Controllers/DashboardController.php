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
        // 1. Métricas de Materia Prima (Totales físicos)
        $mpStats = RawMaterial::select(
            DB::raw('SUM(stock_kg) as total_kg'),
            DB::raw('SUM(stock_bultos) as total_bultos')
        )->first();

        // 2. Alertas de Stock Crítico (Materias primas por debajo del mínimo configurado)
        $criticalMaterials = RawMaterial::whereRaw('stock_bultos <= min_alert_bultos')
            ->orderBy('stock_bultos', 'asc')
            ->get();

        // 3. Métricas de Productos Terminados en Bodega
        $totalPtBultos = Product::sum('stock_bultos');

        // 4. Estado de la Maquinaria y Porcentaje de Disponibilidad
        $totalMachines = Machine::count();
        $activeMachines = Machine::where('status', 'activa')->count();
        $maintenanceMachines = Machine::where('status', 'mantenimiento')->count();
        $inactiveMachines = Machine::where('status', 'inactiva')->count();
        
        $plantAvailability = $totalMachines > 0 
            ? round(($activeMachines / $totalMachines) * 100, 1) 
            : 0;

        // 5. Actividad de Movimientos de los Últimos 7 Días (Flujo de carga)
        $recentMovementsCount = InventoryMovement::where('movement_date', '>=', Carbon::now()->subDays(7))
            ->where('is_annuled', false)
            ->count();

        // 6. Historial de Mantenimientos Recientes con su Máquina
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
            'recentMaintenances'
        ));
    }
}