<?php

namespace App\Enums;

enum SpecialRequestType: string
{
    case EventArrangement = 'event_arrangement';
    case GardenLandscaping = 'garden_landscaping';
    case PlantingAssistance = 'planting_assistance';
}
