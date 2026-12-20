<?php

namespace Tests\Feature\Orders;

use App\Enums\StoreStatus;
use App\Models\Order;
use Laravel\Sanctum\Sanctum;

/**
 * Use Case: Manage Orders (إنشاء الطلب)
 */
class PlaceOrderTest extends CheckoutTestCase
{
    public function test_customer_places_one_order_per_nursery(): void
    {
        Sanctum::actingAs($this->customer);

        $this->postJson('/api/v1/orders', $this->cart([
            'receive_type' => 'delivery',
            'options' => [['nursery_id' => $this->nurseryB->id, 'receive_type' => 'pickup']],
            ...self::CUSTOMER_LOCATION,
        ]))->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', 'pending_confirmation');

        $this->assertSame(2, Order::count());

        $orderA = Order::where('nursery_id', $this->nurseryA->id)->first();
        $this->assertSame('delivery', $orderA->receive_type->value);
        $this->assertEquals(50000, $orderA->products_total);
        $this->assertEquals(7400, $orderA->delivery_fee);
        $this->assertEquals(57400, $orderA->total_price);
        $this->assertEquals(33.5138, (float) $orderA->delivery_latitude);
        $this->assertSame(2, $orderA->items()->first()->quantity);

        $orderB = Order::where('nursery_id', $this->nurseryB->id)->first();
        $this->assertSame('pickup', $orderB->receive_type->value);
        $this->assertNull($orderB->delivery_address);
    }

    public function test_placing_an_order_does_not_deduct_stock(): void
    {
        Sanctum::actingAs($this->customer);

        $this->postJson('/api/v1/orders', $this->cart())->assertCreated();

        $this->assertSame(10, $this->productA->fresh()->stock_quantity);
        $this->assertSame(5, $this->productB->fresh()->stock_quantity);
    }

    public function test_each_nursery_manager_is_notified_of_the_new_order(): void
    {
        Sanctum::actingAs($this->customer);

        $this->postJson('/api/v1/orders', $this->cart())->assertCreated();

        $this->assertSame(1, $this->nurseryA->manager->notifications()->count());
        $this->assertSame(1, $this->nurseryB->manager->notifications()->count());
    }

    public function test_order_keeps_the_price_at_the_time_of_ordering(): void
    {
        Sanctum::actingAs($this->customer);

        $this->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->productA->id, 'quantity' => 1, 'price' => 1]], // سعر من التطبيق يُتجاهل
            'receive_type' => 'pickup',
        ])->assertCreated();

        $this->productA->update(['price' => 99000]);

        $item = Order::first()->items()->first();
        $this->assertEquals(25000, $item->unit_price);
        $this->assertEquals(25000, Order::first()->total_price);
    }

    public function test_order_is_rejected_when_there_are_problems_and_nothing_is_saved(): void
    {
        $this->nurseryA->update(['store_status' => StoreStatus::Closed]);
        Sanctum::actingAs($this->customer);

        $this->postJson('/api/v1/orders', $this->cart())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['orders']);

        // حتى طلب المشتل B السليم لا يُنشأ: إما كل الطلبات أو لا شيء
        $this->assertSame(0, Order::count());
    }

    public function test_order_is_rejected_when_quantity_exceeds_stock(): void
    {
        Sanctum::actingAs($this->customer);

        $this->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->productB->id, 'quantity' => 6]],
            'receive_type' => 'pickup',
        ])->assertStatus(422)->assertJsonValidationErrors(['orders']);

        $this->assertSame(0, Order::count());
    }
}
