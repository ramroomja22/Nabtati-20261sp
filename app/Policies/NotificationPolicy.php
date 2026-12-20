<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * كل مستخدم يرى ويعدّل إشعاراته فقط (إشعار غيره = 404)
 */
class NotificationPolicy
{
    public function update(User $user, Notification $notification): Response
    {
        return (int) $notification->user_id === (int) $user->id
            ? Response::allow()
            : Response::denyAsNotFound('The requested resource was not found.');
    }
}
