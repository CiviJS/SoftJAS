<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\InventoryMovementService;
use App\Models\RawMaterial;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InventoryMovementController extends Controller
{
    protected $movementService;

    public function __construct(InventoryMovementService $movementService)
    {
        $this->movementService = $movementService;
    }

    /**
     * Muestra la tabla del historial de movimientos.
     */
    public function index(): View
    {
        $movements = $this->movementService->getHistory();
        
        return view('inventory_movements.index', compact('movements'));
    }

    /**
     * Muestra el formulario dinámico para crear un nuevo movimiento.
     */
    public function create(): View
    {
        $materials = RawMaterial::orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        return view('inventory_movements.create', compact('materials', 'products'));
    }

    /**
     * Procesa la petición POST del formulario y aplica la lógica del servicio.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:salida_mp,entrada_pt,salida_pt',
            'raw_material_id' => 'required_if:type,salida_mp|exists:raw_materials,id|nullable',
            'product_id' => 'required_if:type,entrada_pt,salida_pt|exists:products,id|nullable',
            'quantity_kg' => 'required_if:type,salida_mp|nullable|numeric|min:0.01',
            'quantity_bultos' => 'required|integer|min:1',
            'destination_or_source' => 'required|string|max:255',
            'movement_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        try {
            $this->movementService->registerMovement($validated);
            
            return redirect()->route('inventory.movements.index')
                ->with('success', 'El movimiento de inventario se procesó y el stock fue actualizado correctamente.');
                
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function annul(int $id): RedirectResponse
    {
        try {
            $this->movementService->annulMovement($id);

            return redirect()->route('inventory.movements.index')
                ->with('success', 'El movimiento fue anulado contablemente. Se generó un contra-asentamiento automático.');
        } catch (\Exception $e) {
            return redirect()->route('inventory.movements.index')
                ->withErrors(['error' => 'Error al anular: ' . $e->getMessage()]);
        }
    }
}