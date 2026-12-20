<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderStatus;
use App\Models\Nursery;
use App\Models\Order;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * Use Case: Manage Customer Orders (العرض)
 */
class ManagerOrdersTest extends PaymentTestCase
{
    public function test_manager_lists_only_own_nursery_orders_with_customer_info(): void
    {
        Order::factory()->count(2)->create(); // طلبات مشاتل أخرى
        Sanctum::actingAs($this->nursery->manager);

        $this->getJson('/api/v1/manager/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->order->id)
            ->assertJsonPath('data.0.customer.name', $this->customer->name);
    }

    public function test_manager_can_filter_orders_by_status_and_search_customer(): void
    {
        $this->makeOrder([$this->productA->id => 1], User::factory()->create(['name' => 'Laila Haddad']))
            ->update(['status' => OrderStatus::Completed]);
        Sanctum::actingAs($this->nursery->manager);

        $this->getJson('/api/v1/manager/orders?status=completed')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/manager/orders?search=Laila')->assertOk()->assertJsonCount(1, 'data');
        $ids = $this->getJson("/api/v1/manager/orders?search={$this->order->id}")->assertOk()->json('data.*.id');
        $this->assertContains($this->order->id, $ids);
    }

    public function test_manager_views_order_details_but_not_other_nurseries_orders(): void
    {
        $this->makePayment($this->order);
        $foreign = Order::factory()->create();
        Sanctum::actingAs($this->nursery->manager);

        $this->getJson("/api/v1/manager/orders/{$this->order->id}")
            ->assertOk()
            ->assertJsonPath('data.customer.id', $this->customer->id)
            ->assertJsonCount(2, 'data.items')
            ->assertJsonCount(1, 'data.payments');

        $this->getJson("/api/v1/manager/orders/{$foreign->id}")->assertNotFound();
    }
}
