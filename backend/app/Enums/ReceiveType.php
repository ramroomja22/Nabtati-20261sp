<?php

namespace App\Enums;

enum ReceiveType: string
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';
}
