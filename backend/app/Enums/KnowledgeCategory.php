<?php

namespace App\Enums;

enum KnowledgeCategory: string
{
    case Watering = 'watering';
    case Light = 'light';
    case Fertilizing = 'fertilizing';
    case Diseases = 'diseases';
    case GeneralCare = 'general_care';
}
