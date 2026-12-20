<?php

namespace App\Enums;

enum CareType: string
{
    case Watering = 'watering';
    case Fertilizing = 'fertilizing';
    case Other = 'other';
}
