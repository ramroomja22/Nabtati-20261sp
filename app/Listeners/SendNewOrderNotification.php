<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\OrderPlaced;
use App\Listeners\Concerns\LogsFailedNotification;
use App\Services\Notifications\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

/**
 * إشعار مسؤول المشتل بطلب جديد.
 * يعمل في الـ Queue، وبعد نجاح حفظ الطلب في قاعدة البيانات فقط (AfterCommit).
 */
class SendNewOrderNotification implements ShouldQueueAfterCommit
{
    use LogsFailedNotification;

    public function __construct(private readonly NotificationService $notifications)
    {
    }

    public function handle(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing(['nursery.manager', 'user']);

        $this->notifications->send(
            $order->nursery->manager,
            NotificationType::OrderUpdate,
            sprintf('طلب جديد رقم #%d من %s بقيمة %s ل.س', $order->id, $order->user->name, number_format((float) $order->total_price)),
            $order,
        );
    }
}
