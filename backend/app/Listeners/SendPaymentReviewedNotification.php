<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Enums\PaymentStatus;
use App\Events\PaymentReviewed;
use App\Services\Notifications\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendPaymentReviewedNotification implements ShouldQueue
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    public function handle(PaymentReviewed $event): void
    {
        $payment = $event->payment->loadMissing(['order.user', 'specialRequest.user']);
        $parent = $payment->order ?? $payment->specialRequest;

        if (! $parent) {
            return;
        }

        $label = $payment->order ? 'طلبك' : 'طلبك الخاص';

        $message = $payment->status === PaymentStatus::Confirmed
            ? sprintf('تم تأكيد الدفع لـ%s رقم #%d', $label, $parent->id)
            : sprintf('إثبات الدفع لـ%s رقم #%d غير صحيح، يرجى رفع إثبات جديد', $label, $parent->id);

        $this->notifications->send($parent->user, NotificationType::PaymentUpdate, $message, $payment);
    }
}
