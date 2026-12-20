<?php

namespace App\Policies;

use App\Models\CareReminder;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CareReminderPolicy
{
    public function manage(User $user, CareReminder $reminder): Response
    {
        return (int) $reminder->userPlant?->user_id === (int) $user->id
            ? Response::allow()
            : Response::denyAsNotFound('The requested resource was not found.');
    }
}
