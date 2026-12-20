<?php

namespace App\Services\Notifications;

use App\Enums\NotificationType;
use App\Models\CareReminder;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Quotation;
use App\Models\SpecialRequest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

/**
 * Module: Notifications
 * المكان الوحيد الذي يُنشئ إشعارات في النظام، ويدير قراءتها.
 *
 * الإشعار يُحفظ في جدول notifications ويعرضه التطبيق.
 * (التذكيرات على الهاتف يجدولها التطبيق عبر Expo Notifications حسب next_date)
 */
class NotificationService
{
    /**
     * أسماء قصيرة ثابتة لنوع العنصر المرتبط بالإشعار (related_type)،
     * يستخدمها التطبيق ليفتح الشاشة المناسبة عند الضغط على الإشعار.
     */
    private const RELATED_TYPES = [
        Order::class => 'order',
        Payment::class => 'payment',
        SpecialRequest::class => 'special_request',
        Quotation::class => 'quotation',
        CareReminder::class => 'care_reminder',
    ];

    public function send(User $user, NotificationType $type, string $message, ?Model $related = null): Notification
    {
        return $user->notifications()->create([
            'type' => $type,
            'message' => $message,
            'related_type' => $related ? (self::RELATED_TYPES[$related::class] ?? null) : null,
            'related_id' => $related?->getKey(),
            'is_read' => false,
        ]);
    }

    public function list(User $user, bool $unreadOnly, int $perPage): LengthAwarePaginator
    {
        return $user->notifications()
            ->when($unreadOnly, fn ($q) => $q->where('is_read', false))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function unreadCount(User $user): int
    {
        return $user->notifications()->where('is_read', false)->count();
    }

    public function markAsRead(Notification $notification): Notification
    {
        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        return $notification;
    }

    /**
     * @return int عدد الإشعارات التي عُلّمت كمقروءة
     */
    public function markAllAsRead(User $user): int
    {
        return $user->notifications()->where('is_read', false)->update(['is_read' => true]);
    }
}
