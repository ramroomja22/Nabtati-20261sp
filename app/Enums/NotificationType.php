<?php

namespace App\Enums;

/**
 * أنواع الإشعارات
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum NotificationType: string
{
    case OrderUpdate = 'order_update';
    case PaymentUpdate = 'payment_update';
    case SpecialRequestUpdate = 'special_request_update';
    case Quotation = 'quotation';
    case CareReminder = 'care_reminder';
    case General = 'general';
}
