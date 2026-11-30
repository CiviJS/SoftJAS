<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProductService
{
    public function getAllProducts(): Collection
    {
        return Product::orderBy('name')->get();
    }

    /** Listado paginado. Filtros: q (nombre/especificación), estado = bajo */
    public function getPaginated(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::query();

        if (!empty($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('specification', 'like', $term));
        }
        if (($filters['estado'] ?? null) === 'bajo') {
            $query->where('stock_bultos', '<=', Product::LOW_STOCK_BULTOS);
        }

        return $query->orderBy('name')->paginate($perPage)->withQueryString();
    }

    public function getSummary(): array
    {
        return [
            'referencias' => Product::count(),
            'bultos' => (int) Product::sum('stock_bultos'),
            'bajos' => Product::where('stock_bultos', '<=', Product::LOW_STOCK_BULTOS)->count(),
        ];
    }

    public function createProduct(array $data): Product
    {
        return Product::create([
            'name' => $data['name'],
            'specification' => $data['specification'],
            'stock_bultos' => 0,
            'notes' => $data['notes'] ?? null,
        ]);
    }
}
