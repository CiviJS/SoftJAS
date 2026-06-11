<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductController extends Controller
{
    protected $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * Mostrar el catálogo y stock actual de productos terminados.
     */
    public function index(): View
    {
        $products = $this->productService->getAllProducts();
        return view('products.index', compact('products'));
    }

    /**
     * Mostrar formulario de registro de producto.
     */
    public function create(): View
    {
        return view('products.create');
    }

    /**
     * Guardar la nueva referencia de producto.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'specification' => 'required|string|max:255', // Ej: "90x120 Calibre 1.5"
            'notes' => 'nullable|string',
        ]);

        try {
            $this->productService->createProduct($validated);

            return redirect()->route('products.index')
                ->with('success', 'Nueva referencia de producto registrada correctamente en el catálogo.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => 'Error al registrar el producto: ' . $e->getMessage()]);
        }
    }
}