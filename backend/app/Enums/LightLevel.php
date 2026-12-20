<?php

namespace App\Enums;

/**
 * مستوى الإضاءة المناسب للنبات
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum LightLevel: string
{
    case Low = 'low';
    case Medium = 'medium';
    case Bright = 'bright';
}
