<?php

namespace Tests\Feature\Notifications;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderPlaced;
use App\Events\OrderStatusChanged;
use App\Events\PaymentReviewed;
use App\Events\PaymentSubmitted;
use App\Listeners\SendNewOrderNotification;
use App\Listeners\SendOrderStatusNotification;
use App\Listeners\SendPaymentReviewedNotification;
use App\Listeners\SendPaymentSubmittedNotification;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Module: Notifications - الأحداث (Events) تُنشئ الإشعارات الصحيحة للشخص الصحيح
 * (في الاختبارات تعمل الـ Queue بشكل متزامن: QUEUE_CONNECTION=sync)
 */
class NotificationEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_event_has_its_queued_listener(): void
    {
        Event::fake();

        Event::assertListening(OrderPlaced::class, SendNewOrderNotification::class);
        Event::assertListening(OrderStatusChanged::class, SendOrderStatusNotification::class);
        Event::assertListening(PaymentSubmitted::class, SendPaymentSubmittedNotification::class);
        Event::assertListening(PaymentReviewed::class, SendPaymentReviewedNotification::class);

        $this->assertInstanceOf(ShouldQueue::class, app(SendNewOrderNotification::class));
    }

    public function test_new_order_notifies_the_nursery_manager_only(): void
    {
        $order = Order::factory()->create();

        OrderPlaced::dispatch($order);

        $manager = $order->nursery->manager;
        $this->assertSame(1, $manager->notifications()->count());
        $this->assertSame(0, $order->user->notifications()->count());

        $notification = $manager->notifications()->first();
        $this->assertSame('order_update', $notification->type->value);
        $this->assertSame('order', $notification->related_type);
        $this->assertSame($order->id, $notification->related_id);
        $this->assertStringContainsString("#{$order->id}", $notification->message);
    }

    public function test_order_status_change_notifies_the_customer_with_new_status(): void
    {
        $order = Order::factory()->status(OrderStatus::Preparing)->create();

        OrderStatusChanged::dispatch($order, OrderStatus::Confirmed);

        $notification = $order->user->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString(OrderStatus::Preparing->label(), $notification->message);
        $this->assertSame(0, $order->nursery->manager->notifications()->count());
    }

    public function test_payment_events_notify_manager_then_customer(): void
    {
        $order = Order::factory()->create();
        $payment = Payment::create([
            'order_id' => $order->id,
            'amount' => $order->total_price,
            'proof_path' => 'payments/proof.jpg',
            'status' => PaymentStatus::PendingReview,
        ]);

        PaymentSubmitted::dispatch($payment);
        $this->assertSame('payment', $order->nursery->manager->notifications()->first()->related_type);

        $payment->update(['status' => PaymentStatus::ResubmitRequired]);
        PaymentReviewed::dispatch($payment);

        $customerNotification = $order->user->notifications()->first();
        $this->assertSame('payment_update', $customerNotification->type->value);
        $this->assertStringContainsString('إثبات جديد', $customerNotification->message);
    }
}
