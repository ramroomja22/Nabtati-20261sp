<?php

namespace App\Enums;

/**
 * أنواع الطلبات الخاصة
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum SpecialRequestType: string
{
    case EventArrangement = 'event_arrangement';
    case GardenLandscaping = 'garden_landscaping';
    case PlantingAssistance = 'planting_assistance';
}
