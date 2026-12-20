<?php

namespace App\Listeners\Concerns;

use Illuminate\Support\Facades\Log;
use Throwable;

trait LogsFailedNotification
{
    public int $tries = 3;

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
