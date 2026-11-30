<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Http\Requests\Product\ProductRequest;
class ProductController extends Controller
{
    protected $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

   
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'estado' => 'nullable|in:bajo',
        ]);

        $products = $this->productService->getPaginated($filters);
        $summary = $this->productService->getSummary();

        return view('products.index', compact('products', 'summary', 'filters'));
    }

    public function create(): View
    {
        return view('products.create');
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();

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