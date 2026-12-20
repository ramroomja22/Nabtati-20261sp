<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserPlantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'plant_type_id' => null,
            'nickname' => 'Plant '.fake()->unique()->word(),
            'notes' => null,
        ];
    }
}
