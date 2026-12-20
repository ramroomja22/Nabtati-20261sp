<?php

namespace App\Enums;

/**
 * المساحة المناسبة للنبات
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum SpaceSize: string
{
    case Small = 'small';
    case Medium = 'medium';
    case Large = 'large';
}
