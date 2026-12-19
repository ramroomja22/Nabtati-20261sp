<?php

namespace App\Enums;

/**
 * طريقة استلام الطلب
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum ReceiveType: string
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';
}
