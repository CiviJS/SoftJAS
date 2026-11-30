<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\InventoryMovementService;
use App\Services\RawMaterialService;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\InventoryMovement;
use App\Http\Requests\InventoryMovement\InventoryMovementRequest;

class InventoryMovementController extends Controller
{
    protected $movementService;
    protected $rawMaterialService;
    protected $productService;

    public function __construct(
        InventoryMovementService $movementService,
        RawMaterialService $rawMaterialService,
        ProductService $productService
    ) {
        $this->movementService = $movementService;
        $this->rawMaterialService = $rawMaterialService;
        $this->productService = $productService;
    }


    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'grupo' => 'nullable|in:entradas,salidas,desechos,anulados',
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
            'material' => 'nullable|integer',
            'producto' => 'nullable|integer',
        ]);

        $movements = $this->movementService->getHistory($filters);
        $counts = $this->movementService->getGroupCounts($filters);

        // Nombre del ítem cuando se ve el kardex de un solo material/producto
        $item = null;
        if (!empty($filters['material'])) {
            $item = \App\Models\RawMaterial::withTrashed()->find($filters['material']);
        } elseif (!empty($filters['producto'])) {
            $item = \App\Models\Product::withTrashed()->find($filters['producto']);
        }

        return view('inventory_movements.index', compact('movements', 'counts', 'filters', 'item'));
    }

    public function create(): View
    {
        $materials = $this->rawMaterialService->getAllMaterials();
        $products = $this->productService->getAllProducts();

        return view('inventory_movements.create', compact('materials', 'products'));
    }

    public function store(InventoryMovementRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['responsible_user'] = $request->user()->name;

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

    public function annul(InventoryMovement $inventoryMovement): RedirectResponse
    {
        try {
            $this->movementService->annulMovement($inventoryMovement, auth()->id());
            return redirect()->route('inventory.movements.index')
                ->with('success', 'El movimiento fue anulado contablemente y el stock se revirtió.');
        } catch (\Exception $e) {
            return redirect()->route('inventory.movements.index')
                ->withErrors(['error' => 'Error al anular: ' . $e->getMessage()]);
        }
    }
}
