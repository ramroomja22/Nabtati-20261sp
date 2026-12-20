<?php

namespace App\Http\Controllers\Api\V1\Manager;

use App\Http\Resources\OrderDetailResource;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Orders\ManagerOrderService;
use App\Services\Payments\PaymentReviewService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Use Case: Review Payment Proof (مسؤول المشتل)
 */
class PaymentReviewController extends ManagerController
{
    public function __construct(
        private readonly PaymentReviewService $reviews,
        private readonly ManagerOrderService $orders,
    ) {
    }

    /** POST /api/v1/manager/orders/{order}/payments/{payment}/confirm */
    public function confirm(Order $order, Payment $payment): JsonResponse
    {
        $this->authorizePayment($order, $payment);

        $this->reviews->confirm($payment, request()->user());

        return ApiResponse::success(
            new OrderDetailResource($this->orders->details($order->fresh())),
            'Payment confirmed. The order is now confirmed and the stock has been updated.'
        );
    }

    /** POST /api/v1/manager/orders/{order}/payments/{payment}/request-resubmit */
    public function requestResubmit(Order $order, Payment $payment): JsonResponse
    {
        $this->authorizePayment($order, $payment);

        $this->reviews->requestResubmission($payment, request()->user());

        return ApiResponse::success(
            new OrderDetailResource($this->orders->details($order->fresh())),
            'The customer has been asked to upload a new payment proof.'
        );
    }

    /**
     * الطلب يجب أن يكون من مشتل المسؤول، والدفعة يجب أن تتبع هذا الطلب نفسه
     */
    private function authorizePayment(Order $order, Payment $payment): void
    {
        Gate::authorize('manage', $order);

        if ((int) $payment->order_id !== (int) $order->id) {
            throw new NotFoundHttpException();
        }
    }
}
