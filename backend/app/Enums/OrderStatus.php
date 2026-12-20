<?php

namespace App\Enums;

/**
 * حالات الطلب
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum OrderStatus: string
{
    case PendingConfirmation = 'pending_confirmation';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case OutForDelivery = 'out_for_delivery';
    case ReadyForPickup = 'ready_for_pickup';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';

    /** الاسم العربي للحالة (يظهر في الإشعارات) */
    public function label(): string
    {
        return match ($this) {
            self::PendingConfirmation => 'بانتظار التأكيد',
            self::Confirmed => 'مؤكد',
            self::Preparing => 'قيد التجهيز',
            self::OutForDelivery => 'في الطريق إليك',
            self::ReadyForPickup => 'جاهز للاستلام',
            self::Completed => 'مكتمل',
            self::Cancelled => 'ملغى',
            self::Rejected => 'مرفوض',
        };
    }
}
