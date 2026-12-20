<?php

namespace App\Enums;

enum CareType: string
{
    case Watering = 'watering';
    case Fertilizing = 'fertilizing';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Watering => 'سقاية',
            self::Fertilizing => 'تسميد',
            self::Other => 'رعاية',
        };
    }
}
