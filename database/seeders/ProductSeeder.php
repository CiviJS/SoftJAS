<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Funda Azul Bananera',
                'specification' => '32 X 65 X 0.5',
                'stock_bultos' => 85,
            ],
            [
                'name' => 'Polytubo Transparente',
                'specification' => '40 X 100 X 1.2',
                'stock_bultos' => 30,
            ],
            [
                'name' => 'Tubopack',
                'specification' => '25 X 50 X 0.8',
                'stock_bultos' => 120,
            ],
            [
                'name' => 'Antisolar 1/4',
                'specification' => 'Standard',
                'stock_bultos' => 15,
            ],
        ];

        foreach ($products as $product) {
            Product::firstOrCreate(['name' => $product['name']], $product);
        }
    }
}