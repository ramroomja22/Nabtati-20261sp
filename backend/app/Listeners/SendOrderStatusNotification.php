<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\OrderStatusChanged;
use App\Listeners\Concerns\LogsFailedNotification;
use App\Services\Notifications\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

/**
 * إشعار العميل عند تغيّر حالة طلبه.
 */
class SendOrderStatusNotification implements ShouldQueueAfterCommit
{
    use LogsFailedNotification;

    public function __construct(private readonly NotificationService $notifications)
    {
    }

    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order->loadMissing(['user', 'nursery']);

        $this->notifications->send(
            $order->user,
            NotificationType::OrderUpdate,
            sprintf('تم تحديث حالة طلبك رقم #%d من %s إلى: %s', $order->id, $order->nursery->name, $order->status->label()),
            $order,
        );
    }
}
