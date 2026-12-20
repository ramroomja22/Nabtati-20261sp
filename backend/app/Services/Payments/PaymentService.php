<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SpecialRequestStatus;
use App\Events\PaymentSubmitted;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SpecialRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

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
                    'amount' => $locked->total_price,
                    'proof_path' => $path,
                    'status' => PaymentStatus::PendingReview,
                    'submitted_at' => now(),
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk(self::PROOF_DISK)->delete($path);

            throw $e;
        }

        PaymentSubmitted::dispatch($payment);

        Log::info('Payment proof submitted', [
            'payment_id' => $payment->id,
            'order_id' => $order->id,
            'amount' => $payment->amount,
        ]);

        return $payment;
    }

    public function submitForSpecialRequest(SpecialRequest $specialRequest, UploadedFile $proof): Payment
    {
        $path = $proof->store("payment-proofs/special-{$specialRequest->id}", self::PROOF_DISK);

        try {
            $payment = DB::transaction(function () use ($specialRequest, $path) {
                $locked = SpecialRequest::whereKey($specialRequest->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== SpecialRequestStatus::QuotationAccepted) {
                    throw new ConflictHttpException('Payment can only be submitted after accepting a quotation.');
                }

                $hasActivePayment = $locked->payments()
                    ->whereIn('status', [PaymentStatus::PendingReview, PaymentStatus::Confirmed])
                    ->exists();

                if ($hasActivePayment) {
                    throw new ConflictHttpException('A payment proof for this request is already under review or confirmed.');
                }

                return $locked->payments()->create([
                    'amount' => $locked->total_price,
                    'proof_path' => $path,
                    'status' => PaymentStatus::PendingReview,
                    'submitted_at' => now(),
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk(self::PROOF_DISK)->delete($path);

            throw $e;
        }

        PaymentSubmitted::dispatch($payment);

        Log::info('Special request payment submitted', [
            'payment_id' => $payment->id,
            'special_request_id' => $specialRequest->id,
        ]);

        return $payment;
    }
}
