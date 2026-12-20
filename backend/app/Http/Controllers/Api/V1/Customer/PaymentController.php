<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UploadPaymentProofRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Services\Payments\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Use Case: Upload Payment Proof (العميل)
 */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    /** POST /api/v1/orders/{order}/payments  (form-data: proof) */
    public function store(UploadPaymentProofRequest $request, Order $order): JsonResponse
    {
        $payment = $this->payments->submitForOrder($order, $request->file('proof'));

        return ApiResponse::created(
            new PaymentResource($payment),
            'Payment proof uploaded successfully. The nursery will review it soon.'
        );
    }
}
