<?php

namespace Database\Factories;

use App\Enums\CareStatus;
use App\Enums\CareType;
use App\Models\UserPlant;
use Illuminate\Database\Eloquent\Factories\Factory;

class CareReminderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_plant_id' => UserPlant::factory(),
            'care_type' => CareType::Watering,
            'interval_days' => 3,
            'next_date' => today()->addDays(3),
            'status' => CareStatus::Active,
        ];
    }

    public function dueIn(int $days): static
    {
        return $this->state(fn () => ['next_date' => today()->addDays($days)]);
    }

    public function paused(): static
    {
        return $this->state(fn () => ['status' => CareStatus::Paused]);
    }
}
