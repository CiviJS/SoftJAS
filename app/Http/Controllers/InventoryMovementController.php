<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\InventoryMovementService;
use App\Models\RawMaterial;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Models\InventoryMovement;
use App\Http\Requests\InventoryMovement\InventoryMovementRequest;

class InventoryMovementController extends Controller
{
    protected $movementService;

    public function __construct(InventoryMovementService $movementService)
    {
        $this->movementService = $movementService;
    }

   
    public function index(): View
    {
        $movements = $this->movementService->getHistory();
        
        return view('inventory_movements.index', compact('movements'));
    }

    public function create(): View
    {
        $materials = RawMaterial::orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        return view('inventory_movements.create', compact('materials', 'products'));
    }

    public function store(InventoryMovementRequest $request): RedirectResponse
    {
       
        $validated = $request->validated();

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
            $this->movementService->annulMovement($inventoryMovement);
            return redirect()->route('inventory.movements.index')
                ->with('success', 'El movimiento fue anulado contablemente. Se generó un contra-asentamiento automático.');
        } catch (\Exception $e) {
            return redirect()->route('inventory.movements.index')
                ->withErrors(['error' => 'Error al anular: ' . $e->getMessage()]);
        }
    }
}