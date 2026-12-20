<?php

namespace App\Enums;

enum NotificationType: string
{
    case OrderUpdate = 'order_update';
    case PaymentUpdate = 'payment_update';
    case SpecialRequestUpdate = 'special_request_update';
    case Quotation = 'quotation';
    case CareReminder = 'care_reminder';
    case General = 'general';
}
