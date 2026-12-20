<?php

namespace App\Enums;

/**
 * تصنيف مقالات قاعدة المعرفة
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum KnowledgeCategory: string
{
    case Watering = 'watering';
    case Light = 'light';
    case Fertilizing = 'fertilizing';
    case Diseases = 'diseases';
    case GeneralCare = 'general_care';
}
