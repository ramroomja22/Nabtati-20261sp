<?php

namespace App\Enums;

/**
 * مستوى صعوبة العناية
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum CareLevel: string
{
    case Easy = 'easy';
    case Medium = 'medium';
    case Hard = 'hard';
}
