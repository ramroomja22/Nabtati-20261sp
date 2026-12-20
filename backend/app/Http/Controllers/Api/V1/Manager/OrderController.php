<?php

namespace App\Http\Controllers\Api\V1\Manager;

use App\Http\Requests\Manager\ListOrdersRequest;
use App\Http\Requests\Manager\OrderDecisionRequest;
use App\Http\Requests\Manager\UpdateOrderStatusRequest;
use App\Http\Resources\OrderDetailResource;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Orders\ManagerOrderService;
use App\Services\Orders\OrderStatusService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class OrderController extends ManagerController
{
    public function __construct(
        private readonly ManagerOrderService $orders,
        private readonly OrderStatusService $statuses,
    ) {
    }

    public function index(ListOrdersRequest $request): JsonResponse
    {
        $orders = $this->orders->list($this->nursery($request), $request->filters());

        return ApiResponse::paginated($orders, OrderResource::class);
    }

    public function show(Order $order): JsonResponse
    {
        Gate::authorize('manage', $order);

        return ApiResponse::success(new OrderDetailResource($this->orders->details($order)));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $order = $this->statuses->advance($order, $request->newStatus(), $request->user());

        return ApiResponse::success(
            new OrderDetailResource($this->orders->details($order)),
            'Order status updated.'
        );
    }

    public function reject(OrderDecisionRequest $request, Order $order): JsonResponse
    {
        $order = $this->statuses->reject($order, $request->user(), $request->reason());

        return ApiResponse::success(
            new OrderDetailResource($this->orders->details($order)),
            'Order rejected. The customer has been notified.'
        );
    }

    public function cancel(OrderDecisionRequest $request, Order $order): JsonResponse
    {
        $order = $this->statuses->cancel($order, $request->user(), $request->reason());

        return ApiResponse::success(
            new OrderDetailResource($this->orders->details($order)),
            'Order cancelled. The quantities have been returned to stock.'
        );
    }
}
