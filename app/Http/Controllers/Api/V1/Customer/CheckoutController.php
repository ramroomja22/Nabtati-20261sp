<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CheckoutRequest;
use App\Services\Orders\CheckoutService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * معاينة السلة قبل إتمام الطلب (لا يُحفظ شيء)
 */
class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout)
    {
    }

    /** POST /api/v1/checkout/preview */
    public function preview(CheckoutRequest $request): JsonResponse
    {
        return ApiResponse::success($this->checkout->preview($request->validated()));
    }
}
