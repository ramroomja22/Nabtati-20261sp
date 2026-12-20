<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Nursery;
use App\Models\Product;
use Laravel\Sanctum\Sanctum;

/**
 * Use Case: Review Payment Proof + خصم المخزون بأمان
 */
class ReviewPaymentTest extends PaymentTestCase
{
    private function confirmUrl(int $orderId, int $paymentId): string
    {
        return "/api/v1/manager/orders/{$orderId}/payments/{$paymentId}/confirm";
    }

    public function test_confirming_payment_confirms_order_and_deducts_stock(): void
    {
        $payment = $this->makePayment($this->order);
        Sanctum::actingAs($this->nursery->manager);

        $this->postJson($this->confirmUrl($this->order->id, $payment->id))
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.payments.0.status', 'confirmed');

        $this->assertSame(8, $this->productA->fresh()->stock_quantity);  // 10 - 2
        $this->assertSame(2, $this->productB->fresh()->stock_quantity);  // 3 - 1

        $payment->refresh();
        $this->assertSame(PaymentStatus::Confirmed, $payment->status);
        $this->assertSame($this->nursery->manager_id, $payment->reviewed_by);
        $this->assertNotNull($payment->reviewed_at);

        // العميل يصله إشعاران: تأكيد الدفع + تغيّر حالة الطلب
        $this->assertSame(2, $this->customer->notifications()->count());
    }

    public function test_stock_is_never_deducted_twice_for_the_same_order(): void
    {
        $payment = $this->makePayment($this->order);
        Sanctum::actingAs($this->nursery->manager);

        $this->postJson($this->confirmUrl($this->order->id, $payment->id))->assertOk();
        $this->postJson($this->confirmUrl($this->order->id, $payment->id))->assertStatus(409);

        $this->assertSame(8, $this->productA->fresh()->stock_quantity);
        $this->assertSame(2, $this->productB->fresh()->stock_quantity);
    }

    public function test_confirmation_fails_completely_when_any_product_lacks_stock(): void
    {
        $this->productB->update(['stock_quantity' => 0]);
        $payment = $this->makePayment($this->order);
        Sanctum::actingAs($this->nursery->manager);

        $this->postJson($this->confirmUrl($this->order->id, $payment->id))
            ->assertStatus(409)
            ->assertJsonPath('success', false);

        // لا شيء تغيّر: لا خصم جزئي، والطلب والدفعة كما هما
        $this->assertSame(10, $this->productA->fresh()->stock_quantity);
        $this->assertSame(OrderStatus::PendingConfirmation, $this->order->fresh()->status);
        $this->assertSame(PaymentStatus::PendingReview, $payment->fresh()->status);
    }

    public function test_two_orders_cannot_sell_more_than_the_available_stock(): void
    {
        // المتوفر من B ثلاث قطع، وطلبان يريد كل منهما قطعتين
        $first = $this->makeOrder([$this->productB->id => 2]);
        $second = $this->makeOrder([$this->productB->id => 2]);
        $firstPayment = $this->makePayment($first);
        $secondPayment = $this->makePayment($second);
        Sanctum::actingAs($this->nursery->manager);

        $this->postJson($this->confirmUrl($first->id, $firstPayment->id))->assertOk();
        $this->postJson($this->confirmUrl($second->id, $secondPayment->id))->assertStatus(409);

        $this->assertSame(1, $this->productB->fresh()->stock_quantity); // لم يصبح سالباً
        $this->assertSame(OrderStatus::PendingConfirmation, $second->fresh()->status);
    }

    public function test_manager_can_request_a_new_proof_without_touching_stock(): void
    {
        $payment = $this->makePayment($this->order);
        Sanctum::actingAs($this->nursery->manager);

        $this->postJson("/api/v1/manager/orders/{$this->order->id}/payments/{$payment->id}/request-resubmit")
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_confirmation')
            ->assertJsonPath('data.payments.0.status', 'resubmit_required');

        $this->assertSame(10, $this->productA->fresh()->stock_quantity);
        $this->assertSame(1, $this->customer->notifications()->count());
    }

    public function test_reviewed_payment_cannot_be_reviewed_again(): void
    {
        $payment = $this->makePayment($this->order, PaymentStatus::ResubmitRequired);
        Sanctum::actingAs($this->nursery->manager);

        $this->postJson($this->confirmUrl($this->order->id, $payment->id))->assertStatus(409);
        $this->postJson("/api/v1/manager/orders/{$this->order->id}/payments/{$payment->id}/request-resubmit")->assertStatus(409);

        $this->assertSame(10, $this->productA->fresh()->stock_quantity);
    }

    public function test_only_the_orders_nursery_manager_can_review(): void
    {
        $payment = $this->makePayment($this->order);

        Sanctum::actingAs(Nursery::factory()->create()->manager);
        $this->postJson($this->confirmUrl($this->order->id, $payment->id))->assertNotFound();

        Sanctum::actingAs($this->customer);
        $this->postJson($this->confirmUrl($this->order->id, $payment->id))->assertForbidden();

        $this->assertSame(PaymentStatus::PendingReview, $payment->fresh()->status);
        $this->assertSame(10, $this->productA->fresh()->stock_quantity);
    }

    public function test_payment_must_belong_to_the_order_in_the_url(): void
    {
        $otherOrder = $this->makeOrder([$this->productA->id => 1]);
        $otherPayment = $this->makePayment($otherOrder);
        Sanctum::actingAs($this->nursery->manager);

        $this->postJson($this->confirmUrl($this->order->id, $otherPayment->id))->assertNotFound();

        $this->assertSame(PaymentStatus::PendingReview, $otherPayment->fresh()->status);
    }

    public function test_hidden_product_can_still_be_confirmed_if_it_has_stock(): void
    {
        Product::whereKey($this->productA->id)->update(['is_active' => false]);
        $payment = $this->makePayment($this->order);
        Sanctum::actingAs($this->nursery->manager);

        $this->postJson($this->confirmUrl($this->order->id, $payment->id))->assertOk();

        $this->assertSame(8, $this->productA->fresh()->stock_quantity);
    }
}
