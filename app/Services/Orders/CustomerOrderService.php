<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderCancelledByCustomer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Use Case: Manage Orders (جهة العميل): عرض الطلبات وتفاصيلها وإلغاؤها
 */
class CustomerOrderService
{
    public const DETAIL_RELATIONS = ['nursery', 'items.product', 'payments'];

    public function list(User $customer, ?string $status, int $perPage): LengthAwarePaginator
    {
        return $customer->orders()
            ->with('nursery')
            ->withCount('items')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function details(Order $order): Order
    {
        return $order->load(self::DETAIL_RELATIONS);
    }

    /**
     * العميل يلغي طلبه فقط وهو "بانتظار التأكيد"، وبشرط ألا يكون لديه إثبات دفع قيد المراجعة.
     * في هذه المرحلة لم يُخصم المخزون بعد، فلا يوجد ما يُرجع.
     */
    public function cancel(Order $order): Order
    {
        $order = DB::transaction(function () use ($order) {
            // قفل سطر الطلب حتى لا يتزامن الإلغاء مع تأكيد المسؤول
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::PendingConfirmation) {
                throw new ConflictHttpException('Only orders that are pending confirmation can be cancelled.');
            }

            if ($locked->payments()->where('status', PaymentStatus::PendingReview)->exists()) {
                throw new ConflictHttpException('Your payment proof is under review. Please contact the nursery to cancel this order.');
            }

            $locked->update(['status' => OrderStatus::Cancelled]);

            return $locked;
        });

        OrderCancelledByCustomer::dispatch($order);

        Log::channel('orders')->info('Order cancelled by customer', ['order_id' => $order->id]);

        return $this->details($order);
    }
}
