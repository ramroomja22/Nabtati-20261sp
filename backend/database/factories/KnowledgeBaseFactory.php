<?php

namespace Database\Factories;

use App\Enums\KnowledgeCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class KnowledgeBaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'admin_id' => User::factory()->admin(),
            'title' => 'Tip '.fake()->unique()->word(),
            'content' => fake()->paragraph(),
            'category' => KnowledgeCategory::GeneralCare,
        ];
    }
}
