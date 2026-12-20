<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Enums\SpecialRequestStatus;
use App\Events\SpecialRequestUpdated;
use App\Services\Notifications\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendSpecialRequestNotification implements ShouldQueue
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    public function handle(SpecialRequestUpdated $event): void
    {
        $request = $event->specialRequest->loadMissing(['user', 'nursery.manager']);
        $id = $request->id;

        [$recipient, $type, $message] = match ($request->status) {
            SpecialRequestStatus::Submitted => [
                $request->nursery->manager,
                NotificationType::SpecialRequestUpdate,
                sprintf('طلب خدمة خاصة جديد رقم #%d من %s: %s', $id, $request->user->name, $request->request_type->label()),
            ],
            SpecialRequestStatus::QuotationSent => [
                $request->user,
                NotificationType::Quotation,
                sprintf('وصلك عرض سعر لطلبك الخاص رقم #%d من %s', $id, $request->nursery->name),
            ],
            SpecialRequestStatus::QuotationAccepted => [
                $request->nursery->manager,
                NotificationType::SpecialRequestUpdate,
                sprintf('وافق %s على عرض السعر للطلب الخاص رقم #%d', $request->user->name, $id),
            ],
            SpecialRequestStatus::Rejected => [
                $request->user,
                NotificationType::SpecialRequestUpdate,
                sprintf('تم رفض طلبك الخاص رقم #%d - السبب: %s', $id, $request->rejection_reason),
            ],
            SpecialRequestStatus::Scheduled => [
                $request->user,
                NotificationType::SpecialRequestUpdate,
                sprintf('تمت جدولة طلبك الخاص رقم #%d يوم %s', $id, $request->scheduled_start_at?->format('Y-m-d H:i')),
            ],
            SpecialRequestStatus::Completed => [
                $request->user,
                NotificationType::SpecialRequestUpdate,
                sprintf('تم تنفيذ طلبك الخاص رقم #%d بنجاح', $id),
            ],
        };

        $this->notifications->send($recipient, $type, $message, $request);
    }
}
