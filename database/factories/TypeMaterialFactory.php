<?php

namespace Database\Factories;

use App\Models\TypeMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TypeMaterialFactory extends Factory
{
    protected $model = TypeMaterial::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->word();
        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
        ];
    }
}