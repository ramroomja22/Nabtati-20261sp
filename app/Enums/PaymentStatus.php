<?php

namespace App\Enums;

/**
 * حالات إثبات الدفع
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum PaymentStatus: string
{
    case PendingReview = 'pending_review';
    case Confirmed = 'confirmed';
    case ResubmitRequired = 'resubmit_required';
}
