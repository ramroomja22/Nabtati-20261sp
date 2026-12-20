<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Models\Nursery;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Manager\ProductService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SalesReportService
{
    public function summary(Nursery $nursery, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $range = [$from->startOfDay(), $to->endOfDay()];

        $totals = Order::query()
            ->where('nursery_id', $nursery->id)
            ->where('status', OrderStatus::Completed->value)
            ->whereBetween('created_at', $range)
            ->toBase()
            ->selectRaw('COUNT(*) AS orders_count')
            ->selectRaw('COALESCE(SUM(total_price), 0) AS revenue')
            ->selectRaw('COALESCE(SUM(products_total), 0) AS products_total')
            ->selectRaw('COALESCE(SUM(delivery_fee), 0) AS delivery_fees')
            ->selectRaw('COALESCE(SUM(arrangement_fee), 0) AS arrangement_fees')
            ->first();

        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.nursery_id', $nursery->id)
            ->where('orders.status', OrderStatus::Completed->value)
            ->whereBetween('orders.created_at', $range)
            ->groupBy('order_items.product_id', 'products.name')
            ->orderByDesc('quantity_sold')
            ->orderBy('order_items.product_id')
            ->limit(5)
            ->toBase()
            ->get([
                'order_items.product_id',
                'products.name',
                DB::raw('SUM(order_items.quantity) AS quantity_sold'),
                DB::raw('SUM(order_items.quantity * order_items.unit_price) AS revenue'),
            ]);

        $ordersByStatus = Order::query()
            ->where('nursery_id', $nursery->id)
            ->whereBetween('created_at', $range)
            ->toBase()
            ->select('status', DB::raw('COUNT(*) AS total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'completed_orders' => (int) $totals->orders_count,
            'revenue' => (float) $totals->revenue,
            'products_total' => (float) $totals->products_total,
            'delivery_fees' => (float) $totals->delivery_fees,
            'arrangement_fees' => (float) $totals->arrangement_fees,
            'orders_by_status' => collect(OrderStatus::cases())
                ->mapWithKeys(fn (OrderStatus $status) => [$status->value => (int) ($ordersByStatus[$status->value] ?? 0)])
                ->all(),
            'top_products' => $topProducts->map(fn ($row) => [
                'product_id' => (int) $row->product_id,
                'name' => $row->name,
                'quantity_sold' => (int) $row->quantity_sold,
                'revenue' => (float) $row->revenue,
            ])->values()->all(),
            'low_stock_products' => $nursery->products()
                ->where('is_active', true)
                ->where('stock_quantity', '<=', ProductService::LOW_STOCK_THRESHOLD)
                ->count(),
        ];
    }
}
