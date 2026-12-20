<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderStatusChanged;
use App\Events\PaymentReviewed;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Use Case: Review Payment Proof (مسؤول المشتل)
 *
 * تأكيد الدفع هو اللحظة الوحيدة التي يُخصم فيها المخزون:
 *   pending_confirmation  --(تأكيد الدفع)-->  confirmed  + خصم المخزون
 *
 * الحماية من الخصم مرتين: الطلب والدفعة يُقفلان، ونتأكد أن الدفعة ما زالت
 * "بانتظار المراجعة" والطلب "بانتظار التأكيد". الضغطة الثانية ترجع 409 ولا تخصم شيئاً.
 */
class PaymentReviewService
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    public function confirm(Payment $payment, User $manager): Payment
    {
        $order = DB::transaction(function () use ($payment, $manager) {
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            $this->ensureReviewable($locked, $order);

            // إذا كانت الكمية غير كافية يرمي 409 وتُلغى الـ Transaction كاملة
            $this->inventory->deductForOrder($order, $manager);

            $locked->update([
                'status' => PaymentStatus::Confirmed,
                'reviewed_at' => now(),
                'reviewed_by' => $manager->id,
            ]);

            $order->update(['status' => OrderStatus::Confirmed]);

            return $order;
        });

        PaymentReviewed::dispatch($payment->fresh());
        OrderStatusChanged::dispatch($order, OrderStatus::PendingConfirmation);

        Log::channel('payments')->info('Payment confirmed', [
            'payment_id' => $payment->id,
            'order_id' => $order->id,
            'by_manager_id' => $manager->id,
        ]);

        return $payment->fresh();
    }

    /**
     * الإثبات غير صحيح: يطلب المسؤول من العميل رفع إثبات جديد.
     * الطلب يبقى "بانتظار التأكيد" ولا يتغير المخزون.
     */
    public function requestResubmission(Payment $payment, User $manager): Payment
    {
        DB::transaction(function () use ($payment, $manager) {
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            $this->ensureReviewable($locked, $order);

            $locked->update([
                'status' => PaymentStatus::ResubmitRequired,
                'reviewed_at' => now(),
                'reviewed_by' => $manager->id,
            ]);
        });

        PaymentReviewed::dispatch($payment->fresh());

        Log::channel('payments')->info('Payment resubmission requested', [
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'by_manager_id' => $manager->id,
        ]);

        return $payment->fresh();
    }

    private function ensureReviewable(Payment $payment, Order $order): void
    {
        if ($payment->status !== PaymentStatus::PendingReview) {
            throw new ConflictHttpException('This payment proof has already been reviewed.');
        }

        if ($order->status !== OrderStatus::PendingConfirmation) {
            throw new ConflictHttpException('This order is no longer pending confirmation.');
        }
    }
}
