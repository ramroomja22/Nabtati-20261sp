<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CheckoutRequest;
use App\Http\Requests\Customer\ListOrdersRequest;
use App\Http\Resources\OrderDetailResource;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Orders\CheckoutService;
use App\Services\Orders\CustomerOrderService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Use Case: Manage Orders (العميل)
 */
class OrderController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly CustomerOrderService $orders,
    ) {
    }

    /** POST /api/v1/orders  (إتمام الطلب: طلب مستقل لكل مشتل) */
    public function store(CheckoutRequest $request): JsonResponse
    {
        $orders = $this->checkout->place($request->user(), $request->validated());

        $orders->each(fn (Order $order) => $this->orders->details($order));

        return ApiResponse::created(
            OrderDetailResource::collection($orders),
            $orders->count() > 1
                ? "Your cart was split into {$orders->count()} orders, one for each nursery."
                : 'Order placed successfully.'
        );
    }

    /** GET /api/v1/orders */
    public function index(ListOrdersRequest $request): JsonResponse
    {
        $orders = $this->orders->list(
            $request->user(),
            $request->validated('status'),
            (int) ($request->validated('per_page') ?? 15),
        );

        return ApiResponse::paginated($orders, OrderResource::class);
    }

    /** GET /api/v1/orders/{order} */
    public function show(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        return ApiResponse::success(new OrderDetailResource($this->orders->details($order)));
    }

    /** POST /api/v1/orders/{order}/cancel */
    public function cancel(Order $order): JsonResponse
    {
        Gate::authorize('cancel', $order);

        return ApiResponse::success(
            new OrderDetailResource($this->orders->cancel($order)),
            'Order cancelled successfully.'
        );
    }
}
