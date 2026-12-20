<?php

namespace App\Services\Orders;

use App\Models\Nursery;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Use Case: Manage Customer Orders (مسؤول المشتل)
 * المسؤول يرى طلبات مشتله فقط.
 */
class ManagerOrderService
{
    public const DETAIL_RELATIONS = ['user', 'nursery', 'items.product', 'payments'];

    public function list(Nursery $nursery, array $filters): LengthAwarePaginator
    {
        return $nursery->orders()
            ->with('user')
            ->withCount('items')
            ->when($filters['status'], fn ($q, $status) => $q->where('status', $status))
            ->when($filters['search'], function ($q, string $search) {
                $q->where(fn ($w) => $w
                    ->where('id', ctype_digit($search) ? (int) $search : 0)
                    ->orWhereHas('user', fn ($u) => $u
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")));
            })
            ->latest('id')
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function details(Order $order): Order
    {
        return $order->load(self::DETAIL_RELATIONS);
    }
}
