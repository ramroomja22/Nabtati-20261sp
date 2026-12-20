<?php

namespace App\Enums;

enum SpecialRequestStatus: string
{
    case Submitted = 'submitted';
    case Rejected = 'rejected';
    case QuotationSent = 'quotation_sent';
    case QuotationAccepted = 'quotation_accepted';
    case Scheduled = 'scheduled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'بانتظار المراجعة',
            self::Rejected => 'مرفوض',
            self::QuotationSent => 'وصل عرض السعر',
            self::QuotationAccepted => 'تمت الموافقة على العرض',
            self::Scheduled => 'تمت الجدولة',
            self::Completed => 'مكتمل',
        };
    }

    public function canReceiveQuotation(): bool
    {
        return in_array($this, [self::Submitted, self::QuotationSent], true);
    }
}
