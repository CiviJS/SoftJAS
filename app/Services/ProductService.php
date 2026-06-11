<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

class ProductService
{
    /**
     * Obtener todos los productos terminados ordenados por nombre.
     */
    public function getAllProducts(): Collection
    {
        return Product::orderBy('name')->get();
    }

    /**
     * Registrar un nuevo producto terminado en el catálogo con stock inicial en cero.
     */
    public function createProduct(array $data): Product
    {
        return Product::create([
            'name' => $data['name'],
            'specification' => $data['specification'],
            'stock_bultos' => 0, // Inicia en cero, se alimenta de los movimientos de inventario
            'notes' => $data['notes'] ?? null,
        ]);
    }
}