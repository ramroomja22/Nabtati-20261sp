<?php

namespace App\Enums;

enum RoleName: string
{
    case Customer = 'customer';
    case NurseryManager = 'nursery_manager';
    case Admin = 'admin';
}
