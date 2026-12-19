<?php

namespace App\Enums;

/**
 * حالة التذكير
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum CareStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
}
