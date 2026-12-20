<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\PaymentSubmitted;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

/**
 * Use Case: Upload Payment Proof
 *
 * العميل يحوّل المبلغ لمحفظة المشتل خارج التطبيق، ثم يرفع صورة الإثبات هنا.
 * الصورة تُحفظ في مجلد خاص (storage/app/private) لا يمكن فتحه برابط مباشر،
 * ولا يراها إلا صاحب الطلب ومسؤول المشتل.
 */
class PaymentService
{
    public const PROOF_DISK = 'local';

    public function submitForOrder(Order $order, UploadedFile $proof): Payment
    {
        $path = $proof->store("payment-proofs/{$order->id}", self::PROOF_DISK);

        try {
            $payment = DB::transaction(function () use ($order, $path) {
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== OrderStatus::PendingConfirmation) {
                    throw new ConflictHttpException('Payment proof can only be submitted for orders that are pending confirmation.');
                }

                $hasActivePayment = $locked->payments()
                    ->whereIn('status', [PaymentStatus::PendingReview, PaymentStatus::Confirmed])
                    ->exists();

                if ($hasActivePayment) {
                    throw new ConflictHttpException('A payment proof for this order is already under review.');
                }

                return $locked->payments()->create([
                    'amount' => $locked->total_price, // المبلغ من الطلب نفسه، لا من التطبيق
                    'proof_path' => $path,
                    'status' => PaymentStatus::PendingReview,
                    'submitted_at' => now(),
                ]);
            });
        } catch (Throwable $e) {
            // فشل الحفظ: نحذف الصورة المرفوعة حتى لا يبقى ملف يتيم
            Storage::disk(self::PROOF_DISK)->delete($path);

            throw $e;
        }

        PaymentSubmitted::dispatch($payment);

        Log::channel('payments')->info('Payment proof submitted', [
            'payment_id' => $payment->id,
            'order_id' => $order->id,
            'amount' => $payment->amount,
        ]);

        return $payment;
    }
}
