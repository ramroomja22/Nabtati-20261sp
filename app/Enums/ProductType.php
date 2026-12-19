<?php

namespace App\Enums;

/**
 * نوع المنتج
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum ProductType: string
{
    case Plant = 'plant';
    case Seeds = 'seeds';
    case Soil = 'soil';
}
