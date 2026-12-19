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
}
