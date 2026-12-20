<?php

namespace Database\Factories;

use App\Enums\StoreStatus;
use App\Models\Nursery;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Nursery>
 */
class NurseryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'manager_id' => User::factory()->nurseryManager(),
            'name' => 'Nursery '.fake()->unique()->word(),
            'address' => fake()->address(),
            'latitude' => fake()->randomFloat(6, 33.45, 33.55),
            'longitude' => fake()->randomFloat(6, 36.20, 36.35),
            'phone' => fake()->numerify('09########'),
            'store_status' => StoreStatus::Open,
            'delivery_service_available' => true,
            'delivery_base_fee' => 5000,
            'delivery_fee_per_km' => 1000,
            'arrangement_service_available' => false,
            'arrangement_fee' => 0,
            'wallet_name' => 'Syriatel Cash',
            'wallet_account' => fake()->numerify('09########'),
        ];
    }

    /** مشتل بانتظار التفعيل (حساب مسؤوله غير مفعّل) */
    public function inactive(): static
    {
        return $this->state(fn () => [
            'manager_id' => User::factory()->nurseryManager()->inactive(),
        ]);
    }
}
