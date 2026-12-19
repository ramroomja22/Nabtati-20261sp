<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Nursery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nursery_id' => Nursery::factory(),
            'name' => 'Category '.fake()->unique()->word(),
        ];
    }
}
