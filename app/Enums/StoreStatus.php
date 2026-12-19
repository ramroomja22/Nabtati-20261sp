<?php

namespace App\Enums;

/**
 * حالة متجر المشتل
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum StoreStatus: string
{
    case Open = 'open';
    case Busy = 'busy';
    case Closed = 'closed';
}
