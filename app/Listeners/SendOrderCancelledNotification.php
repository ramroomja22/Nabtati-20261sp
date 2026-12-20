<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\OrderCancelledByCustomer;
use App\Listeners\Concerns\LogsFailedNotification;
use App\Services\Notifications\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

/**
 * إشعار مسؤول المشتل بأن العميل ألغى طلبه.
 */
class SendOrderCancelledNotification implements ShouldQueueAfterCommit
{
    use LogsFailedNotification;

    public function __construct(private readonly NotificationService $notifications)
    {
    }

    public function handle(OrderCancelledByCustomer $event): void
    {
        $order = $event->order->loadMissing(['nursery.manager', 'user']);

        $this->notifications->send(
            $order->nursery->manager,
            NotificationType::OrderUpdate,
            sprintf('قام %s بإلغاء الطلب رقم #%d', $order->user->name, $order->id),
            $order,
        );
    }
}
