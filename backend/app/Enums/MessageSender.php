<?php

namespace App\Enums;

/**
 * مرسل رسالة المحادثة
 * القيم مطابقة تماماً لقيم الـ enum في قاعدة البيانات (ERD v2).
 */
enum MessageSender: string
{
    case User = 'user';
    case Assistant = 'assistant';
}
