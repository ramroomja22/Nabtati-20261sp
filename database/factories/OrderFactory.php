<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\ReceiveType;
use App\Models\Nursery;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nursery_id' => Nursery::factory(),
            'status' => OrderStatus::PendingConfirmation,
            'receive_type' => ReceiveType::Pickup,
            'delivery_address' => null,
            'delivery_latitude' => null,
            'delivery_longitude' => null,
            'delivery_fee' => 0,
            'arrangement_fee' => 0,
            'products_total' => 50000,
            'total_price' => 50000,
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
