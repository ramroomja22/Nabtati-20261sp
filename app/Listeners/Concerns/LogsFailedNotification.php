<?php

namespace App\Listeners\Concerns;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * يُستخدم في Listeners الإشعارات:
 * إذا فشل إرسال الإشعار بعد كل المحاولات يُسجَّل الخطأ بدل أن يضيع.
 */
trait LogsFailedNotification
{
    /** عدد المحاولات قبل اعتبار المهمة فاشلة */
    public int $tries = 3;

    /** الانتظار بالثواني بين المحاولات */
    public int $backoff = 10;

    public function failed(object $event, Throwable $exception): void
    {
        Log::error('Notification listener failed', [
            'listener' => static::class,
            'event' => $event::class,
            'error' => $exception->getMessage(),
        ]);
    }
}
