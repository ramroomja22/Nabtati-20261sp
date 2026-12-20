<?php

namespace App\Enums;

/**
 * حالات الطلب الخاص
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum SpecialRequestStatus: string
{
    case Submitted = 'submitted';
    case Rejected = 'rejected';
    case QuotationSent = 'quotation_sent';
    case QuotationAccepted = 'quotation_accepted';
    case Scheduled = 'scheduled';
    case Completed = 'completed';
}
