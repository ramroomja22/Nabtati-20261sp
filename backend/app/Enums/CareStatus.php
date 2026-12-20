<?php

namespace App\Enums;

enum CareStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
}
