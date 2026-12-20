<?php

namespace App\Http\Controllers\Api\V1\Manager;

use App\Http\Requests\Manager\ListOrdersRequest;
use App\Http\Resources\OrderDetailResource;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Orders\ManagerOrderService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Use Case: Manage Customer Orders (مسؤول المشتل)
 */
class OrderController extends ManagerController
{
    public function __construct(private readonly ManagerOrderService $orders)
    {
    }

    /** GET /api/v1/manager/orders */
    public function index(ListOrdersRequest $request): JsonResponse
    {
        $orders = $this->orders->list($this->nursery($request), $request->filters());

        return ApiResponse::paginated($orders, OrderResource::class);
    }

    /** GET /api/v1/manager/orders/{order} */
    public function show(Order $order): JsonResponse
    {
        Gate::authorize('manage', $order);

        return ApiResponse::success(new OrderDetailResource($this->orders->details($order)));
    }
}
