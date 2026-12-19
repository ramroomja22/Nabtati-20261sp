<?php

namespace App\Enums;

/**
 * أدوار المستخدمين في النظام (جدول roles)
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum RoleName: string
{
    case Customer = 'customer';
    case NurseryManager = 'nursery_manager';
    case Admin = 'admin';
}
