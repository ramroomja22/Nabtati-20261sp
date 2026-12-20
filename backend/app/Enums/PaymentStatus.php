<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case PendingReview = 'pending_review';
    case Confirmed = 'confirmed';
    case ResubmitRequired = 'resubmit_required';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'بانتظار المراجعة',
            self::Confirmed => 'مؤكد',
            self::ResubmitRequired => 'يجب إعادة الرفع',
        };
    }
}
