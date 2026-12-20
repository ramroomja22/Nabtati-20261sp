<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * Use Case: Manage Orders (عرض الطلبات وتفاصيلها وإلغاؤها)
 */
class CustomerOrdersTest extends CheckoutTestCase
{
    private function orderFor(User $customer, OrderStatus $status = OrderStatus::PendingConfirmation): Order
    {
        $order = Order::factory()->for($customer)->for($this->nurseryA)->status($status)->create();
        $order->items()->create(['product_id' => $this->productA->id, 'quantity' => 2, 'unit_price' => 25000]);

        return $order;
    }

    public function test_customer_lists_only_own_orders_and_can_filter_by_status(): void
    {
        $this->orderFor($this->customer);
        $this->orderFor($this->customer, OrderStatus::Completed);
        $this->orderFor(User::factory()->create());
        Sanctum::actingAs($this->customer);

        $this->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'status', 'status_label', 'nursery', 'total_price', 'items_count', 'can_cancel']]]);

        $this->getJson('/api/v1/orders?status=completed')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_customer_can_view_own_order_with_items_and_payment_instructions(): void
    {
        $order = $this->orderFor($this->customer);
        Sanctum::actingAs($this->customer);

        $this->getJson("/api/v1/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.unit_price', 25000)
            ->assertJsonPath('data.payment_instructions.wallet_account', $this->nurseryA->wallet_account)
            ->assertJsonPath('data.payment_instructions.amount', 50000);
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $foreign = $this->orderFor(User::factory()->create());
        Sanctum::actingAs($this->customer);

        $this->getJson("/api/v1/orders/{$foreign->id}")->assertNotFound();
    }

    public function test_customer_can_cancel_pending_order_and_manager_is_notified(): void
    {
        $order = $this->orderFor($this->customer);
        Sanctum::actingAs($this->customer);

        $this->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.can_cancel', false);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(1, $this->nurseryA->manager->notifications()->count());
    }

    public function test_customer_cannot_cancel_after_confirmation(): void
    {
        $order = $this->orderFor($this->customer, OrderStatus::Confirmed);
        Sanctum::actingAs($this->customer);

        $this->postJson("/api/v1/orders/{$order->id}/cancel")->assertStatus(409);

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_customer_cannot_cancel_while_payment_is_under_review(): void
    {
        $order = $this->orderFor($this->customer);
        Payment::create([
            'order_id' => $order->id,
            'amount' => 50000,
            'proof_path' => 'payment-proofs/x.jpg',
            'status' => PaymentStatus::PendingReview,
        ]);
        Sanctum::actingAs($this->customer);

        $this->postJson("/api/v1/orders/{$order->id}/cancel")->assertStatus(409);
    }

    public function test_customer_cannot_cancel_another_customers_order(): void
    {
        $foreign = $this->orderFor(User::factory()->create());
        Sanctum::actingAs($this->customer);

        $this->postJson("/api/v1/orders/{$foreign->id}/cancel")->assertNotFound();

        $this->assertSame(OrderStatus::PendingConfirmation, $foreign->fresh()->status);
    }
}
