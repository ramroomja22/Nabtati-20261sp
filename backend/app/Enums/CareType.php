<?php

namespace App\Enums;

/**
 * نوع عملية العناية
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum CareType: string
{
    case Watering = 'watering';
    case Fertilizing = 'fertilizing';
    case Other = 'other';
}
