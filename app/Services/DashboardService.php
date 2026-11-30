<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Machine;
use App\Models\MachineMaintenance;
use App\Models\Product;
use App\Models\RawMaterial;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Consolidado operativo de planta (indicadores del dashboard).
 * Solo lectura: no modifica datos.
 */
class DashboardService
{
    public function getMetrics(): array
    {
        $mpStats = RawMaterial::select(
            DB::raw('COALESCE(SUM(stock_total), 0) as total_neto'),
            DB::raw('COALESCE(SUM(unidades), 0) as total_unidades')
        )->first();

        // Los materiales se miden en kg, l o ml: sumar todo junto mezclaría unidades.
        $mpStatsByUnit = RawMaterial::select(
            'unit_type',
            DB::raw('COALESCE(SUM(stock_total), 0) as total_neto'),
            DB::raw('COUNT(*) as referencias')
        )
            ->groupBy('unit_type')
            ->orderBy('unit_type')
            ->get();

        $criticalMaterials = RawMaterial::whereColumn('unidades', '<=', 'min_alert_unidades')
            ->orderBy('unidades', 'asc')
            ->get();

        $totalPtBultos = (int) Product::sum('stock_bultos');

        $machines = Machine::all();
        $totalMachines = $machines->count();
        $activeMachines = $machines->where('status', 'activa')->count();
        $maintenanceMachines = $machines->where('status', 'mantenimiento')->count();
        $inactiveMachines = $machines->where('status', 'inactiva')->count();

        $plantAvailability = $totalMachines > 0
            ? round(($activeMachines / $totalMachines) * 100, 1)
            : 0;

        $activas = $machines->where('status', 'activa');

        $maquinasVencidas = $activas
            ->filter(fn ($m) => $m->maintenance_status === 'vencido')
            ->sortBy(fn ($m) => $m->days_until_next_maintenance ?? PHP_INT_MIN)
            ->values();

        $maquinasProximas = $activas
            ->filter(fn ($m) => $m->maintenance_status === 'proximo')
            ->sortBy('days_until_next_maintenance')
            ->values();

        $recentMovementsCount = InventoryMovement::where('movement_date', '>=', Carbon::now()->subDays(7)->toDateString())
            ->count();

        $recentMaintenances = MachineMaintenance::with(['machine', 'creator'])
            ->orderBy('maintenance_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        $monthlyFlow = $this->getMonthlyFlow();

        return compact(
            'monthlyFlow', 'mpStats', 'mpStatsByUnit', 'criticalMaterials', 'totalPtBultos', 'totalMachines',
            'activeMachines', 'maintenanceMachines', 'inactiveMachines',
            'plantAvailability', 'recentMovementsCount', 'recentMaintenances',
            'maquinasVencidas', 'maquinasProximas'
        );
    }

    /**
     * Entradas y salidas por día de los últimos $days días (gráfica del dashboard).
     *
     * - Materia prima en unidades físicas (envases): kg, L y ml no se pueden sumar entre sí.
     * - Producto terminado en bultos.
     * - Los movimientos anulados (soft delete) no cuentan.
     * - Los días sin movimientos se devuelven en cero para que el eje de tiempo sea continuo.
     *
     * @return array{days: list<array{date: string, mp_in: int, mp_out: int, pt_in: int, pt_out: int}>, totals: array<string, int>}
     */
    public function getMonthlyFlow(int $days = 30): array
    {
        $start = Carbon::today()->subDays($days - 1);

        $rows = InventoryMovement::query()
            ->where('movement_date', '>=', $start->toDateString())
            ->where('movement_date', '<=', Carbon::today()->toDateString())
            ->select('movement_date', 'type', DB::raw('SUM(cantidad) as total'))
            ->groupBy('movement_date', 'type')
            ->get();

        $bucket = [
            'entrada_mp' => 'mp_in',
            'salida_mp' => 'mp_out',
            'salida_mantenimiento' => 'mp_out',
            'desecho_mp' => 'mp_out',
            'entrada_pt' => 'pt_in',
            'salida_pt' => 'pt_out',
        ];

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i)->toDateString();
            $series[$date] = ['date' => $date, 'mp_in' => 0, 'mp_out' => 0, 'pt_in' => 0, 'pt_out' => 0];
        }

        foreach ($rows as $row) {
            $date = Carbon::parse($row->movement_date)->toDateString();
            $key = $bucket[$row->type] ?? null;

            if ($key && isset($series[$date])) {
                $series[$date][$key] += (int) $row->total;
            }
        }

        $daysList = array_values($series);

        $totals = [];
        foreach (['mp_in', 'mp_out', 'pt_in', 'pt_out'] as $key) {
            $totals[$key] = array_sum(array_column($daysList, $key));
        }

        return ['days' => $daysList, 'totals' => $totals];
    }
}
