<?php

namespace Database\Factories;

use App\Models\SoilType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SoilType>
 */
class SoilTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Soil '.fake()->unique()->word(),
            'scientific_name' => fake()->words(2, true),
            'composition' => fake()->sentence(),
            'properties' => fake()->sentence(),
            'ph_range' => '6.0 - 7.0',
            'drainage_info' => fake()->sentence(),
            'use_info' => fake()->sentence(),
        ];
    }
}
