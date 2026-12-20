<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Models\Nursery;
use App\Models\PlantType;
use App\Models\Product;
use App\Models\SoilType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nursery_id' => Nursery::factory(),
            'category_id' => null,
            'product_type' => ProductType::Plant,
            'plant_type_id' => PlantType::factory(),
            'soil_type_id' => null,
            'name' => 'Product '.fake()->unique()->word(),
            'description' => fake()->sentence(),
            'price' => fake()->numberBetween(5, 100) * 1000,
            'stock_quantity' => 10,
            'image_path' => null,
            'package_amount' => null,
            'package_unit' => null,
            'is_active' => true,
        ];
    }

    public function seeds(): static
    {
        return $this->state(fn () => [
            'product_type' => ProductType::Seeds,
            'package_amount' => 5,
            'package_unit' => 'g',
        ]);
    }

    public function soil(): static
    {
        return $this->state(fn () => [
            'product_type' => ProductType::Soil,
            'plant_type_id' => null,
            'soil_type_id' => SoilType::factory(),
            'package_amount' => 10,
            'package_unit' => 'L',
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => ['stock_quantity' => 0]);
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
