<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\ReceiveType;
use App\Models\Nursery;
use App\Models\Order;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Payments\PaymentTestCase;

class ManageOrderStatusTest extends PaymentTestCase
{
    private function confirmOrder(Order $order): void
    {
        $payment = $this->makePayment($order);
        Sanctum::actingAs($this->nursery->manager);

        $this->postJson("/api/v1/manager/orders/{$order->id}/payments/{$payment->id}/confirm")->assertOk();
    }

    private function moveTo(Order $order, string $status)
    {
        return $this->patchJson("/api/v1/manager/orders/{$order->id}/status", ['status' => $status]);
    }

    public function test_delivery_order_moves_through_its_full_flow(): void
    {
        $this->order->update(['receive_type' => ReceiveType::Delivery, 'delivery_address' => 'Mazzeh', 'delivery_latitude' => 33.5, 'delivery_longitude' => 36.25]);
        $this->confirmOrder($this->order);

        $this->moveTo($this->order, 'preparing')->assertOk()->assertJsonPath('data.status', 'preparing')
            ->assertJsonPath('data.manager_actions.next_statuses', ['out_for_delivery']);
        $this->moveTo($this->order, 'out_for_delivery')->assertOk()->assertJsonPath('data.status', 'out_for_delivery')
            ->assertJsonPath('data.manager_actions.can_cancel', false);
        $this->moveTo($this->order, 'completed')->assertOk()->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.manager_actions.next_statuses', []);

        $this->assertSame(OrderStatus::Completed, $this->order->fresh()->status);
        $this->assertSame(5, $this->customer->notifications()->count());
    }

    public function test_pickup_order_moves_through_its_full_flow(): void
    {
        $this->confirmOrder($this->order);

        $this->moveTo($this->order, 'preparing')->assertOk()
            ->assertJsonPath('data.manager_actions.next_statuses', ['ready_for_pickup']);
        $this->moveTo($this->order, 'ready_for_pickup')->assertOk();
        $this->moveTo($this->order, 'completed')->assertOk()->assertJsonPath('data.status', 'completed');
    }

    public function test_invalid_transitions_are_rejected_with_conflict(): void
    {
        $this->confirmOrder($this->order);

        $this->moveTo($this->order, 'completed')->assertStatus(409)->assertJsonPath('success', false);
        $this->moveTo($this->order, 'preparing')->assertOk();
        $this->moveTo($this->order, 'out_for_delivery')->assertStatus(409);
        $this->moveTo($this->order, 'confirmed')->assertStatus(409);

        $this->assertSame(OrderStatus::Preparing, $this->order->fresh()->status);
    }

    public function test_pending_order_cannot_be_confirmed_through_status_endpoint(): void
    {
        Sanctum::actingAs($this->nursery->manager);

        $this->moveTo($this->order, 'confirmed')->assertStatus(409);
        $this->moveTo($this->order, 'preparing')->assertStatus(409);

        $this->assertSame(OrderStatus::PendingConfirmation, $this->order->fresh()->status);
    }

    public function test_status_is_validated(): void
    {
        Sanctum::actingAs($this->nursery->manager);

        $this->patchJson("/api/v1/manager/orders/{$this->order->id}/status", [])
            ->assertStatus(422)->assertJsonValidationErrors(['status']);
        $this->moveTo($this->order, 'shipped')->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_manager_rejects_pending_order_with_reason_without_touching_stock(): void
    {
        Sanctum::actingAs($this->nursery->manager);

        $this->postJson("/api/v1/manager/orders/{$this->order->id}/reject", ['reason' => 'الكمية غير متوفرة حالياً'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        $this->assertSame(10, $this->productA->fresh()->stock_quantity);
        $this->assertSame(3, $this->productB->fresh()->stock_quantity);

        $message = $this->customer->notifications()->latest('id')->value('message');
        $this->assertStringContainsString('الكمية غير متوفرة حالياً', $message);
    }

    public function test_only_pending_orders_can_be_rejected(): void
    {
        $this->confirmOrder($this->order);

        $this->postJson("/api/v1/manager/orders/{$this->order->id}/reject")->assertStatus(409);
        $this->assertSame(OrderStatus::Confirmed, $this->order->fresh()->status);
    }

    public function test_manager_cancel_returns_stock_exactly_once(): void
    {
        $this->confirmOrder($this->order);
        $this->assertSame(8, $this->productA->fresh()->stock_quantity);

        $this->moveTo($this->order, 'preparing')->assertOk();

        $this->postJson("/api/v1/manager/orders/{$this->order->id}/cancel", ['reason' => 'تلف النبتة'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->postJson("/api/v1/manager/orders/{$this->order->id}/cancel")->assertStatus(409);

        $this->assertSame(10, $this->productA->fresh()->stock_quantity);
        $this->assertSame(3, $this->productB->fresh()->stock_quantity);
    }

    public function test_orders_out_for_delivery_or_pending_cannot_be_cancelled_by_manager(): void
    {
        Sanctum::actingAs($this->nursery->manager);
        $this->postJson("/api/v1/manager/orders/{$this->order->id}/cancel")->assertStatus(409);

        $other = $this->makeOrder([$this->productA->id => 1]);
        $other->update(['status' => OrderStatus::OutForDelivery, 'receive_type' => ReceiveType::Delivery]);

        $this->postJson("/api/v1/manager/orders/{$other->id}/cancel")->assertStatus(409);
        $this->assertSame(10, $this->productA->fresh()->stock_quantity);
    }

    public function test_manager_cannot_touch_other_nursery_orders(): void
    {
        $this->order->update(['status' => OrderStatus::Confirmed]);
        Sanctum::actingAs(Nursery::factory()->create()->manager);

        $this->moveTo($this->order, 'preparing')->assertNotFound();
        $this->postJson("/api/v1/manager/orders/{$this->order->id}/reject")->assertNotFound();
        $this->postJson("/api/v1/manager/orders/{$this->order->id}/cancel")->assertNotFound();

        $this->assertSame(OrderStatus::Confirmed, $this->order->fresh()->status);
    }

    public function test_customer_cannot_use_manager_order_actions(): void
    {
        Sanctum::actingAs($this->customer);

        $this->moveTo($this->order, 'preparing')->assertForbidden();
        $this->postJson("/api/v1/manager/orders/{$this->order->id}/reject")->assertForbidden();
        $this->getJson("/api/v1/orders/{$this->order->id}")->assertOk()->assertJsonMissingPath('data.manager_actions');
    }
}
