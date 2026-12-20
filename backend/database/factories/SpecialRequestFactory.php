<?php

namespace Database\Factories;

use App\Enums\SpecialRequestStatus;
use App\Enums\SpecialRequestType;
use App\Models\Nursery;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpecialRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nursery_id' => Nursery::factory(),
            'request_type' => SpecialRequestType::GardenLandscaping,
            'details' => fake()->sentence(12),
            'location_address' => fake()->address(),
            'location_latitude' => null,
            'location_longitude' => null,
            'required_date' => today()->addDays(10),
            'status' => SpecialRequestStatus::Submitted,
        ];
    }

    public function status(SpecialRequestStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
