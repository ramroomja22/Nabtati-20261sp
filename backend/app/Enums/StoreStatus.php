<?php

namespace App\Enums;

enum StoreStatus: string
{
    case Open = 'open';
    case Busy = 'busy';
    case Closed = 'closed';
}
