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
        // 1. Métricas de Materia Prima (Totales Físicos Universales)
        // stock_total almacena el neto (kg, l, ml) y unidades almacena los envases físicos (bultos, canecas)
        $mpStats = RawMaterial::select(
            DB::raw('SUM(stock_total) as total_neto'),
            DB::raw('SUM(unidades) as total_unidades')
        )->first();

        // 2. Alertas de Stock Crítico
        // Compara las existencias en envases contra el umbral configurado en la ficha técnica
        $criticalMaterials = RawMaterial::whereRaw('unidades <= min_alert_unidades')
            ->orderBy('unidades', 'asc')
            ->get();

        // 3. Métricas de Productos Terminados en Bodega
        $totalPtBultos = Product::sum('stock_bultos');

        // 4. Estado de la Maquinaria y Porcentaje de Disponibilidad
        $machines = Machine::get(); // Traemos las máquinas para segmentar con lógica PHP
        
        $totalMachines = $machines->count();
        $activeMachines = $machines->where('status', 'activa')->count();
        $maintenanceMachines = $machines->where('status', 'mantenimiento')->count();
        $inactiveMachines = $machines->where('status', 'inactiva')->count();
        
        $plantAvailability = $totalMachines > 0 
            ? round(($activeMachines / $totalMachines) * 100, 1) 
            : 0;

        // --- Semáforo inteligente para el Dashboard ---
        // Filtramos sobre la colección en memoria usando los Accessors (Callbacks)
        $maquinasVencidas = $machines->where('status', 'activa')->filter(function ($machine) {
            return $machine->maintenance_status === 'vencido';
        });

        $maquinasProximas = $machines->where('status', 'activa')->filter(function ($machine) {
            return $machine->maintenance_status === 'proximo';
        });

        // 5. Actividad de Movimientos de los Últimos 7 Días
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
            'recentMaintenances',
            'maquinasVencidas', 
            'maquinasProximas'  
        ));
    }
}