<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OrderStatusService
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    public function advance(Order $order, OrderStatus $newStatus, User $manager): Order
    {
        [$order, $previous] = DB::transaction(function () use ($order, $newStatus) {
            $locked = $this->lock($order);
            $previous = $locked->status;

            if (! in_array($newStatus, $previous->nextSteps($locked->receive_type), true)) {
                throw new ConflictHttpException("Cannot change the order from {$previous->value} to {$newStatus->value}.");
            }

            $locked->update(['status' => $newStatus]);

            return [$locked, $previous];
        });

        $this->afterChange($order, $previous, $manager);

        return $order;
    }

    public function reject(Order $order, User $manager, ?string $reason = null): Order
    {
        [$order, $previous] = DB::transaction(function () use ($order) {
            $locked = $this->lock($order);

            if ($locked->status !== OrderStatus::PendingConfirmation) {
                throw new ConflictHttpException('Only orders that are pending confirmation can be rejected.');
            }

            $previous = $locked->status;
            $locked->update(['status' => OrderStatus::Rejected]);

            return [$locked, $previous];
        });

        $this->afterChange($order, $previous, $manager, $reason);

        return $order;
    }

    public function cancel(Order $order, User $manager, ?string $reason = null): Order
    {
        [$order, $previous] = DB::transaction(function () use ($order, $manager) {
            $locked = $this->lock($order);

            if ($locked->status === OrderStatus::PendingConfirmation) {
                throw new ConflictHttpException('This order is still pending confirmation. Use reject instead.');
            }

            if (! $locked->status->isCancellableByManager()) {
                throw new ConflictHttpException('This order can no longer be cancelled.');
            }

            $previous = $locked->status;

            if ($previous->hasDeductedStock()) {
                $this->inventory->restockForOrder($locked, $manager);
            }

            $locked->update(['status' => OrderStatus::Cancelled]);

            return [$locked, $previous];
        });

        $this->afterChange($order, $previous, $manager, $reason);

        return $order;
    }

    private function lock(Order $order): Order
    {
        return Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
    }

    private function afterChange(Order $order, OrderStatus $previous, User $manager, ?string $reason = null): void
    {
        OrderStatusChanged::dispatch($order, $previous, $reason);

        Log::info('Order status changed', [
            'order_id' => $order->id,
            'from' => $previous->value,
            'to' => $order->status->value,
            'by_manager_id' => $manager->id,
            'reason' => $reason,
        ]);
    }
}
