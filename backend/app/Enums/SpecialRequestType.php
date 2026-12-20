<?php

namespace App\Enums;

enum SpecialRequestType: string
{
    case EventArrangement = 'event_arrangement';
    case GardenLandscaping = 'garden_landscaping';
    case PlantingAssistance = 'planting_assistance';

    public function label(): string
    {
        return match ($this) {
            self::EventArrangement => 'تنسيق مناسبة',
            self::GardenLandscaping => 'تنسيق حديقة',
            self::PlantingAssistance => 'مساعدة في الزراعة',
        };
    }
}
