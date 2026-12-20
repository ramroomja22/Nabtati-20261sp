<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\PaymentSubmitted;
use App\Listeners\Concerns\LogsFailedNotification;
use App\Services\Notifications\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

/**
 * إشعار مسؤول المشتل بأن العميل رفع إثبات دفع ينتظر المراجعة.
 */
class SendPaymentSubmittedNotification implements ShouldQueueAfterCommit
{
    use LogsFailedNotification;

    public function __construct(private readonly NotificationService $notifications)
    {
    }

    public function handle(PaymentSubmitted $event): void
    {
        $payment = $event->payment->loadMissing(['order.nursery.manager', 'specialRequest.nursery.manager']);
        $parent = $payment->order ?? $payment->specialRequest;

        if (! $parent) {
            return;
        }

        $message = $payment->order
            ? sprintf('تم رفع إثبات دفع للطلب رقم #%d، بانتظار مراجعتك', $parent->id)
            : sprintf('تم رفع إثبات دفع للطلب الخاص رقم #%d، بانتظار مراجعتك', $parent->id);

        $this->notifications->send($parent->nursery->manager, NotificationType::PaymentUpdate, $message, $payment);
    }
}
