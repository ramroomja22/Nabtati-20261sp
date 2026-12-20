<?php

namespace Database\Factories;

use App\Enums\CareLevel;
use App\Enums\LightLevel;
use App\Enums\SpaceSize;
use App\Models\PlantType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlantType>
 */
class PlantTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'common_name' => 'Plant '.fake()->unique()->word(),
            'scientific_name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'watering_info' => fake()->sentence(),
            'light_info' => fake()->sentence(),
            'temperature_info' => fake()->sentence(),
            'humidity_info' => fake()->sentence(),
            'fertilizing_info' => fake()->sentence(),
            'suitable_soil_info' => fake()->sentence(),
            'light_level' => fake()->randomElement(LightLevel::cases()),
            'space_size' => fake()->randomElement(SpaceSize::cases()),
            'care_level' => fake()->randomElement(CareLevel::cases()),
        ];
    }
}
