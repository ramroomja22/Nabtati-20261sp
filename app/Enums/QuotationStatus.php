<?php

namespace App\Enums;

/**
 * حالات عرض السعر
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum QuotationStatus: string
{
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Cancelled = 'cancelled';
}
